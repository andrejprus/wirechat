<?php

namespace Wirechat\Wirechat\Livewire\Chat\Group\Links;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Log;
use Livewire\Attributes\Locked;
use Wirechat\Wirechat\Events\MessageCreated;
use Wirechat\Wirechat\Events\NotifyParticipant;
use Wirechat\Wirechat\Jobs\NotifyParticipants;
use Wirechat\Wirechat\Livewire\Chats\Chats;
use Wirechat\Wirechat\Livewire\Concerns\HasPanel;
use Wirechat\Wirechat\Livewire\Concerns\ModalComponent;
use Wirechat\Wirechat\Livewire\Concerns\RateLimitsActions;
use Wirechat\Wirechat\Livewire\Concerns\ReauthorizesDialog;
use Wirechat\Wirechat\Livewire\Concerns\ResolvesPanelSearchResults;
use Wirechat\Wirechat\Models\Conversation;
use Wirechat\Wirechat\Models\Invite;
use Wirechat\Wirechat\Models\Participant;
use Wirechat\Wirechat\Support\Access;
use Wirechat\Wirechat\Support\Enums\ToastType;

class Send extends ModalComponent
{
    use HasPanel;
    use RateLimitsActions;
    use ReauthorizesDialog;
    use ResolvesPanelSearchResults;

    #[Locked]
    public Conversation $conversation;

    #[Locked]
    public Invite $invite;

    #[Locked]
    public $group;

    protected ?Participant $authParticipant = null;

    public $users;

    public $search;

    #[Locked]
    public $selectedMembers;

    #[\Override]
    public static function modalAttributes(): array
    {
        return [
            'closeOnEscape' => true,
            'closeOnEscapeIsForceful' => false,
            'destroyOnClose' => true,
            'closeOnClickAway' => false,
        ];
    }

    public function updatedSearch(): void
    {
        if (blank($this->search)) {
            $this->users = null;

            return;
        }

        $this->users = collect($this->panel()->searchUsers($this->search)->collection)
            ->filter(fn ($resource) => $this->canReceiveInviteLink($resource->resource))
            ->map(function ($resource) {
                $model = $resource->resource;

                return [
                    'id' => $model->getKey(),
                    'type' => $model->getMorphClass(),
                    'wirechat_name' => $model->wirechat_name,
                    'wirechat_avatar_url' => $model->wirechat_avatar_url,
                    'wirechat_subtitle' => data_get($model, 'wirechat_subtitle'),
                ];
            })
            ->values();
    }

    public function toggleMember($id, string $class): void
    {
        $this->authorizeSendAccess();

        if ($this->selectedMembers->contains(fn ($member) => (string) $member->getKey() === (string) $id && $member->getMorphClass() === $class)) {
            $this->selectedMembers = $this->selectedMembers
                ->reject(fn ($member) => (string) $member->getKey() === (string) $id && $member->getMorphClass() === $class)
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

        if ($this->selectedMembers->isEmpty()) {
            return;
        }

        $inviteUrl = $this->panel()->inviteRouteIfRegistered($this->invite->token);

        abort_if($inviteUrl === null, 404);

        $messageBody = __('wirechat::chat.group.invite_link.send_via_chat.messages.invite_message', [
            'group' => $this->group->name ?: __('wirechat::chat.group.invite_link.page.labels.group_fallback'),
            'url' => $inviteUrl,
        ]);

        $sent = 0;

        foreach ($this->selectedMembers as $member) {
            if (! $member instanceof Model) {
                continue;
            }

            // Recipients past the limit are reported with the skipped ones.
            if (! $this->withinRateLimit('invites')) {
                break;
            }

            // First contact goes through a message request, like the other entry points.
            $target = $this->panel()->hasMessageRequests()
                ? auth()->user()->sendMessageRequestTo($member)
                : $member;

            // A recipient who dismissed this sender, or whose pending thread is
            // full, is skipped without stopping the others.
            $request = $target instanceof Conversation ? $target->pendingRequestLimiting(auth()->user(), $this->panel()) : null;

            if ($request && ! $request->reservePendingMessages(1, $this->panel()->getMaxPendingRequestMessages())) {
                continue;
            }

            $message = $target ? auth()->user()->sendMessageTo($target, $messageBody) : null;

            if (! $message) {
                continue;
            }

            $sent++;

            try {
                broadcast(new MessageCreated($message, $this->panel()->getId()))->toOthers();

                if ($message->conversation->isPrivate() && $message->conversation->hasActiveMessageRequest()) {
                    // The recipient is not a participant yet, so the job would find nobody.
                    broadcast(new NotifyParticipant($member, $message, $this->panel()->getId()));
                } elseif (! $message->conversation->isSelf()) {
                    NotifyParticipants::dispatch($message->conversation, $message, $this->panel);
                }
            } catch (\Throwable $throwable) {
                Log::error($throwable->getMessage());
            }
        }

        // Refresh the chat list so newly created or updated DM threads show up immediately.
        $this->dispatch('refresh-chats')->to(Chats::class);
        // The toast shows one message at a time, so a partial send reports both counts together.
        $skipped = $this->selectedMembers->count() - $sent;
        $messages = [];

        if ($sent > 0) {
            $messages[] = __('wirechat::chat.group.invite_link.send_via_chat.messages.sent_success', ['count' => $sent]);
        }

        if ($skipped > 0) {
            $messages[] = __('wirechat::chat.message_request.messages.some_not_sent', ['count' => $skipped]);
        }

        if ($messages !== []) {
            $this->dispatch('wirechat-toast', type: ($skipped > 0 ? ToastType::Warning : ToastType::Success)->value, message: implode(' ', $messages));
        }

        $this->closeWirechatModal();
    }

    public function mount(): void
    {
        $this->initializePanel($this->panel);

        abort_unless($this->panel()->hasGroupInvitations(), 404);

        abort_unless(auth()->check(), 401);
        abort_unless(auth()->user()->belongsToConversation($this->conversation), 403, 'You do not have permission to access this resource');
        abort_if($this->conversation->isPrivate(), 403, 'This feature is only available for groups');

        $this->conversation = $this->conversation->load('group');
        $this->group = $this->conversation->group;
        $this->authParticipant = $this->conversation->participant(auth()->user());

        $this->authorizeSendAccess();

        abort_unless(
            $this->invite->inviteable_type === $this->group->getMorphClass() && (string) $this->invite->inviteable_id === (string) $this->group->getKey(),
            404,
            'Invite link not found for this group'
        );

        $this->selectedMembers = collect();
    }

    public function render()
    {
        return view('wirechat::livewire.chat.group.links.send');
    }

    protected function canReceiveInviteLink(Model $model, bool $shouldAbort = false): bool
    {
        $participant = $this->conversation->participant($model, withoutGlobalScopes: true);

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

        // Checks membership as well: a removed member keeps the dialog open.
        abort_unless(
            Access::group(auth()->user(), 'inviteViaLink', $this->conversation->group),
            403,
            'You do not have permission to send group invite links'
        );

        abort_unless($this->invite->is_primary || Access::group(auth()->user(), 'manageInvites', $this->conversation->group, $this->authParticipant), 403, 'You do not have permission to send this invite link');
    }

    #[\Override]
    protected function authorizeDialog(): void
    {
        $this->authorizeSendAccess();
    }
}
