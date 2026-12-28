<?php

namespace Wirechat\Wirechat\Panel\Concerns;

use Closure;

/**
 * Personal lists of people, such as family or work, to filter the chat list by.
 * Only their owner sees them. Off by default.
 *
 * @method mixed evaluate(mixed $value, array $data = [], array $namedInjections = [])
 */
trait HasContactLists
{
    protected bool|Closure $contactLists = false;

    public function contactLists(bool|Closure $condition = true): static
    {
        $this->contactLists = $condition;

        return $this;
    }

    public function hasContactLists(): bool
    {
        return (bool) $this->evaluate($this->contactLists);
    }
}
