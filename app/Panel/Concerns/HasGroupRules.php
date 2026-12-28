<?php

namespace Wirechat\Wirechat\Panel\Concerns;

use Closure;

/**
 * A page of rules for each group, written by its admins. Off by default.
 *
 * @method mixed evaluate(mixed $value, array $data = [], array $namedInjections = [])
 */
trait HasGroupRules
{
    protected bool|Closure $groupRules = false;

    public function groupRules(bool|Closure $condition = true): static
    {
        $this->groupRules = $condition;

        return $this;
    }

    public function hasGroupRules(): bool
    {
        return (bool) $this->evaluate($this->groupRules);
    }
}
