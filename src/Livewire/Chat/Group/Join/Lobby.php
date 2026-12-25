<?php

namespace Wirechat\Wirechat\Livewire\Chat\Group\Join;

use Livewire\Attributes\Locked;
use Wirechat\Wirechat\Facades\Wirechat;
use Wirechat\Wirechat\Livewire\Concerns\HasPanel;
use Wirechat\Wirechat\Livewire\Concerns\ModalComponent;
use Wirechat\Wirechat\Livewire\Concerns\RateLimitsActions;
use Wirechat\Wirechat\Livewire\Concerns\ReceivesLiveUpdates;
use Wirechat\Wirechat\Livewire\Concerns\Widget;
use Wirechat\Wirechat\Models\Conversation;
use Wirechat\Wirechat\Models\Group;
use Wirechat\Wirechat\Models\Invite;
use Wirechat\Wirechat\Support\Enums\ToastType;
use Wirechat\Wirechat\Support\WriteTransaction;

class Lobby extends ModalComponent
{
    use HasPanel;
    use RateLimitsActions;
    use ReceivesLiveUpdates;
    use Widget;

    #[Locked]
    public string $token;

    #[Locked]
    public ?Invite $invite = null;

    #[Locked]
    public ?Conversation $conversation = null;

    #[Locked]
    public ?Group $group = null;

    public bool $isMember = false;

    public bool $requiresApproval = false;

    public bool $hasPendingJoinRequest = false;

    public bool $joinBlocked = false;

    #[\Override]
    public static function modalAttributes(): array
    {
        return [
            'closeOnEscape' => true,
            'closeOnEscapeIsForceful' => false,
            'destroyOnClose' => true,
        ];
    }

    public function mount(): void
    {
        $this->initializePanel($this->panel);

        abort_unless($this->panel()->hasGroupInvitations(), 404);

        abort_unless(auth()->check(), 401);

        $this->resolveContext();
        $this->syncState();
    }

    public function hydrate(): void
    {
        // The group may have been deleted while the lobby was open.
        abort_if($this->conversation !== null && ! Wirechat::conversationModelClass()::query()->whereKey($this->conversation->getKey())->exists(), 404);
    }

    protected function resolveContext(): void
    {
        $invite = Wirechat::inviteModelClass()::query()
            ->where('panel_id', $this->panel()->getId())
            ->where('token', $this->token)
            ->with(['inviteable.cover', 'createdBy'])
            ->firstOrFail();

        abort_unless($invite->isActive(), 410, __('wirechat::chat.group.join.lobby.messages.invite_inactive'));

        $group = $invite->inviteable;

        abort_unless($group instanceof Group, 404);

        /** @var Conversation $conversation */
        $conversation = $group->conversation()
            ->with('group.cover')
            ->withCount('participants')
            ->firstOrFail();

        $this->invite = $invite;
        $this->group = $group;
        $this->conversation = $conversation;
    }

    protected function syncState(): void
    {
        $auth = auth()->user();

        $this->isMember = $auth->belongsToConversation($this->conversation);
        $this->joinBlocked = ! $this->isMember && $this->group->inviteJoinBlockedFor($auth);
        $this->requiresApproval = ! $this->isMember && $this->group->requiresInviteApproval();
        $this->hasPendingJoinRequest = $this->requiresApproval && $this->group->hasPendingJoinRequest($auth);
    }

    public function proceed()
    {
        $auth = auth()->user();

        $this->invite = $this->invite->fresh();

        if (! $this->invite->isActive()) {
            $this->dispatch('wirechat-toast', type: ToastType::Error->value, message: __('wirechat::chat.group.join.lobby.messages.invite_inactive'));

            return null;
        }

        $this->group = $this->group->fresh();
        $this->syncState();

        if ($this->isMember) {
            return $this->redirectAfterJoin();
        }

        if ($this->joinBlocked) {
            $this->dispatch('wirechat-toast', type: ToastType::Error->value, message: __('wirechat::chat.group.join.lobby.messages.join_blocked'));

            return null;
        }

        if ($this->requiresApproval && $this->hasPendingJoinRequest) {
            $this->dispatch('wirechat-toast', type: ToastType::Info->value, message: __('wirechat::chat.group.join.lobby.messages.pending_request'));

            return null;
        }

        if (! $this->withinRateLimit('join_requests')) {
            return null;
        }

        if ($this->requiresApproval) {
            $this->group->requestToJoin($auth, $this->invite);
            $this->syncState();

            $this->dispatch('wirechat-toast', type: ToastType::Success->value, message: __('wirechat::chat.group.join.lobby.messages.request_sent'));

            return null;
        }

        $joined = WriteTransaction::run($this->conversation, function () use ($auth): bool {
            // Locked so that two people cannot take the last use of a link.
            $invite = $this->invite->newQuery()->whereKey($this->invite->getKey())->lockForUpdate()->first();

            if (! $invite?->isActive()) {
                return false;
            }

            $this->invite = $invite;
            $hadPendingJoinRequest = $this->group->hasPendingJoinRequest($auth);

            if ($hadPendingJoinRequest) {
                $this->group->requestToJoin($auth, $invite);
            }

            $this->conversation->join($auth);

            if (! $hadPendingJoinRequest) {
                $invite->markUsed();
            }

            return true;
        });

        if (! $joined) {
            $this->dispatch('wirechat-toast', type: ToastType::Error->value, message: __('wirechat::chat.group.join.lobby.messages.invite_inactive'));

            return null;
        }

        return $this->redirectAfterJoin();
    }

    protected function redirectAfterJoin()
    {
        $this->closeWirechatModal();

        return $this->navigateToChat($this->conversation->id);
    }

    public function render()
    {
        if ($this->conversation === null) {
            return view('wirechat::livewire.chat.group.join.lobby', [
                'membersPreview' => collect(),
                'remainingMembersCount' => 0,
            ]);
        }

        // Livewire restores the model without the count on later requests.
        if ($this->conversation->participants_count === null) {
            $this->conversation->loadCount('participants');
        }

        $membersPreview = $this->conversation->participants()->with('participantable')->orderBy('id')->limit(6)->get();
        $remainingMembersCount = max($this->conversation->participants_count - $membersPreview->count(), 0);

        return view('wirechat::livewire.chat.group.join.lobby', [
            'membersPreview' => $membersPreview,
            'remainingMembersCount' => $remainingMembersCount,
        ]);
    }

    protected function liveScopes(): array
    {
        return ['participant' => ['join-request', 'membership']];
    }

    /** The answer to a request shows while the requester waits. */
    protected function applyLiveState(array $scopes): void
    {
        $this->group = $this->group?->fresh();

        if ($this->group) {
            $this->syncState();
        }
    }
}
