<?php

namespace Wirechat\Wirechat\Livewire\Chat\Group\Join;

use Closure;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Model;
use Livewire\Attributes\Locked;
use Wirechat\Wirechat\Actions\Groups\JoinPublicGroup;
use Wirechat\Wirechat\Actions\Groups\RequestToJoinPublicGroup;
use Wirechat\Wirechat\Models\Conversation;
use Wirechat\Wirechat\Models\Group;
use Wirechat\Wirechat\Panel;
use Wirechat\Wirechat\Queries\GroupSearch;

/**
 * The join page of a public group somebody found without an invite link. It
 * asks what an invite link asks: not banned, room, country, age, password,
 * rules and approval.
 */
class PublicLobby extends Lobby
{
    #[Locked]
    public int|string|null $publicGroup = null;

    #[\Override]
    protected function lobbyEnabled(): bool
    {
        return $this->panel()->hasPublicGroupDiscovery();
    }

    #[\Override]
    protected function authorizeDialog(): void
    {
        abort_unless($this->lobbyEnabled(), 404);

        // Only a join attempt reports a group that closed meanwhile with a toast.
        abort_unless($this->isStillOpen() || $this->requestIsSingleCall('proceed', ['password']), 404);
    }

    #[\Override]
    public static function authorizeDialogAccess(Panel $panel, array $arguments): void
    {
        $group = $arguments['publicGroup'] ?? null;

        abort_unless((is_int($group) || is_string($group)) && self::search($panel)->open($group) !== null, 404);
    }

    #[\Override]
    protected function resolveContext(): void
    {
        $group = $this->openGroup();
        abort_if($group === null, 404);
        $group->loadMissing('cover');

        /** @var Conversation $conversation */
        $conversation = $group->conversation()->withCount('participants')->firstOrFail();
        $group->setRelation('conversation', $conversation);

        $this->group = $group;
        $this->conversation = $conversation;
    }

    /**
     * A full group says so instead of offering a join that would be refused. A
     * request for approval may still wait there for a place.
     */
    #[\Override]
    protected function syncState(): void
    {
        parent::syncState();

        if ($this->limitNotice === null && ! $this->isMember && ! $this->joinBlocked && ! $this->requiresApproval && $this->conversation->isGroupFull()) {
            $this->limitNotice = __('wirechat::new.chat.groups.full');
        }
    }

    #[\Override]
    protected function isStillOpen(): bool
    {
        return $this->openGroup() !== null;
    }

    #[\Override]
    protected function sendRequest(Model|Authenticatable $user, Closure $ensurePassword): bool
    {
        return app(RequestToJoinPublicGroup::class)->handle($this->conversation, $user, $ensurePassword, fn (): ?Group => $this->openGroup());
    }

    #[\Override]
    protected function enter(Model|Authenticatable $user, Closure $ensurePassword): bool
    {
        return app(JoinPublicGroup::class)->handle($this->conversation, $user, $ensurePassword, fn (): ?Group => $this->openGroup());
    }

    #[\Override]
    protected function unavailableMessage(): string
    {
        return __('wirechat::new.chat.groups.unavailable');
    }

    #[\Override]
    protected function rulesUrl(): ?string
    {
        return $this->panel()->groupRulesRouteIfRegistered($this->conversation->getKey());
    }

    /** This page lies over "New chat", which closes with it. */
    #[\Override]
    protected function redirectAfterJoin()
    {
        $this->forceClose();

        return parent::redirectAfterJoin();
    }

    private function openGroup(): ?Group
    {
        return $this->publicGroup === null ? null : self::search($this->panel())->open($this->publicGroup);
    }

    private static function search(Panel $panel): GroupSearch
    {
        /** @var Model $viewer */
        $viewer = auth()->user();

        return new GroupSearch($panel, $viewer);
    }
}
