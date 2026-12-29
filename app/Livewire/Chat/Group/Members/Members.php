<?php

namespace Wirechat\Wirechat\Livewire\Chat\Group\Members;

use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Database\Eloquent\Model;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\WithFileUploads;
use Livewire\WithPagination;
use Wirechat\Wirechat\Enums\ParticipantRole;
use Wirechat\Wirechat\Facades\Wirechat;
use Wirechat\Wirechat\Livewire\Attributes\FlatInput;
use Wirechat\Wirechat\Livewire\Concerns\AnnouncesMemberCount;
use Wirechat\Wirechat\Livewire\Concerns\BoundsPageSize;
use Wirechat\Wirechat\Livewire\Concerns\HasPanel;
use Wirechat\Wirechat\Livewire\Concerns\ModalComponent;
use Wirechat\Wirechat\Livewire\Concerns\NormalizesSearch;
use Wirechat\Wirechat\Livewire\Concerns\RateLimitsActions;
use Wirechat\Wirechat\Livewire\Concerns\ReauthorizesDialog;
use Wirechat\Wirechat\Livewire\Concerns\ReceivesLiveUpdates;
use Wirechat\Wirechat\Livewire\Concerns\RefusesLockedChat;
use Wirechat\Wirechat\Livewire\Concerns\SendsToasts;
use Wirechat\Wirechat\Livewire\Concerns\ShowsPresence;
use Wirechat\Wirechat\Livewire\Concerns\Widget;
use Wirechat\Wirechat\Models\Conversation;
use Wirechat\Wirechat\Models\Participant;
use Wirechat\Wirechat\Panel;
use Wirechat\Wirechat\Queries\GroupMembership;
use Wirechat\Wirechat\Queries\ParticipantSearch;
use Wirechat\Wirechat\Queries\PresenceAudience;
use Wirechat\Wirechat\Support\Access;
use Wirechat\Wirechat\Support\Enums\ToastType;
use Wirechat\Wirechat\View\Composers\ComponentViewData;

#[On('refresh')]
class Members extends ModalComponent
{
    use AnnouncesMemberCount;
    use BoundsPageSize;
    use HasPanel;
    use NormalizesSearch;
    use RateLimitsActions;
    use ReauthorizesDialog;
    use ReceivesLiveUpdates;
    use RefusesLockedChat;
    use SendsToasts;
    use ShowsPresence;
    use Widget;
    use WithFileUploads;
    use WithPagination;

    #[Locked]
    public Conversation $conversation;

    #[Locked]
    public $group;

    #[Locked]
    public int $totalMembersCount;

    /** Unused: further pages are found by leaving out the loaded members. Kept for subclasses. */
    protected $page = 1;

    public $users;

    #[FlatInput]
    public $search;

    public $selectedMembers;

    #[Locked]
    public $participants;

    #[Locked]
    public $canLoadMore;

    /** A search or live reload already read every row with the active member scopes. */
    private bool $loadedFreshList = false;

    /** Evaluate the host policies once per list, preserving the role arguments of memberRows(). */
    private ?bool $mayManageMembers = null;

    private ?bool $mayManageAdmins = null;

    #[Locked]
    public int $perPage = 10;

    #[Locked]
    public $newTotalCount;

    public static function closeModalOnClickAway(): bool
    {

        return true;
    }

    public static function closeModalOnEscape(): bool
    {

        return true;
    }

    public function updatedSearch($value)
    {
        abort_unless($this->search === null || is_string($this->search), 422);
        $this->participants = new EloquentCollection; // Reset to empty collection

        $this->loadParticipants();
    }

    /**
     * Actions
     */
    public function sendMessage(int|string $participantId)
    {
        abort_unless(auth()->check(), 401);

        $participant = $this->resolveParticipant($participantId);
        $this->authorizeConversationParticipant($participant);

        abort_unless(Access::createChats(auth()->user()) && $this->canMessageParticipant($participant), 403, __('wirechat::errors.cannot_message_user'));

        if (! $this->withinRateLimit('chats')) {
            return;
        }

        $conversation = $this->panel()->hasMessageRequests()
            ? auth()->user()->sendMessageRequestTo($participant->participantable)
            : auth()->user()->createConversationWith($participant->participantable);

        if (! $conversation) {
            $this->dispatch('wirechat-toast', type: ToastType::Warning->value, message: __('wirechat::chat.message_request.messages.unavailable'));

            return;
        }

        $this->closeWirechatModal();

        return $this->navigateToChat($conversation->id);
    }

    public function canMessageParticipant(Participant $participant): bool
    {
        abort_unless(auth()->check(), 401);

        // Browsers can call this with any participant id: only answer about this group's members.
        if ((string) $participant->conversation_id !== (string) $this->conversation->getKey()) {
            return false;
        }

        $participant->loadMissing('participantable');

        // The account behind a member may have been deleted.
        $account = $participant->getRelationValue('participantable');

        return $account instanceof Model && auth()->user()->canSendMessageTo($account)
            && (Access::selfMessaging() || ! $account->is(auth()->user()));
    }

    /**
     * Admin actions */
    public function dismissAdmin(int|string $participantId)
    {
        $this->setAdminRole($this->resolveParticipant($participantId), ParticipantRole::PARTICIPANT);
    }

    public function makeAdmin(int|string $participantId)
    {
        $this->setAdminRole($this->resolveParticipant($participantId), ParticipantRole::ADMIN);
    }

    /** Sets the role asked for, never the opposite of the current one: a dialog may be stale. */
    private function setAdminRole(Participant $participant, ParticipantRole $role): void
    {

        abort_unless(auth()->check(), 401);

        $this->authorizeConversationParticipant($participant);

        abort_unless(auth()->user()->belongsToConversation($this->conversation), 403, __('wirechat::errors.admins_only_action'));
        abort_unless(Access::group(auth()->user(), 'manageAdmins', $this->conversation->group), 403, __('wirechat::errors.owner_manages_admins'));

        // abort if user participants is owner
        abort_if($participant->isOwner(), 403, __('wirechat::errors.owner_role_fixed'));

        if ($participant->role !== $role) {
            $participant->update(['role' => $role]);
            $this->notifyDone(__($role === ParticipantRole::ADMIN ? 'wirechat::toasts.admin_added' : 'wirechat::toasts.admin_removed'), key: 'member-role');
        }

        // Also when nothing changed, so that a stale dialog shows the real role.
        $this->dispatch('refresh')->self();

        // The existing listener will render the fresh list. A bundled action
        // or field update still needs its own response.
        if ($this->requestIsSingleCall($role === ParticipantRole::ADMIN ? 'makeAdmin' : 'dismissAdmin')) {
            $this->skipRender();
        }
    }

    protected function loadParticipants(): int
    {

        // An Eloquent collection, so Livewire restores it with one query.
        $this->participants ??= new EloquentCollection;

        $beforeCount = $this->participants->count();
        $this->loadedFreshList = $beforeCount === 0;

        // Leaving out the loaded members, not skipping by offset: members who left
        // or changed role since the last page would shift the offsets.
        // render() resolves accounts for both the restored and the new rows.
        $additionalParticipants = $this->conversation->participants()
            ->when($beforeCount > 0, fn ($query) => $query->whereKeyNot(collect($this->participants)->map->getKey()->all()))
            ->when(filled($this->search), function ($query) {
                $search = new ParticipantSearch($this->panel()->getSearchableAttributes(), (string) $this->search);
                $query->whereHas('participantable', $search->apply(...));
            })
            ->orderByRaw('
            CASE role
                WHEN ? THEN 1
                WHEN ? THEN 2
                WHEN ? THEN 3
                ELSE 4
            END', [
                ParticipantRole::OWNER->value,
                ParticipantRole::ADMIN->value,
                ParticipantRole::PARTICIPANT->value,
            ])
            ->latest('updated_at')
            ->orderBy('id')
            // One more than a page shows whether another page follows.
            ->limit($this->perPage + 1)
            ->get();

        $this->canLoadMore = $additionalParticipants->count() > $this->perPage;
        $this->participants = $this->participants->merge($additionalParticipants->take($this->perPage))->values();

        return $this->participants->count() - $beforeCount;
    }

    /* Deleting from group */
    public function removeFromGroup(int|string $participantId)
    {
        $participant = $this->resolveParticipant($participantId);

        $this->authorizeAdminAction($participant, 'remove');

        $participant->removeByAdmin(auth()->user());

        $this->removeParticipantFromLoadedList($participant);

        $this->totalMembersCount = $this->totalMembersCount - 1;

        $this->dispatch('participantsCountUpdated', $this->totalMembersCount)->to('wirechat.chat.group.info');
        // Broadcasts skip this tab, so the header under the dialog is told here.
        $this->announceMemberCount($this->conversation);
        $this->notifyDone(__('wirechat::toasts.member_removed'));
    }

    public function blockMember(int|string $participantId)
    {
        $participant = $this->resolveParticipant($participantId);

        $this->authorizeAdminAction($participant, 'block');

        $participant->banByAdmin(auth()->user());

        $this->removeParticipantFromLoadedList($participant);

        $this->totalMembersCount = $this->totalMembersCount - 1;

        $this->dispatch('participantsCountUpdated', $this->totalMembersCount)->to('wirechat.chat.group.info');
        // Broadcasts skip this tab, so the header under the dialog is told here.
        $this->announceMemberCount($this->conversation);
        $this->notifyDone(__('wirechat::toasts.member_blocked'));
    }

    public function banMember(int|string $participantId)
    {
        $this->blockMember($participantId);
    }

    /**
     * loadmore conversation
     */
    public function loadMore()
    {
        if ($this->canLoadMore) {
            $this->loadParticipants();
        }
    }

    public function mount(Conversation $conversation)
    {
        $this->initializePanel($this->panel);
        $this->perPage = $this->boundedPageSize('perPage');
        abort_unless(auth()->check(), 401);
        // Livewire hands an empty model to a dialog opened without one.
        abort_unless($conversation->exists, 404);

        $this->conversation = $conversation->load('group')->loadCount('participants');

        $this->totalMembersCount = $this->conversation->participants_count ?? 0;

        $this->authorizeDialog();

        $this->participants = new EloquentCollection;

        $this->loadParticipants();
    }

    protected function authorizeAdminAction(Participant $participant, string $action = 'remove'): void
    {
        $this->authorizeConversationParticipant($participant);

        abort_unless(auth()->user()->belongsToConversation($this->conversation), 403, __('wirechat::errors.admins_only_action'));
        abort_unless(Access::group(auth()->user(), 'manageMembers', $this->conversation->group), 403, __('wirechat::errors.admins_only_action'));
        abort_if($participant->isOwner(), 403, __("wirechat::errors.{$action}_owner"));
        abort_if($participant->isAdmin(), 403, __("wirechat::errors.{$action}_admin"));
        abort_if($participant->isParticipantable(auth()->user()), 403, __("wirechat::errors.{$action}_self"));
    }

    protected function resolveParticipant(int|string $participantId): Participant
    {
        /** @var Participant $participant */
        $participant = Wirechat::participantModelClass()::query()
            ->with('participantable')
            ->findOrFail($participantId);

        return $participant;
    }

    protected function authorizeConversationParticipant(Participant $participant): void
    {
        $participant->loadMissing('participantable');

        abort_unless((string) $participant->conversation_id === (string) $this->conversation->getKey(), 403, __('wirechat::errors.not_in_conversation'));
        // Without an account the member can still be removed or banned.
        $account = $participant->getRelationValue('participantable');

        abort_if(
            $account instanceof Model && ! $account->belongsToConversation($this->conversation),
            403,
            __('wirechat::errors.not_in_conversation'),
        );
    }

    protected function removeParticipantFromLoadedList(Participant $participant): void
    {
        $this->participants = $this->participants->reject(function ($member) use ($participant) {
            return (string) $member->getKey() === (string) $participant->getKey()
                && $member->getMorphClass() === $participant->getMorphClass();
        });
    }

    public function render()
    {
        // Load the users in one query. A dialog opened before an update may still send a plain collection.
        /** @var EloquentCollection<int, Participant> $page */
        $page = new EloquentCollection(collect($this->participants)->all());

        // Model restoration bypasses global scopes. Someone may have left or
        // been removed since the loaded page was sent to the browser.
        if (! $this->loadedFreshList && $page->isNotEmpty()) {
            $before = $page->count();
            $page = GroupMembership::activePage($this->conversation, $page);
            if ($page->count() !== $before) {
                $this->totalMembersCount = $this->conversation->participants()->count();
            }
        }

        $this->participants = $page->loadMissing('participantable');

        return view('wirechat::livewire.chat.group.members.list', [
            'participant' => GroupMembership::actor($this->conversation, $page, auth()->user()),
        ]);
    }

    /** @see ComponentViewData */
    protected function wirechatViewData(array $data): array
    {
        $participant = $data['participant'] ?? $this->conversation->participant(auth()->user());
        $participant?->loadMissing('actions');
        $authIsAdminInGroup = $participant?->isAdmin() ?? false;
        $authIsOwner = $participant?->isOwner() ?? false;
        $group = GroupMembership::forPolicy($this->conversation);
        $this->mayManageMembers = Access::group(auth()->user(), 'manageMembers', $group, $participant);
        $this->mayManageAdmins = Access::group(auth()->user(), 'manageAdmins', $group, $participant);

        return [
            'authIsAdminInGroup' => $authIsAdminInGroup,
            'authIsOwner' => $authIsOwner,
            'canManageMembers' => $this->mayManageMembers,
            'isGroup' => $this->conversation->isGroup(),
            'memberRows' => $this->memberRows($authIsAdminInGroup, $authIsOwner),
            'memberStatuses' => $this->memberStatuses(),
            'memberTexts' => $this->memberTexts(),
        ];
    }

    /** @return array<int|string, array{online: bool, text: string}> keyed by participant id */
    private function memberStatuses(): array
    {
        $statuses = $this->presenceStatuses($this->participants->map->participantable);

        return $this->participants->mapWithKeys(function (Participant $participant) use ($statuses): array {
            $account = $participant->getRelationValue('participantable');
            $status = $account instanceof Model ? ($statuses[PresenceAudience::key($account)] ?? null) : null;

            return $status === null ? [] : [$participant->getKey() => $status];
        })->all();
    }

    /** @return array<int|string, array{text: string, emoji: ?string, ends: ?int}> keyed by participant id */
    private function memberTexts(): array
    {
        $texts = $this->textStatuses($this->participants->map->participantable);

        return $this->participants->mapWithKeys(function (Participant $participant) use ($texts): array {
            $account = $participant->getRelationValue('participantable');
            $text = $account instanceof Model ? ($texts[PresenceAudience::key($account)] ?? null) : null;

            return $text === null ? [] : [$participant->getKey() => $text];
        })->all();
    }

    /**
     * Entries a host adds to a member's menu, each opening its own dialog. A
     * subclass registered under this component's names returns them; its
     * dialog authorizes on its own.
     *
     * @return list<array{component: string, arguments: array<string, mixed>, label: string, icon: string}>
     */
    protected function extraMemberActions(Participant $participant, bool $isAuth): array
    {
        return [];
    }

    /**
     * The loaded members with what the signed-in user may do with each of them.
     */
    protected function memberRows(bool $authIsAdmin, bool $authIsOwner): array
    {
        $canMessageMembers = Access::createChats(auth()->user());
        $canManageMembers = $this->mayManageMembers ?? $authIsAdmin;
        $canManageAdmins = $this->mayManageAdmins ?? $authIsOwner;

        return $this->participants->map(function (Participant $participant, int $key) use ($canMessageMembers, $canManageMembers, $canManageAdmins): array {
            $isAuth = $participant->isParticipantable(auth()->user());
            $canMessage = $canMessageMembers && $this->canMessageParticipant($participant);
            $canToggleAdmin = $canManageAdmins && ! $participant->isOwner() && ! $isAuth;
            $canRemoveOrBan = $canManageMembers && ! $participant->isOwner() && ! $isAuth && ! $participant->isAdmin();

            $extra = $this->extraMemberActions($participant, $isAuth);
            $actions = (int) $canMessage + (int) $canToggleAdmin + 2 * (int) $canRemoveOrBan + count($extra);

            return [
                'key' => $key,
                'participant' => $participant,
                'memberName' => data_get($participant, 'participantable.wirechat_name') ?? __('wirechat::chat.labels.user'),
                'loopParticipantIsAuth' => $isAuth,
                'canMessageParticipant' => $canMessage,
                'participantActionId' => (string) $participant->getKey(),
                'canManageMember' => $canManageMembers || $canManageAdmins,
                'canToggleMemberAdmin' => $canToggleAdmin,
                'canRemoveOrBanMember' => $canRemoveOrBan,
                'extraActions' => $extra,
                'hasMemberActions' => $actions > 0,
                // Removing and banning come together, so they are never alone.
                'hasSingleMemberAction' => $actions === 1,
            ];
        })->values()->all();
    }

    #[\Override]
    protected function authorizeDialog(): void
    {
        abort_unless($this->conversation->isGroup(), 403, __('wirechat::errors.groups_only'));
        abort_unless(Access::conversation(auth()->user(), 'viewChat', $this->conversation), 403, __('wirechat::errors.resource_forbidden'));
        self::refuseLockedChat($this->conversation);
    }

    #[\Override]
    public static function authorizeDialogAccess(Panel $panel, array $arguments): void
    {
        self::refuseLockedChat($arguments['conversation']);
    }

    protected function liveScopes(): array
    {
        return ['conversation' => ['members', 'permissions', 'status']];
    }

    protected function liveThrottleFactor(): int
    {
        return 2;
    }

    /** Reads as many members again as are listed; the search stays. */
    protected function applyLiveState(array $scopes): void
    {
        $perPage = $this->perPage;
        $this->perPage = max($perPage, $this->participants->count());
        $this->participants = new EloquentCollection;
        $this->conversation->unsetRelation('group');
        $this->loadParticipants();
        $this->perPage = $perPage;

        $this->totalMembersCount = $this->conversation->participants()->count();
    }
}
