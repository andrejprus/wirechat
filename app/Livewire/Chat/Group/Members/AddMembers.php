<?php

namespace Wirechat\Wirechat\Livewire\Chat\Group\Members;

use Illuminate\Database\Eloquent\Model;
use Livewire\Attributes\Locked;
use Livewire\WithFileUploads;
use Wirechat\Wirechat\Livewire\Concerns\CreatesGroupInvites;
use Wirechat\Wirechat\Livewire\Concerns\HasPanel;
use Wirechat\Wirechat\Livewire\Concerns\LoadsSearchParticipants;
use Wirechat\Wirechat\Livewire\Concerns\ModalComponent;
use Wirechat\Wirechat\Livewire\Concerns\ProtectsGroupAddPrivacy;
use Wirechat\Wirechat\Livewire\Concerns\ReauthorizesDialog;
use Wirechat\Wirechat\Livewire\Concerns\ResolvesPanelSearchResults;
use Wirechat\Wirechat\Models\Conversation;
use Wirechat\Wirechat\Models\Participant;
use Wirechat\Wirechat\Support\Access;
use Wirechat\Wirechat\Support\Enums\ToastType;
use Wirechat\Wirechat\Support\WriteTransaction;
use Wirechat\Wirechat\View\Composers\ComponentViewData;

class AddMembers extends ModalComponent
{
    use CreatesGroupInvites;
    use HasPanel;
    use LoadsSearchParticipants;
    use ProtectsGroupAddPrivacy;
    use ReauthorizesDialog;
    use ResolvesPanelSearchResults;
    use WithFileUploads;

    #[Locked]
    public Conversation $conversation;

    #[Locked]
    public $group;

    protected ?Participant $authParticipant = null;

    /** @var array<string, Participant>|null Only during preflight, never inside the write transaction. */
    private ?array $selectionHistory = null;

    #[Locked]
    public $users;

    public $search;

    #[Locked]
    public $selectedMembers;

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
        if (blank($this->search)) {
            $this->users = null;

            return;
        }

        $models = $this->groupAddableSearchResultModels();

        // A copy of the conversation holding only the results' participants, so the
        // user model's own membership check answers without a query each.
        $membership = (clone $this->conversation)->setRelation('participants', $this->participantsOf($models));

        $records = $this->participantsOf($models, withoutGlobalScopes: true)
            ->keyBy(fn (Participant $participant): string => $this->participantKey($participant->participantable_type, $participant->participantable_id));

        $this->users = $models
            ->map(fn (Model $model): array => $this->formatSearchResult(
                $model,
                $membership,
                $records->get($this->participantKey($model->getMorphClass(), $model->getKey())),
            ))
            ->values();
    }

    private function formatSearchResult(Model $model, Conversation $membership, ?Participant $participant): array
    {
        return [
            'id' => $model->getKey(),
            'type' => $model->getMorphClass(),
            'wirechat_name' => $model->wirechat_name,
            'wirechat_avatar_url' => $model->wirechat_avatar_url,
            'wirechat_subtitle' => data_get($model, 'wirechat_subtitle'),
            'belongsToConversation' => $model->belongsToConversation($membership),
            'isBanned' => (bool) $participant?->isBannedByAdmin(),
            'needsContact' => $this->needsContactBeforeGroupAdd($model),
        ];
    }

    public function toggleMember($id, string $class)
    {
        $this->authorizeAddMembersAccess();
        $this->refreshMemberCounts();

        if ($this->selectedMembers->contains(fn ($member) => (string) $member->getKey() === (string) $id && $member->getMorphClass() === $class)) {
            $this->selectedMembers = $this->selectedMembers
                ->reject(fn ($member) => (string) $member->getKey() === (string) $id && $member->getMorphClass() === $class)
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

            if ($participant?->isRemovedByAdmin()) {
                abort_unless($this->authParticipant?->isAdmin(), 403, __('wirechat::errors.add_removed_by_admin', ['member' => $model->wirechat_name]));
            }

            $this->selectedMembers->push($model);
            $this->newTotalCount = count($this->selectedMembers) + $this->exitingMembersCount;
        }
    }

    public function save()
    {
        $this->authorizeAddMembersAccess();

        if ($this->selectedMembers->isEmpty()) {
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
    }

    public function mount()
    {
        $this->initializePanel($this->panel);

        abort_unless(auth()->check(), 401);
        abort_unless(auth()->user()->belongsToConversation($this->conversation), 403);
        abort_if($this->conversation->isPrivate(), 403, __('wirechat::errors.private_no_members'));

        $this->conversation = $this->conversation->load('group')->loadCount('participants');
        $this->group = $this->conversation->group;
        $this->authParticipant = $this->conversation->participant(auth()->user());

        $this->authorizeAddMembersAccess();

        $this->exitingMembersCount = $this->conversation->participants_count;
        $this->newTotalCount = $this->exitingMembersCount;
        $this->selectedMembers = collect();
        $this->primaryInviteUrl = $this->resolvePrimaryInviteUrl();
    }

    public function render()
    {
        return view('wirechat::livewire.chat.group.members.add', [
            'maxGroupMembers' => $this->panel()->getMaxGroupMembers(),
        ]);
    }

    /** @see ComponentViewData */
    protected function wirechatViewData(array $data): array
    {
        return [
            'userRows' => collect($this->users)->map(fn (array $user, int|string $key): array => [
                'key' => $key,
                'user' => $user,
                'isAlreadyAParticipant' => $user['belongsToConversation'],
                'isBanned' => (bool) ($user['isBanned'] ?? false),
                'needsContact' => ! $user['belongsToConversation'] && (bool) ($user['needsContact'] ?? false),
            ])->values()->all(),
        ];
    }

    protected function authorizeAddMembersAccess(): void
    {
        $this->authParticipant = $this->conversation->participant(auth()->user());

        // Checks membership as well: a removed member keeps the dialog open.
        abort_unless(
            Access::group(auth()->user(), 'addMembers', $this->conversation->group),
            403,
            __('wirechat::errors.cannot_add_members')
        );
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
        $this->exitingMembersCount = $this->conversation->participants()->count();
        $this->newTotalCount = count($this->selectedMembers) + $this->exitingMembersCount;
    }
}
