<?php

namespace Wirechat\Wirechat\Livewire\Chat\Group\Members;

use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Facades\Schema;
use Livewire\Attributes\Locked;
use Wirechat\Wirechat\Enums\Actions;
use Wirechat\Wirechat\Livewire\Concerns\HasPanel;
use Wirechat\Wirechat\Livewire\Concerns\ModalComponent;
use Wirechat\Wirechat\Livewire\Concerns\ReauthorizesDialog;
use Wirechat\Wirechat\Livewire\Concerns\ReceivesLiveUpdates;
use Wirechat\Wirechat\Models\Conversation;
use Wirechat\Wirechat\Models\Participant;
use Wirechat\Wirechat\Support\Access;
use Wirechat\Wirechat\Support\Enums\ToastType;
use Wirechat\Wirechat\Support\Like;

class Banned extends ModalComponent
{
    use HasPanel;
    use ReauthorizesDialog;
    use ReceivesLiveUpdates;

    #[Locked]
    public Conversation $conversation;

    #[Locked]
    public $group;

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
        $this->dispatch('refresh')->to(Members::class);
    }

    public function render()
    {
        // Load the relations in one query each: a restored list comes without them.
        $this->bannedMembers = new EloquentCollection(collect($this->bannedMembers)->all());
        $this->bannedMembers->loadMissing(['participantable', 'actions.actor.participantable']);

        return view('wirechat::livewire.chat.group.members.banned');
    }

    protected function authorizeBannedMembersAccess(string $message): void
    {
        $this->authParticipant = $this->conversation->participant(auth()->user());

        abort_unless(Access::group(auth()->user(), 'manageMembers', $this->conversation->group, $this->authParticipant), 403, $message);
    }

    protected function loadBannedMembers(): void
    {
        $searchableFields = $this->panel()->getSearchableAttributes();
        $columnCache = [];

        $this->bannedMembers = $this->conversation->participants()
            ->withoutGlobalScopes()
            ->with(['participantable', 'actions.actor.participantable'])
            ->whereHas('actions', function ($query) {
                $query->whereIn('type', Actions::bannedValues());
            })
            ->when(filled($this->search), function ($query) use ($searchableFields, &$columnCache) {
                $query->whereHas('participantable', function ($query2) use ($searchableFields, &$columnCache) {
                    $query2->where(function ($query3) use ($searchableFields, &$columnCache) {
                        $table = $query3->getModel()->getTable();

                        foreach ($searchableFields as $field) {
                            $columnCache[$table] ??= Schema::getColumnListing($table);

                            if (in_array($field, $columnCache[$table])) {
                                Like::orWhereContains($query3, $field, (string) $this->search);
                            }
                        }
                    });
                });
            })
            ->latest('updated_at')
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
