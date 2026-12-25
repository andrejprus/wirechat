<?php

namespace Wirechat\Wirechat\Livewire\Chat\Group\Members;

use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Collection;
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
use Wirechat\Wirechat\Support\Like;

class PastMembers extends ModalComponent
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
    public $pastMembers;

    #[Locked]
    public int $perPage = 10;

    public int $page = 1;

    public bool $canLoadMore = false;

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
        $this->authParticipant = $this->conversation->participant(auth()->user());

        abort_unless(Access::group(auth()->user(), 'manageMembers', $this->group, $this->authParticipant), 403, __('wirechat::errors.cannot_view_past_members'));

        $this->loadPastMembers();
    }

    public function updatedSearch(): void
    {
        $this->page = 1;
        $this->loadPastMembers();
    }

    public function loadMore(): void
    {
        while ($this->canLoadMore) {
            $this->page++;
            $addedCount = $this->loadPastMembers();

            if ($addedCount > 0) {
                break;
            }
        }
    }

    public function render()
    {
        // Load the relations in one query each. A dialog opened before an update may still send a plain collection.
        $this->pastMembers = new EloquentCollection(collect($this->pastMembers)->all());
        $this->pastMembers->loadMissing(['participantable', 'actions.actor.participantable']);

        return view('wirechat::livewire.chat.group.members.past');
    }

    protected function loadPastMembers(): int
    {
        $searchableFields = $this->panel()->getSearchableAttributes();
        $columnCache = [];

        // An Eloquent collection, so Livewire restores it with one query.
        $this->pastMembers ??= new EloquentCollection;
        if ($this->page === 1) {
            $this->pastMembers = new EloquentCollection;
        }

        $beforeCount = $this->pastMembers->count();

        $participants = $this->conversation->participants()
            ->withoutGlobalScopes()
            ->with(['participantable', 'actions.actor.participantable'])
            ->where(function ($query) {
                $query->whereNotNull('exited_at')
                    ->orWhereHas('actions', function ($actionQuery) {
                        $actionQuery->whereIn('type', [
                            Actions::REMOVED_BY_ADMIN->value,
                            ...Actions::bannedValues(),
                        ]);
                    });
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
            ->paginate($this->perPage, ['*'], 'page', $this->page);

        /** @var Collection<int, Participant> $participantItems */
        $participantItems = collect($participants->items());

        /** @var Collection<int, Participant> $filtered */
        $filtered = $participantItems
            ->filter(fn (Participant $participant): bool => $participant->pastMembershipReason() !== null)
            ->values();

        $this->pastMembers = $this->pastMembers->merge($filtered)->unique('id')->values();
        $this->canLoadMore = $participants->hasMorePages();

        return $this->pastMembers->count() - $beforeCount;
    }

    #[\Override]
    protected function authorizeDialog(): void
    {
        abort_unless(Access::group(auth()->user(), 'manageMembers', $this->conversation->group), 403, __('wirechat::errors.cannot_view_past_members'));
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
        $pages = $this->page;
        $this->page = 1;
        $this->loadPastMembers();

        while ($this->page < $pages && $this->canLoadMore) {
            $this->page++;
            $this->loadPastMembers();
        }
    }
}
