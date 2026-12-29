<?php

namespace Wirechat\Wirechat\Livewire\Chat\Group\Links;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;
use Livewire\Attributes\Locked;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Wirechat\Wirechat\Actions\Chats\OpenPrivateChat;
use Wirechat\Wirechat\Actions\Messages\AnnounceMessage;
use Wirechat\Wirechat\Events\NotifyParticipant;
use Wirechat\Wirechat\Exceptions\AlreadySent;
use Wirechat\Wirechat\Facades\Wirechat;
use Wirechat\Wirechat\Livewire\Chat\Group\ChecksInviteContext;
use Wirechat\Wirechat\Livewire\Chats\Chats;
use Wirechat\Wirechat\Livewire\Concerns\HasPanel;
use Wirechat\Wirechat\Livewire\Concerns\LoadsSearchParticipants;
use Wirechat\Wirechat\Livewire\Concerns\ModalComponent;
use Wirechat\Wirechat\Livewire\Concerns\OpensAsStickyDialog;
use Wirechat\Wirechat\Livewire\Concerns\RateLimitsActions;
use Wirechat\Wirechat\Livewire\Concerns\ReauthorizesDialog;
use Wirechat\Wirechat\Livewire\Concerns\RefusesLockedChat;
use Wirechat\Wirechat\Livewire\Concerns\ResolvesPanelSearchResults;
use Wirechat\Wirechat\Livewire\Concerns\RestoresSelectedMembers;
use Wirechat\Wirechat\Livewire\Concerns\SendsToasts;
use Wirechat\Wirechat\Livewire\Concerns\ShowsPresence;
use Wirechat\Wirechat\Models\Conversation;
use Wirechat\Wirechat\Models\Group;
use Wirechat\Wirechat\Models\Invite;
use Wirechat\Wirechat\Models\Message;
use Wirechat\Wirechat\Models\Participant;
use Wirechat\Wirechat\Panel;
use Wirechat\Wirechat\Queries\ConversationPair;
use Wirechat\Wirechat\Queries\PresenceAudience;
use Wirechat\Wirechat\Services\ChatLocks;
use Wirechat\Wirechat\Support\Access;
use Wirechat\Wirechat\Support\Enums\ToastType;
use Wirechat\Wirechat\Support\MessageDelivery;
use Wirechat\Wirechat\Support\SendTokens;
use Wirechat\Wirechat\Support\WriteTransaction;

class Send extends ModalComponent
{
    use ChecksInviteContext;
    use HasPanel;
    use LoadsSearchParticipants;
    use OpensAsStickyDialog;
    use RateLimitsActions;
    use ReauthorizesDialog;
    use RefusesLockedChat;
    use ResolvesPanelSearchResults;
    use RestoresSelectedMembers;
    use SendsToasts;
    use ShowsPresence;

    #[Locked]
    public Conversation $conversation;

    #[Locked]
    public Invite $invite;

    #[Locked]
    public $group;

    protected ?Participant $authParticipant = null;

    /** @var array<string, Participant>|null The participants behind the results being filtered. */
    protected ?array $searchParticipants = null;

    #[Locked]
    public $users;

    public $search;

    /** Names this send, so that repeating it after a lost answer stores nothing twice. */
    #[Locked]
    public string $sendToken = '';

    public function updatedSearch(): void
    {
        if (blank($this->search)) {
            $this->users = null;

            return;
        }

        $results = collect($this->panel()->searchUsers($this->search)->collection);

        $this->searchParticipants = $this->participantsOf($results->pluck('resource'), withoutGlobalScopes: true)
            ->keyBy(fn (Participant $participant): string => $this->participantKey($participant->participantable_type, $participant->participantable_id))
            ->all();

        $texts = $this->textStatuses($results->pluck('resource'));

        $this->users = $results
            ->filter(fn ($resource) => $this->canReceiveInviteLink($resource->resource))
            ->map(function ($resource) use ($texts) {
                $model = $resource->resource;

                return [
                    'id' => $model->getKey(),
                    'type' => $model->getMorphClass(),
                    'wirechat_name' => $model->wirechat_name,
                    'wirechat_avatar_url' => $model->wirechat_avatar_url,
                    'wirechat_subtitle' => data_get($model, 'wirechat_visible_subtitle'),
                    'text_status' => $texts[PresenceAudience::key($model)] ?? null,
                ];
            })
            ->values();

        $this->searchParticipants = null;
    }

    public function toggleMember($id, string $class): void
    {
        $this->authorizeSendAccess();

        if ($this->selectedMembers->contains(fn ($member) => $this->matchesPanelSearchResult($member, $id, $class))) {
            $this->selectedMembers = $this->selectedMembers
                ->reject(fn ($member) => $this->matchesPanelSearchResult($member, $id, $class))
                ->values();

            return;
        }

        $model = $this->resolvePanelSearchResult($id, $class);

        if (! $model) {
            return;
        }

        abort_unless($this->canReceiveInviteLink($model, shouldAbort: true), 403);

        $this->selectedMembers->push($model);
    }

    public function save(): void
    {
        $this->authorizeSendAccess();

        if ($this->selectedMembers->isEmpty() && $this->missingSelectedMembers === 0) {
            return;
        }

        $inviteUrl = $this->panel()->inviteRouteIfRegistered($this->invite->token);

        abort_if($inviteUrl === null, 404);

        $messageBody = __('wirechat::chat.group.invite_link.send_via_chat.messages.invite_message', [
            'group' => $this->group->name ?: __('wirechat::chat.group.invite_link.page.labels.group_fallback'),
            'url' => $inviteUrl,
        ]);

        $sent = 0;

        foreach ($this->eligibleRecipients() as $member) {
            // Stored by a request whose answer was lost: nothing may refuse or count it again.
            if ($this->sendToken !== '' && SendTokens::storedIn($this->existingChat($member), auth()->user(), $this->sendToken)) {
                $sent++;

                continue;
            }

            // Recipients past the limit are reported with the skipped ones.
            if (! $this->withinRateLimit('invites')) {
                break;
            }

            // First contact goes through a message request, like the other entry points.
            // Someone who only hears from contacts is skipped like the others.
            // A chat opened for a recipient the sender may not write to is taken back again.
            try {
                $target = WriteTransaction::run(Wirechat::conversationModel(), function () use ($member): ?Conversation {
                    $target = app(OpenPrivateChat::class)->handle(auth()->user(), $member, $this->panel());

                    abort_unless($target === null || Access::conversation(auth()->user(), 'sendMessage', $target, null, $target->isPrivate() ? $member : null), 403);

                    return $target;
                });
            } catch (HttpException $refusal) {
                throw_unless($refusal->getStatusCode() === 403, $refusal);

                continue;
            }

            // Nothing is written into a chat that is behind its PIN.
            if ($target && app(ChatLocks::class)->isClosed($target->getKey(), auth()->user())) {
                continue;
            }

            // A recipient who dismissed this sender, or whose pending thread is
            // full, is skipped without stopping the others.
            $request = $target?->pendingRequestLimiting(auth()->user(), $this->panel());

            if ($request && ! $request->reservePendingMessages(1, $target->pendingMessageLimit($this->panel()))) {
                continue;
            }

            try {
                $message = $target ? $this->storeInvite($target, $messageBody) : null;
            } catch (AlreadySent) {
                $request?->releasePendingMessages(1);
                $sent++;

                continue;
            } catch (\Throwable $failure) {
                $request?->releasePendingMessages(1);

                throw $failure;
            }

            if (! $message) {
                $request?->releasePendingMessages(1);

                continue;
            }

            $sent++;

            MessageDelivery::afterCommit($message, function () use ($member, $message, $target): void {
                $panelId = $this->panel()->getId();

                // The job gets the bare chat: the message loads its own only after it has been announced.
                app(AnnounceMessage::class)->handle($target->withoutRelations(), $message, $panelId, pending: static function () use ($member, $message, $panelId): bool {
                    if ($message->conversation->isPrivate() && $message->conversation->hasActiveMessageRequest()) {
                        // The recipient is not a participant yet, so the job would find nobody.
                        broadcast(new NotifyParticipant($member, $message, $panelId));

                        return true;
                    }

                    return $message->conversation->isSelf();
                });
            });
        }

        // Refresh the chat list so newly created or updated DM threads show up immediately.
        $this->dispatch('refresh-chats')->to(Chats::class);
        // The toast shows one message at a time, so a partial send reports both counts together.
        $skipped = $this->selectedMembers->count() + $this->missingSelectedMembers - $sent;
        $this->missingSelectedMembers = 0;
        // Nothing stays chosen: a dialog that is still in the page starts over.
        $this->selectedMembers = collect();
        $this->sendToken = (string) Str::uuid();
        $messages = [];

        if ($sent > 0) {
            $messages[] = __('wirechat::chat.group.invite_link.send_via_chat.messages.sent_success', ['count' => $sent]);
        }

        if ($skipped > 0) {
            $messages[] = __('wirechat::chat.message_request.messages.some_not_sent', ['count' => $skipped]);
        }

        if ($messages !== []) {
            $this->notifyDone(implode(' ', $messages), type: $skipped > 0 ? ToastType::Warning : ToastType::Success);
        }

        $this->closeWirechatModal();
    }

    /** The chat with a recipient, without creating one. */
    private function existingChat(Model $member): ?Conversation
    {
        $user = auth()->user();

        return $member->is($user)
            ? ConversationPair::existingSelf($user->getMorphClass(), (string) $user->getKey())
            : ConversationPair::existingPrivate($user->getMorphClass(), (string) $user->getKey(), $member->getMorphClass(), (string) $member->getKey());
    }

    /** @throws AlreadySent */
    private function storeInvite(Conversation $target, string $body): ?Message
    {
        return WriteTransaction::run(Wirechat::messageModel(), function () use ($target, $body) {
            $participant = $target->participant(auth()->user());

            if ($participant !== null && $this->sendToken !== '') {
                SendTokens::claim($participant, $this->sendToken);
            }

            return auth()->user()->sendMessageTo($target, $body);
        });
    }

    public function hydrateSelectedMembers(): void
    {
        $this->restoreSelectedMembers();
    }

    public function mount(): void
    {
        $this->initializePanel($this->panel);

        abort_unless($this->panel()->hasGroupInvitations(), 404);

        abort_unless(auth()->check(), 401);
        abort_unless(auth()->user()->belongsToConversation($this->conversation), 403, __('wirechat::errors.resource_forbidden'));
        abort_if($this->conversation->isPrivate(), 403, __('wirechat::errors.groups_only'));

        $this->conversation = $this->conversation->load('group');
        $this->group = $this->conversation->group;

        $this->authorizeSendAccess();

        $this->selectedMembers = collect();
        $this->sendToken = (string) Str::uuid();
    }

    public function render()
    {
        $selected = $this->selectedMembers->mapWithKeys(fn ($member): array => [$member->getMorphClass().'|'.$member->getKey() => true]);

        return view('wirechat::livewire.chat.group.links.send', [
            'ownAccountSearched' => $this->searchedOwnAccount($this->users),
            'userRows' => collect($this->users)->map(fn (array $user): array => [
                'user' => $user,
                'isSelected' => $selected->has($user['type'].'|'.$user['id']),
            ])->values()->all(),
        ]);
    }

    /** Recheck a selection in batches. A member may have left since the search. */
    private function eligibleRecipients(): \Generator
    {
        foreach ($this->selectedMembers->chunk(250) as $batch) {
            $models = $batch->filter(fn ($member) => $member instanceof Model);
            $this->searchParticipants = $this->participantsOf($models, withoutGlobalScopes: true)
                ->keyBy(fn (Participant $participant): string => $this->participantKey($participant->participantable_type, $participant->participantable_id))
                ->all();

            try {
                foreach ($models as $model) {
                    if ($this->canReceiveInviteLink($model)) {
                        yield $model;
                    }
                }
            } finally {
                $this->searchParticipants = null;
            }
        }
    }

    protected function canReceiveInviteLink(Model $model, bool $shouldAbort = false): bool
    {
        if (! auth()->user()->canSendMessageTo($model) || (! $this->panel()->hasSelfMessaging() && $model->is(auth()->user()))) {
            abort_if($shouldAbort, 403, __('wirechat::errors.cannot_message_user'));

            return false;
        }

        $participant = $this->searchParticipants === null
            ? $this->conversation->participant($model, withoutGlobalScopes: true)
            : $this->searchParticipants[$this->participantKey($model->getMorphClass(), $model->getKey())] ?? null;

        if (! $participant) {
            return true;
        }

        if ($participant->isBannedByAdmin()) {
            abort_if($shouldAbort, 403, __('wirechat::chat.group.invite_link.send_via_chat.messages.unavailable_blocked', ['member' => $model->wirechat_name]));

            return false;
        }

        if ($participant->isRemovedByAdmin()) {
            abort_if($shouldAbort, 403, __('wirechat::chat.group.invite_link.send_via_chat.messages.unavailable_removed', ['member' => $model->wirechat_name]));

            return false;
        }

        if ($participant->hasExited()) {
            abort_if($shouldAbort, 403, __('wirechat::chat.group.invite_link.send_via_chat.messages.unavailable_left', ['member' => $model->wirechat_name]));

            return false;
        }

        return true;
    }

    protected function authorizeSendAccess(): void
    {
        $this->authParticipant = $this->conversation->participant(auth()->user());
        self::authorizeSharing($this->panel(), $this->conversation, $this->group, $this->invite, $this->authParticipant);
    }

    #[\Override]
    public static function authorizeDialogAccess(Panel $panel, array $arguments): void
    {
        $conversation = $arguments['conversation'];
        self::authorizeSharing($panel, $conversation, $conversation->group, $arguments['invite'], $conversation->participant(auth()->user()));
    }

    private static function authorizeSharing(Panel $panel, Conversation $conversation, ?Group $group, Invite $invite, ?Participant $actor): void
    {
        abort_unless($panel->hasGroupInvitations(), 404);
        abort_unless(Access::createChats(auth()->user()), 403, __('wirechat::errors.cannot_create_chats'));

        abort_unless(
            Access::group(auth()->user(), 'inviteViaLink', $conversation->group, $actor),
            403,
            __('wirechat::errors.cannot_send_links')
        );

        abort_unless($invite->is_primary || Access::group(auth()->user(), 'manageInvites', $conversation->group, $actor), 403, __('wirechat::errors.cannot_send_this_link'));

        // The link may belong to another panel, or have been revoked while the dialog was open.
        self::assertInviteContext($panel, $conversation, $group, $invite);
        abort_unless($invite->isActive(), 410, __('wirechat::errors.invite_no_longer_active'));
        self::refuseLockedChat($conversation);
    }

    #[\Override]
    protected function authorizeDialog(): void
    {
        $this->authorizeSendAccess();
    }
}
