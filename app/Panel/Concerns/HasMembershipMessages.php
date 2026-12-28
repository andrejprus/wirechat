<?php

namespace Wirechat\Wirechat\Panel\Concerns;

use Closure;

/**
 * Lines in a group's history about its members: who joined and how. Off by default.
 *
 * @method mixed evaluate(mixed $value, array $data = [], array $namedInjections = [])
 */
trait HasMembershipMessages
{
    protected bool|Closure $membershipMessages = false;

    public function membershipMessages(bool|Closure $condition = true): static
    {
        $this->membershipMessages = $condition;

        return $this;
    }

    public function hasMembershipMessages(): bool
    {
        return (bool) $this->evaluate($this->membershipMessages);
    }
}
