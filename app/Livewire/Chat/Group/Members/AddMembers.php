<?php

namespace Wirechat\Wirechat\Livewire\Chat\Group\Members;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Livewire\Attributes\Locked;
use Livewire\WithFileUploads;
use ReflectionMethod;
use Wirechat\Wirechat\Livewire\Concerns\AnnouncesMemberCount;
use Wirechat\Wirechat\Livewire\Concerns\CreatesGroupInvites;
use Wirechat\Wirechat\Livewire\Concerns\HasPanel;
use Wirechat\Wirechat\Livewire\Concerns\InspectsRequest;
use Wirechat\Wirechat\Livewire\Concerns\LoadsSearchParticipants;
use Wirechat\Wirechat\Livewire\Concerns\ModalComponent;
use Wirechat\Wirechat\Livewire\Concerns\ProtectsGroupAddPrivacy;
use Wirechat\Wirechat\Livewire\Concerns\ReauthorizesDialog;
use Wirechat\Wirechat\Livewire\Concerns\RefusesLockedChat;
use Wirechat\Wirechat\Livewire\Concerns\ResolvesPanelSearchResults;
use Wirechat\Wirechat\Livewire\Concerns\RestoresSelectedMembers;
use Wirechat\Wirechat\Livewire\Concerns\SendsToasts;
use Wirechat\Wirechat\Livewire\Concerns\ShowsPresence;
use Wirechat\Wirechat\Models\Conversation;
use Wirechat\Wirechat\Models\Participant;
use Wirechat\Wirechat\Panel;
use Wirechat\Wirechat\Queries\GroupMembership;
use Wirechat\Wirechat\Queries\PresenceAudience;
use Wirechat\Wirechat\Services\AgeRestrictions;
use Wirechat\Wirechat\Services\CountryRestrictions;
use Wirechat\Wirechat\Support\Access;
use Wirechat\Wirechat\Support\Countries;
use Wirechat\Wirechat\Support\Enums\ToastType;
use Wirechat\Wirechat\Support\WriteTransaction;
use Wirechat\Wirechat\View\Composers\ComponentViewData;

class AddMembers extends ModalComponent
{
    use AnnouncesMemberCount;
    use CreatesGroupInvites;
    use HasPanel;
    use InspectsRequest;
    use LoadsSearchParticipants;
    use ProtectsGroupAddPrivacy;
    use ReauthorizesDialog;
    use RefusesLockedChat;
    use ResolvesPanelSearchResults {
        panelSearchModels as private queryPanelSearchModels;
    }
    use RestoresSelectedMembers;
    use SendsToasts;
    use ShowsPresence;
    use WithFileUploads;

    #[Locked]
    public Conversation $conversation;

    #[Locked]
    public $group;

    protected ?Participant $authParticipant = null;

    /** @var array<string, Participant>|null Only during preflight, never inside the write transaction. */
    private ?array $selectionHistory = null;

    private bool $membershipChecked = false;

    #[Locked]
    public $users;

    public $search;

    /** @var list<string> Positions in the locked selection, never an authorization source. */
    #[Locked]
    public array $selectedMemberKeys = [];

    public $participants;

    #[Locked]
    public $newTotalCount;

    #[Locked]
    public $exitingMembersCount;

    #[Locked]
    public ?string $primaryInviteUrl = null;

    public static function closeOnClickAway(): bool
    {
        return false;
    }

    public static function closeModalOnEscape(): bool
    {
        return false;
    }

    #[\Override]
    public static function modalAttributes(): array
    {
        return [
            'closeOnEscape' => true,
            'closeOnEscapeIsForceful' => false,
            'dispatchCloseEvent' => false,
            'destroyOnClose' => true,
            'closeOnClickAway' => false,
        ];
    }

    /**
     * Search For users to create conversations with
     */
    public function updatedSearch()
    {
        $this->refreshPicker(recount: false);
    }

    /** @return Collection<int, Model> */
    private function loadSearchResults(): Collection
    {
        $models = $this->groupAddableSearchResultModels();
        $history = $this->participantsOf($models, withoutGlobalScopes: true);

        // The default scopes only exclude rows. If no history exists, a
        // second lookup of the same identities cannot find active members.
        $participant = $this->conversation->participants()->getRelated();
        $active = $history->isEmpty() && $this->conversation::class === Conversation::class
            && $participant::class === Participant::class
            && $participant->usesStandardMembershipScopes()
            ? $history
            : $this->participantsOf($models);
        $membership = (clone $this->conversation)->setRelation('participants', $active);

        $records = $history
            ->keyBy(fn (Participant $participant): string => $this->participantKey($participant->participantable_type, $participant->participantable_id));

        $statuses = $this->presenceStatuses($models);
        $texts = $this->textStatuses($models);
        $this->users = $models
            ->map(fn (Model $model): array => $this->formatSearchResult(
                $model,
                $membership,
                $records->get($this->participantKey($model->getMorphClass(), $model->getKey())),
            ) + ['presence' => $statuses[PresenceAudience::key($model)] ?? null, 'text_status' => $texts[PresenceAudience::key($model)] ?? null])
            ->values();

        return $models;
    }

    private function formatSearchResult(Model $model, Conversation $membership, ?Participant $participant): array
    {
        return [
            'id' => $model->getKey(),
            'type' => $model->getMorphClass(),
            'wirechat_name' => $model->wirechat_name,
            'wirechat_avatar_url' => $model->wirechat_avatar_url,
            'wirechat_subtitle' => data_get($model, 'wirechat_visible_subtitle'),
            'belongsToConversation' => $model->belongsToConversation($membership),
            'isBanned' => (bool) $participant?->isBannedByAdmin(),
            'needsContact' => $this->needsContactBeforeGroupAdd($model),
            'outsideLimits' => $this->limitRefusal($model) !== null,
            'limitLabel' => app(CountryRestrictions::class)->admits($this->conversation->group, $model)
                ? __('wirechat::age.member_label') : __('wirechat::countries.member_label'),
        ];
    }

    public function toggleMember($id, string $class)
    {
        $this->authorizeAddMembersAccess();
        $this->refreshMemberCounts();

        if ($this->isSelected($id, $class)) {
            $this->selectedMembers = $this->selectedMembers
                ->reject(fn ($member) => $this->matchesPanelSearchResult($member, $id, $class))
                ->values();
            $this->newTotalCount = count($this->selectedMembers) + $this->exitingMembersCount;

            return;
        }

        $model = $this->resolveGroupAddableSearchResult($id, $class);

        if ($model) {
            abort_if($model->belongsToConversation($this->conversation), 403, __('wirechat::errors.already_member', ['member' => $model->wirechat_name]));

            if ($this->newTotalCount >= $this->panel()->getMaxGroupMembers()) {
                return $this->dispatch('show-member-limit-error');
            }

            $participant = $this->conversation->participant($model, withoutGlobalScopes: true);

            if ($participant?->isBannedByAdmin()) {
                $this->dispatch(
                    'wirechat-toast',
                    type: ToastType::Warning->value,
                    message: __('wirechat::errors.add_banned_by_admin', ['member' => $model->wirechat_name])
                );

                return;
            }
            abort_if($participant?->hasExited(), 403, __('wirechat::errors.add_left', ['member' => $model->wirechat_name]));

            if (($refusal = $this->limitRefusal($model)) !== null) {
                $this->dispatch('wirechat-toast', type: ToastType::Warning->value, message: $refusal);

                return;
            }

            if ($participant?->isRemovedByAdmin()) {
                abort_unless($this->authParticipant?->isAdmin(), 403, __('wirechat::errors.add_removed_by_admin', ['member' => $model->wirechat_name]));
            }

            $this->selectedMembers->push($model);
            $this->newTotalCount = count($this->selectedMembers) + $this->exitingMembersCount;
        }
    }

    private function isSelected(mixed $id, string $class): bool
    {
        if (! is_string($id) && ! is_int($id)) {
            return false;
        }

        // A preceding call in the same update may already have changed the selection.
        if ($this->requestIsSingleCall('toggleMember') && count($this->selectedMemberKeys) === count($this->selectedMembers)
            && ! in_array($this->participantKey($class, $id), $this->selectedMemberKeys, true)) {
            return false;
        }

        $this->restoreSelectedMembers();

        return $this->selectedMembers->contains(fn ($member) => $this->matchesPanelSearchResult($member, $id, $class));
    }

    /** @return Collection<int, Model> */
    protected function panelSearchModels(): Collection
    {
        $models = $this->queryPanelSearchModels();
        if ($this->selectedMemberKeys !== [] && $this->requestIsSingleCall('toggleMember')) {
            $this->reuseSelectedModels($models);
        }

        return $models;
    }

    /** @param  Collection<int, Model>  $models */
    private function reuseSelectedModels(Collection $models): void
    {
        // Reading a lazy chip's key triggers a query. Only reuse a clean result
        // with the exact class and locked identity, regardless of search order.
        $matches = $models->keyBy(fn (Model $model) => $this->participantKey($model->getMorphClass(), $model->getKey()));
        $defaults = [];
        $this->selectedMembers = $this->selectedMembers->map(function (Model $member, int $position) use ($matches, &$defaults): Model {
            $match = $matches->get($this->selectedMemberKeys[$position] ?? '');
            if (! $match instanceof Model || $match::class !== $member::class || ! $match->exists || $match->isDirty()) {
                return $member;
            }

            // Livewire restores a fresh instance on the writer. A search can
            // target a directory, a replica or a custom restoration policy.
            $class = $match::class;
            $default = $defaults[$class] ??= new $class;
            $db = $default->getConnection();

            return $match->getTable() === $default->getTable() && $match->getConnection() === $db
                && $db->getRawReadPdo() === null
                && (new ReflectionMethod($class, 'newQueryForRestoration'))->getDeclaringClass()->getName() === Model::class
                ? $match
                : $member;
        });
    }

    public function save()
    {
        $this->authorizeAddMembersAccess();
        $this->restoreSelectedMembers();

        if ($this->selectedMembers->isEmpty() || $this->missingSelectedMembers > 0) {
            return;
        }

        $this->refreshMemberCounts();

        if ($this->newTotalCount > $this->panel()->getMaxGroupMembers()) {
            return $this->dispatch('show-member-limit-error');
        }

        $this->loadSelectionPrivacy();
        foreach ($this->selectedMembers->chunk(250) as $batch) {
            try {
                if ($this->conversation::class === Conversation::class && $batch->count() > 1) {
                    $this->selectionHistory = $this->participantsOf($batch->filter(fn ($m) => $m instanceof Model), withoutGlobalScopes: true)
                        ->keyBy(fn (Participant $p) => $this->participantKey($p->participantable_type, $p->participantable_id))
                        ->all();
                }
                foreach ($batch as $member) {
                    if (! $member instanceof Model || ! $this->canAddSelectedMember($member)) {
                        return;
                    }
                }
            } finally {
                $this->selectionHistory = null;
            }
        }

        WriteTransaction::run($this->conversation, function (): void {
            $this->conversation->unsetRelation('participants');

            foreach ($this->selectedMembers as $member) {
                $alreadyExists = $member->belongsToConversation($this->conversation);

                if (! $alreadyExists) {
                    $this->conversation->addParticipant($member, undoAdminRemovalAction: $this->authParticipant?->isAdmin(), reviewedBy: auth()->user());
                }
            }
        });

        $this->closeWirechatModal();

        $this->dispatch('participantsCountUpdated', $this->newTotalCount)->to('wirechat.chat.group.info');
        // Broadcasts skip this tab, so the header under the dialog is told here.
        $this->announceMemberCount($this->conversation);
        $this->notifyDone(__('wirechat::toasts.members_added'));
    }

    public function mount()
    {
        $this->initializePanel($this->panel);

        abort_unless(auth()->check(), 401);
        abort_unless(auth()->user()->belongsToConversation($this->conversation), 403);
        abort_if($this->conversation->isPrivate(), 403, __('wirechat::errors.private_no_members'));

        $this->conversation = $this->conversation->load('group')->loadCount('participants');
        $this->group = $this->conversation->group;

        $this->authorizeAddMembersAccess();

        $this->exitingMembersCount = $this->conversation->participants_count;
        $this->newTotalCount = $this->exitingMembersCount;
        $this->selectedMembers = collect();
        $this->primaryInviteUrl = $this->resolvePrimaryInviteUrl();
    }

    public function render()
    {
        if ($this->wirechatPanelHydrated && ! $this->membershipChecked) {
            $this->refreshPicker(recount: true);
        } else {
            $this->restoreSelectedMembers();
            $this->newTotalCount = count($this->selectedMembers) + $this->exitingMembersCount;
        }

        $this->selectedMemberKeys = $this->selectedMembers->map(
            fn (Model $member) => $this->participantKey($member->getMorphClass(), $member->getKey())
        )->values()->all();

        return view('wirechat::livewire.chat.group.members.add', [
            'maxGroupMembers' => $this->panel()->getMaxGroupMembers(),
        ]);
    }

    /** Reconcile visible rows only. Selections made in another search are checked on save. */
    private function refreshPicker(bool $recount): void
    {
        $this->membershipChecked = true;
        $previousCount = $this->selectedMembers->count();
        if (blank($this->search)) {
            $this->users = null;
            $this->restoreSelectedMembers();
        } else {
            $matches = $this->loadSearchResults();
            $unavailable = collect($this->users)
                ->filter(fn (array $row) => $row['belongsToConversation'] || $row['isBanned'] || $row['needsContact'] || ($row['outsideLimits'] ?? false))
                ->keyBy(fn (array $row) => $this->participantKey($row['type'], $row['id']));

            if ($recount) {
                $this->reuseSelectedModels($matches);
            }
            $this->restoreSelectedMembers();
            $this->selectedMembers = $this->selectedMembers
                ->reject(fn (Model $member) => $unavailable->has($this->participantKey($member->getMorphClass(), $member->getKey())))
                ->values();
        }

        if ($recount || $previousCount !== $this->selectedMembers->count()) {
            $this->refreshMemberCounts();
        }
    }

    /** @see ComponentViewData */
    protected function wirechatViewData(array $data): array
    {
        $selected = array_fill_keys($this->selectedMemberKeys, true);

        $countries = app(CountryRestrictions::class)->enabled() ? ($this->conversation->group?->allowedCountries() ?? []) : [];

        return [
            'countryNames' => Countries::names($countries),
            'ownAccountSearched' => $this->searchedOwnAccount($this->users),
            'userRows' => collect($this->users)->map(function (array $user, int|string $key) use ($selected): array {
                $isAlreadyAParticipant = $user['belongsToConversation'];
                $isBanned = (bool) ($user['isBanned'] ?? false);
                $needsContact = ! $isAlreadyAParticipant && (bool) ($user['needsContact'] ?? false);
                $outsideLimits = ! $isAlreadyAParticipant && (bool) ($user['outsideLimits'] ?? false);
                $blocked = $isBanned || $needsContact || $outsideLimits;

                return [
                    'key' => $key,
                    'user' => $user,
                    'isAlreadyAParticipant' => $isAlreadyAParticipant,
                    'isSelected' => isset($selected[$this->participantKey($user['type'], $user['id'])]),
                    'isBanned' => $isBanned,
                    'needsContact' => $needsContact,
                    'outsideLimits' => $outsideLimits,
                    'limitLabel' => (string) ($user['limitLabel'] ?? ''),
                    'blocked' => $blocked,
                    'selectable' => ! $isAlreadyAParticipant && ! $blocked,
                ];
            })->values()->all(),
        ];
    }

    protected function authorizeAddMembersAccess(): void
    {
        $this->authParticipant = $this->conversation->participant(auth()->user());

        self::authorizeDialogAccess($this->panel(), ['conversation' => $this->conversation]);
    }

    #[\Override]
    public static function authorizeDialogAccess(Panel $panel, array $arguments): void
    {
        // Checks membership as well: a removed member keeps the dialog open.
        abort_unless(
            Access::group(auth()->user(), 'addMembers', GroupMembership::forPolicy($arguments['conversation'])),
            403,
            __('wirechat::errors.cannot_add_members')
        );
        self::refuseLockedChat($arguments['conversation']);
    }

    /** Why the countries or the minimum age of the group keep a person out, or null. */
    private function limitRefusal(Model $member): ?string
    {
        foreach ([app(CountryRestrictions::class), app(AgeRestrictions::class)] as $restrictions) {
            if (! $restrictions->admits($this->conversation->group, $member)) {
                return $restrictions->refusal($member);
            }
        }

        return null;
    }

    protected function canAddSelectedMember(Model $member): bool
    {
        if ($this->needsContactBeforeGroupAdd($member)) {
            $this->dispatch('wirechat-toast', type: ToastType::Error->value, message: $this->groupContactsOnlyMessage($member));

            return false;
        }

        if (! $this->canBeAddedToGroups($member)) {
            $this->dispatch('wirechat-toast', type: ToastType::Error->value, message: __('wirechat::chat.group.add_members.messages.group_add_privacy_denied', [
                'member' => data_get($member, 'wirechat_name', __('wirechat::chat.labels.user')),
            ]));

            return false;
        }

        if ($member->belongsToConversation($this->conversation)) {
            $this->dispatch('wirechat-toast', type: ToastType::Error->value, message: __('wirechat::errors.already_in_group', ['member' => $member->wirechat_name]));

            return false;
        }

        $participant = $this->selectionHistory === null
            ? $this->conversation->participant($member, withoutGlobalScopes: true)
            : ($this->selectionHistory[$this->participantKey($member->getMorphClass(), $member->getKey())] ?? null);

        if ($participant?->isBannedByAdmin()) {
            $this->dispatch('wirechat-toast', type: ToastType::Error->value, message: __('wirechat::errors.add_banned', ['member' => $member->wirechat_name]));

            return false;
        }

        if ($participant?->hasExited()) {
            $this->dispatch('wirechat-toast', type: ToastType::Error->value, message: __('wirechat::errors.add_left_this', ['member' => $member->wirechat_name]));

            return false;
        }

        if ($participant?->isRemovedByAdmin() && ! $this->authParticipant?->isAdmin()) {
            $this->dispatch('wirechat-toast', type: ToastType::Error->value, message: __('wirechat::errors.add_removed_this', ['member' => $member->wirechat_name]));

            return false;
        }

        if (($refusal = $this->limitRefusal($member)) !== null) {
            $this->dispatch('wirechat-toast', type: ToastType::Error->value, message: $refusal);

            return false;
        }

        return true;
    }

    protected function resolvePrimaryInviteUrl(): ?string
    {
        if (! $this->panel() || ! $this->panel()->hasGroupInvitations()) {
            return null;
        }

        if (! Access::group(auth()->user(), 'inviteViaLink', $this->group, $this->authParticipant)) {
            return null;
        }

        if ($this->wirechatPanelHydrated) {
            $current = $this->primaryInvites($this->group, $this->panel()->getId())->first();

            return $current ? $this->panel()->inviteRouteIfRegistered($current->token) : null;
        }

        $invite = $this->findOrCreatePrimaryInvite($this->conversation, $this->group, $this->panel()->getId(), function () {
            $auth = auth()->user();

            return $this->createInviteWithUniqueToken($this->group->inviteLinks(), [
                'panel_id' => $this->panel()->getId(),
                'created_by_id' => $auth?->getKey(),
                'created_by_type' => $auth?->getMorphClass(),
                'is_primary' => true,
            ]);
        });

        return $this->panel()->inviteRouteIfRegistered($invite->token);
    }

    #[\Override]
    protected function authorizeDialog(): void
    {
        $this->authorizeAddMembersAccess();
        $this->group = $this->conversation->group;
        $this->primaryInviteUrl = $this->resolvePrimaryInviteUrl();
    }

    /** Read fresh: others may have joined while this dialog was open. */
    private function refreshMemberCounts(): void
    {
        $this->membershipChecked = true;
        $this->exitingMembersCount = $this->conversation->participants()->count();
        $this->newTotalCount = count($this->selectedMembers) + $this->exitingMembersCount;
    }
}
