<?php

namespace Wirechat\Wirechat\Livewire\Chat\Group\Members;

use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Collection;
use Livewire\Attributes\Locked;
use Wirechat\Wirechat\Enums\Actions;
use Wirechat\Wirechat\Livewire\Attributes\FlatInput;
use Wirechat\Wirechat\Livewire\Concerns\BoundsPageSize;
use Wirechat\Wirechat\Livewire\Concerns\HasPanel;
use Wirechat\Wirechat\Livewire\Concerns\ModalComponent;
use Wirechat\Wirechat\Livewire\Concerns\NormalizesSearch;
use Wirechat\Wirechat\Livewire\Concerns\ReauthorizesDialog;
use Wirechat\Wirechat\Livewire\Concerns\ReceivesLiveUpdates;
use Wirechat\Wirechat\Models\Conversation;
use Wirechat\Wirechat\Models\Participant;
use Wirechat\Wirechat\Panel;
use Wirechat\Wirechat\Queries\ParticipantSearch;
use Wirechat\Wirechat\Support\Access;

class PastMembers extends ModalComponent
{
    use BoundsPageSize;
    use HasPanel;
    use NormalizesSearch;
    use ReauthorizesDialog;
    use ReceivesLiveUpdates;

    #[Locked]
    public Conversation $conversation;

    #[Locked]
    public $group;

    #[FlatInput]
    public $search;

    /** @var Collection<int, Participant>|null */
    #[Locked]
    public $pastMembers;

    #[Locked]
    public int $perPage = 10;

    #[Locked]
    public int $page = 1;

    #[Locked]
    public bool $canLoadMore = false;

    protected ?Participant $authParticipant = null;

    /** @var list<int|string> Rows rejected by the model during this request's page scan. */
    private array $skippedIds = [];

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
        $this->perPage = $this->boundedPageSize('perPage');
        $this->page = 1;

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
        abort_unless($this->search === null || is_string($this->search), 422);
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

    /** @return EloquentCollection<int, Participant> */
    private function restoredMembers(): EloquentCollection
    {
        // A dialog opened before an update may still send a plain collection.
        return $this->pastMembers instanceof EloquentCollection
            ? $this->pastMembers
            : new EloquentCollection($this->pastMembers?->all() ?? []);
    }

    public function render()
    {
        // Livewire restores existing rows even if they have since rejoined.
        $this->pastMembers = $this->restoredMembers()->loadMissing('actions')
            ->filter(fn (Participant $participant): bool => $participant->pastMembershipReason() !== null)
            ->values()
            ->loadMissing(['participantable', 'actions.actor.participantable']);

        return view('wirechat::livewire.chat.group.members.past');
    }

    protected function loadPastMembers(): int
    {

        if ($this->page === 1) {
            $this->pastMembers = new EloquentCollection;
            $this->skippedIds = [];
        }

        // An offset skips a member if someone on a previous page returns.
        $restored = $this->restoredMembers();
        $seen = [...$restored->modelKeys(), ...$this->skippedIds];
        $participants = $this->conversation->participants()
            ->withoutGlobalScopes()
            ->when($seen !== [], fn ($query) => $query->whereKeyNot($seen))
            ->where(function ($query) {
                $query->whereNotNull('exited_at')
                    ->orWhereHas('actions', function ($actionQuery) {
                        $actionQuery->whereIn('type', [
                            Actions::REMOVED_BY_ADMIN->value,
                            ...Actions::bannedValues(),
                        ]);
                    });
            })
            ->when(filled($this->search), function ($query) {
                $search = new ParticipantSearch($this->panel()->getSearchableAttributes(), (string) $this->search);
                $query->whereHas('participantable', $search->apply(...));
            })
            ->latest('updated_at')
            ->orderBy('id')
            ->limit($this->perPage + 1)
            ->get();

        $this->canLoadMore = $participants->count() > $this->perPage;
        $items = $participants->take($this->perPage);
        $restored->concat($items)->loadMissing('actions');

        $filtered = $items->filter(fn (Participant $participant): bool => $participant->pastMembershipReason() !== null);
        $this->skippedIds = [...$this->skippedIds, ...$items->diff($filtered)->modelKeys()];
        $this->pastMembers = $restored->merge($filtered)->values();

        return $filtered->count();
    }

    #[\Override]
    protected function authorizeDialog(): void
    {
        self::authorizeDialogAccess($this->panel(), ['conversation' => $this->conversation]);
    }

    #[\Override]
    public static function authorizeDialogAccess(Panel $panel, array $arguments): void
    {
        abort_unless(Access::group(auth()->user(), 'manageMembers', $arguments['conversation']->group), 403, __('wirechat::errors.cannot_view_past_members'));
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
