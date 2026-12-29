<?php

namespace Wirechat\Wirechat\Panel\Concerns;

use Closure;
use Wirechat\Wirechat\Models\Conversation;

/**
 * Trait HasGroups
 *
 * Enables group chat functionality with support for closures
 * and configuration of group limits.
 *
 * @method mixed evaluate(mixed $value, array $data = [], array $namedInjections = [])
 */
trait HasGroups
{
    /**
     * Whether group functionality is enabled.
     */
    protected bool|Closure $hasGroups = true;

    /**
     * The maximum number of members allowed in a group.
     */
    protected int $maxGroupMembers = 50;

    protected ?Closure $maxGroupMembersUsing = null;

    /**
     * Enable or disable groups.
     */
    public function groups(bool|Closure $condition = true): static
    {
        $this->hasGroups = $condition;

        return $this;
    }

    /**
     * Check if groups are enabled.
     */
    public function hasGroups(): bool
    {
        return (bool) $this->evaluate($this->hasGroups);
    }

    /**
     * Set the maximum number of group members.
     */
    public function maxGroupMembers(int $max): static
    {
        $this->maxGroupMembers = $max;

        return $this;
    }

    /**
     * Get the maximum number of group members.
     */
    public function getMaxGroupMembers(): int
    {
        return $this->maxGroupMembers;
    }

    /**
     * Give single groups a smaller limit of their own, which joining and adding
     * hold to. The callback returns null where only the panel limit applies.
     *
     * @param  (Closure(Conversation): ?int)|null  $callback
     */
    public function maxGroupMembersUsing(?Closure $callback): static
    {
        $this->maxGroupMembersUsing = $callback;

        return $this;
    }

    /** The most members of this group: its own limit where that is smaller. */
    public function getMaxGroupMembersFor(Conversation $conversation): int
    {
        $own = $this->maxGroupMembersUsing === null ? null : ($this->maxGroupMembersUsing)($conversation);

        return $own === null ? $this->maxGroupMembers : min($this->maxGroupMembers, $own);
    }
}
