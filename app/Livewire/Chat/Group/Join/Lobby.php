<?php

namespace Wirechat\Wirechat\Livewire\Chat\Group\Join;

use Closure;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Livewire\Attributes\Locked;
use Wirechat\Wirechat\Actions\Groups\JoinByInvite;
use Wirechat\Wirechat\Actions\Groups\RequestToJoinByInvite;
use Wirechat\Wirechat\Facades\Wirechat;
use Wirechat\Wirechat\Livewire\Chat\Group\ChecksInviteContext;
use Wirechat\Wirechat\Livewire\Concerns\ChecksGroupPassword;
use Wirechat\Wirechat\Livewire\Concerns\HasPanel;
use Wirechat\Wirechat\Livewire\Concerns\ModalComponent;
use Wirechat\Wirechat\Livewire\Concerns\OpensAsDialog;
use Wirechat\Wirechat\Livewire\Concerns\RateLimitsActions;
use Wirechat\Wirechat\Livewire\Concerns\ReauthorizesDialog;
use Wirechat\Wirechat\Livewire\Concerns\ReceivesLiveUpdates;
use Wirechat\Wirechat\Livewire\Concerns\RechecksLobbyGroup;
use Wirechat\Wirechat\Livewire\Concerns\SendsToasts;
use Wirechat\Wirechat\Livewire\Concerns\Widget;
use Wirechat\Wirechat\Models\Conversation;
use Wirechat\Wirechat\Models\Group;
use Wirechat\Wirechat\Models\Invite;
use Wirechat\Wirechat\Panel;
use Wirechat\Wirechat\Queries\GroupMembership;
use Wirechat\Wirechat\Services\AgeRestrictions;
use Wirechat\Wirechat\Services\CountryRestrictions;
use Wirechat\Wirechat\Services\GroupRules;
use Wirechat\Wirechat\Support\Countries;
use Wirechat\Wirechat\Support\Enums\ToastType;

class Lobby extends ModalComponent
{
    use ChecksGroupPassword;
    use ChecksInviteContext;
    use HasPanel;
    use OpensAsDialog;
    use RateLimitsActions;
    use ReauthorizesDialog;
    use ReceivesLiveUpdates;
    use RechecksLobbyGroup;
    use SendsToasts;
    use Widget;

    #[Locked]
    public string $token = '';

    #[Locked]
    public ?Invite $invite = null;

    #[Locked]
    public ?Conversation $conversation = null;

    #[Locked]
    public ?Group $group = null;

    #[Locked]
    public bool $isMember = false;

    #[Locked]
    public bool $requiresApproval = false;

    #[Locked]
    public bool $hasPendingJoinRequest = false;

    #[Locked]
    public bool $joinBlocked = false;

    /** Why the viewer cannot enter, if the countries, the minimum age or a lack of room keep them out. */
    #[Locked]
    public ?string $limitNotice = null;

    /**
     * Empty, for subclasses that call parent::hydrate(). Untyped, so theirs may
     * be typed or not. The re-check is a trait hook.
     */
    public function hydrate() {}

    public function mount(): void
    {
        $this->initializePanel($this->panel);

        abort_unless($this->lobbyEnabled(), 404);

        abort_unless(auth()->check(), 401);

        $this->resolveContext();
        $this->syncState();
    }

    /** Whether the panel offers this way into a group. */
    protected function lobbyEnabled(): bool
    {
        return $this->panel()->hasGroupInvitations();
    }

    protected function recheckLobbyGroup(): void
    {
        // Let ReauthorizesDialog distinguish a passive close from a failed join.
        try {
            if ($this->conversation && ! Wirechat::conversationModelClass()::query()->whereKey($this->conversation->getKey())->exists()) {
                $this->conversation = null;
            }
        } catch (ModelNotFoundException) {
            $this->conversation = null;
        }
    }

    #[\Override]
    protected function authorizeDialog(): void
    {
        abort_unless($this->panel()->hasGroupInvitations(), 404);
        $this->checkInviteContext($this->invite);
        abort_unless($this->invite->token === $this->token, 404);

        // Only a direct join attempt reports an expired link with a toast.
        // Other requests must not refresh the preview after revocation.
        abort_unless($this->invite->isActive() || $this->requestIsSingleCall('proceed', ['password']), 410);
    }

    #[\Override]
    public static function authorizeDialogAccess(Panel $panel, array $arguments): void
    {
        abort_unless($panel->hasGroupInvitations(), 404);
        $invite = self::activeInvite($panel, $arguments['token']);
        abort_unless($invite->inviteable instanceof Group && $invite->inviteable->conversation()->exists(), 404);
    }

    private static function activeInvite(Panel $panel, string $token): Invite
    {
        $invite = Wirechat::inviteModelClass()::query()
            ->forPanel($panel->getId())
            ->where('token', $token)
            ->with('inviteable')
            ->firstOrFail();

        abort_unless($invite->isActive(), 410, __('wirechat::chat.group.join.lobby.messages.invite_inactive'));

        return $invite;
    }

    protected function resolveContext(): void
    {
        $invite = self::activeInvite($this->panel(), $this->token);
        $group = $invite->inviteable;

        abort_unless($group instanceof Group, 404);
        $group->loadMissing('cover');

        /** @var Conversation $conversation */
        $conversation = $group->conversation()->withCount('participants')->firstOrFail();
        $group->setRelation('conversation', $conversation);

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
        $this->requiresPassword = ! $this->isMember && $this->group->hasPassword();

        $restrictions = app(CountryRestrictions::class);
        $this->limitNotice = $this->isMember || $restrictions->admits($this->group, $auth)
            ? null
            : $restrictions->refusal($auth).' '.__('wirechat::countries.only', ['countries' => Countries::names($this->group->allowedCountries())]);

        $ages = app(AgeRestrictions::class);

        if ($this->limitNotice === null && ! $this->isMember && ! $ages->admits($this->group, $auth)) {
            $this->limitNotice = $ages->refusal($auth).' '.__('wirechat::age.only', ['age' => $this->group->minimumAge()]);
        }

        // A full group says so instead of offering a join that would be refused. A
        // request for approval may still wait there for a place.
        if ($this->limitNotice === null && ! $this->isMember && ! $this->joinBlocked && ! $this->requiresApproval && $this->conversation->isGroupFull()) {
            $this->limitNotice = __('wirechat::new.chat.groups.full');
        }
    }

    public function proceed()
    {
        $auth = auth()->user();
        $password = $this->pullPassword();

        if (! $this->isStillOpen()) {
            $this->closeUnavailable();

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

        if ($this->limitNotice !== null) {
            $this->dispatch('wirechat-toast', type: ToastType::Error->value, message: $this->limitNotice);

            return null;
        }

        if ($this->requiresApproval && $this->hasPendingJoinRequest) {
            $this->dispatch('wirechat-toast', type: ToastType::Info->value, message: __('wirechat::chat.group.join.lobby.messages.pending_request'));

            return null;
        }

        $verified = $this->verifyGroupPassword($password);

        if ($verified === null) {
            return null;
        }

        if (! $this->withinRateLimit('join_requests')) {
            return null;
        }

        $ensurePassword = fn () => $this->ensureGroupPasswordUnchanged($verified);

        if ($this->requiresApproval) {
            if (! $this->sendRequest($auth, $ensurePassword)) {
                $this->closeUnavailable();

                return null;
            }

            $this->syncState();

            $this->notifyDone(__('wirechat::chat.group.join.lobby.messages.request_sent'));

            return null;
        }

        if (! $this->enter($auth, $ensurePassword)) {
            $this->closeUnavailable();

            return null;
        }

        return $this->redirectAfterJoin();
    }

    /** Whether the way in that opened this page still works. */
    protected function isStillOpen(): bool
    {
        return $this->invite->isActive();
    }

    /**
     * Asks the admins to let the person in. False when the way in closed meanwhile.
     *
     * @param  Closure(): void  $ensurePassword
     */
    protected function sendRequest(Model|Authenticatable $user, Closure $ensurePassword): bool
    {
        app(RequestToJoinByInvite::class)->handle($this->conversation, $this->group, $user, $this->invite, $ensurePassword);

        return true;
    }

    /**
     * Lets the person in. False when the way in closed meanwhile.
     *
     * @param  Closure(): void  $ensurePassword
     */
    protected function enter(Model|Authenticatable $user, Closure $ensurePassword): bool
    {
        return app(JoinByInvite::class)->handle($this->conversation, $this->group, $user, $this->invite, $ensurePassword, function (Invite $invite): void {
            $this->checkInviteContext($invite);
            abort_unless($invite->token === $this->token, 404);
            $this->invite = $invite;
        });
    }

    protected function unavailableMessage(): string
    {
        return __('wirechat::chat.group.join.lobby.messages.invite_inactive');
    }

    private function closeUnavailable(): void
    {
        $this->skipRender();
        $this->closeWirechatModal();
        $this->dispatch('wirechat-toast', type: ToastType::Error->value, message: $this->unavailableMessage());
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
                'rules' => [],
                'rulesUrl' => null,
                'membersPreview' => collect(),
                'remainingMembersCount' => 0,
            ]);
        }

        // Livewire restores the model without the count on later requests.
        if (! isset($this->conversation->participants_count)) {
            $this->conversation->loadCount('participants');
        }

        $membersPreview = GroupMembership::preview($this->conversation)->with('participantable')->get();
        $remainingMembersCount = max($this->conversation->participants_count - $membersPreview->count(), 0);

        $rules = $this->panel()->hasGroupRules() && ! $this->requiresPassword ? $this->group?->rules : null;

        return view('wirechat::livewire.chat.group.join.lobby', [
            'rules' => app(GroupRules::class)->segments($rules),
            'rulesUrl' => filled($rules) ? $this->rulesUrl() : null,
            'membersPreview' => $membersPreview,
            'remainingMembersCount' => $remainingMembersCount,
        ]);
    }

    /** The page of the rules, for someone who is not in the group yet. */
    protected function rulesUrl(): ?string
    {
        return $this->panel()->inviteRulesRouteIfRegistered($this->token);
    }

    protected function holdsLiveUpdatesWhileTyping(): bool
    {
        return true;
    }

    protected function liveTypedProperties(): array
    {
        return ['password'];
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
