<?php

namespace Wirechat\Wirechat\Livewire\Chat\Group\Members;

use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Livewire\Attributes\Locked;
use Wirechat\Wirechat\Livewire\Attributes\FlatInput;
use Wirechat\Wirechat\Livewire\Concerns\HasPanel;
use Wirechat\Wirechat\Livewire\Concerns\ModalComponent;
use Wirechat\Wirechat\Livewire\Concerns\NormalizesSearch;
use Wirechat\Wirechat\Livewire\Concerns\ReauthorizesDialog;
use Wirechat\Wirechat\Livewire\Concerns\ReceivesLiveUpdates;
use Wirechat\Wirechat\Livewire\Concerns\RefusesLockedChat;
use Wirechat\Wirechat\Models\Conversation;
use Wirechat\Wirechat\Models\Participant;
use Wirechat\Wirechat\Panel;
use Wirechat\Wirechat\Queries\ParticipantSearch;
use Wirechat\Wirechat\Support\Access;
use Wirechat\Wirechat\Support\Enums\ToastType;

class Banned extends ModalComponent
{
    use HasPanel;
    use NormalizesSearch;
    use ReauthorizesDialog;
    use ReceivesLiveUpdates;
    use RefusesLockedChat;

    #[Locked]
    public Conversation $conversation;

    #[Locked]
    public $group;

    #[FlatInput]
    public $search;

    #[Locked]
    public $bannedMembers;

    protected ?Participant $authParticipant = null;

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

    public function mount(): void
    {
        $this->initializePanel($this->panel);

        abort_unless(auth()->check(), 401);
        abort_unless(auth()->user()->belongsToConversation($this->conversation), 403, __('wirechat::errors.resource_forbidden'));
        abort_if($this->conversation->isPrivate(), 403, __('wirechat::errors.groups_only'));

        $this->conversation = $this->conversation->load('group');
        $this->group = $this->conversation->group;

        $this->authorizeBannedMembersAccess(__('wirechat::errors.cannot_view_banned'));

        $this->loadBannedMembers();
    }

    public function updatedSearch(): void
    {
        abort_unless($this->search === null || is_string($this->search), 422);
        $this->loadBannedMembers();
    }

    public function liftBan(int $participantId): void
    {
        $this->authorizeBannedMembersAccess(__('wirechat::errors.cannot_lift_bans'));

        $participant = $this->conversation->participants()
            ->withoutGlobalScopes()
            ->with(['participantable', 'actions'])
            ->whereKey($participantId)
            ->firstOrFail();
        /** @var Participant $participant */
        abort_unless($participant->isBannedByAdmin(), 404, __('wirechat::errors.not_banned'));

        $participant->liftBanByAdmin();

        $this->loadBannedMembers();

        $this->dispatch('wirechat-toast', type: ToastType::Success->value, message: __('wirechat::chat.group.banned_members.messages.unbanned_success', ['member' => data_get($participant, 'participantable.wirechat_name') ?? __('wirechat::chat.labels.user')]));
        $this->dispatch('refresh')->to('wirechat.chat.group.members.list');
    }

    public function render()
    {
        // A restored list comes without its relations. Load them in one query each.
        /** @var EloquentCollection<int, Participant> $members */
        $members = new EloquentCollection(collect($this->bannedMembers)->all());
        $this->bannedMembers = $members->loadMissing('actions')
            ->filter(fn (Participant $participant): bool => $participant->isBannedByAdmin())
            ->values()
            ->loadMissing(['participantable', 'actions.actor.participantable']);

        return view('wirechat::livewire.chat.group.members.banned');
    }

    protected function authorizeBannedMembersAccess(string $message): void
    {
        $this->authParticipant = $this->conversation->participant(auth()->user());

        self::authorizeManagement($this->conversation, $this->authParticipant, $message);
    }

    #[\Override]
    public static function authorizeDialogAccess(Panel $panel, array $arguments): void
    {
        self::authorizeManagement($arguments['conversation'], null, __('wirechat::errors.cannot_view_banned'));
    }

    private static function authorizeManagement(Conversation $conversation, ?Participant $participant, string $message): void
    {
        abort_unless(Access::group(auth()->user(), 'manageMembers', $conversation->group, $participant), 403, $message);
        self::refuseLockedChat($conversation);
    }

    protected function loadBannedMembers(): void
    {

        $this->bannedMembers = $this->conversation->participants()
            ->withoutGlobalScopes()
            ->with(['participantable', 'actions.actor.participantable'])
            ->banned()
            ->when(filled($this->search), function ($query) {
                $search = new ParticipantSearch($this->panel()->getSearchableAttributes(), (string) $this->search);
                $query->whereHas('participantable', $search->apply(...));
            })
            ->latest('updated_at')
            ->orderBy('id')
            ->get()
            ->values();
    }

    #[\Override]
    protected function authorizeDialog(): void
    {
        $this->authorizeBannedMembersAccess(__('wirechat::errors.cannot_view_banned'));
    }

    protected function liveScopes(): array
    {
        return ['conversation' => ['members']];
    }

    protected function liveThrottleFactor(): int
    {
        return 5;
    }

    protected function applyLiveState(array $scopes): void
    {
        $this->loadBannedMembers();
    }
}
