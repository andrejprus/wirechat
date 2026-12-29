<?php

namespace Wirechat\Wirechat\Panel\Concerns;

use Closure;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * What the group search of "New chat" lists. It always finds the groups a person
 * is in; public groups of others only where the panel turns discovery on.
 *
 * @method mixed evaluate(mixed $value, array $data = [], array $namedInjections = [])
 */
trait HasGroupSearch
{
    protected bool|Closure $publicGroupDiscovery = false;

    protected ?Closure $groupSearchQueryModifier = null;

    /**
     * Anyone who may use the panel finds public groups by name and can open
     * their join page, without an invite link.
     */
    public function publicGroupDiscovery(bool|Closure $condition = true): static
    {
        $this->publicGroupDiscovery = $condition;

        return $this;
    }

    public function hasPublicGroupDiscovery(): bool
    {
        return $this->hasGroups() && (bool) $this->evaluate($this->publicGroupDiscovery);
    }

    /**
     * Narrows the groups the search lists and that can be joined from it, as
     * for groups an administrator closed to newcomers. The query is one of groups.
     */
    public function modifyGroupSearchQuery(?Closure $callback): static
    {
        $this->groupSearchQueryModifier = $callback;

        return $this;
    }

    public function applyGroupSearchQueryModifier(Builder $query, ?Model $auth = null): Builder
    {
        if ($this->groupSearchQueryModifier !== null) {
            $this->evaluate(
                $this->groupSearchQueryModifier,
                ['query' => $query, 'auth' => $auth],
                [Builder::class => $query, Model::class => $auth],
            );
        }

        return $query;
    }
}
