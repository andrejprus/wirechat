<?php

namespace Wirechat\Wirechat\Panel\Concerns;

use Closure;

/** Typing indicators, "online" and "last seen". */
trait HasPresence
{
    protected bool|Closure $hasPresence = true;

    public function presence(bool|Closure $condition = true): static
    {
        $this->hasPresence = $condition;

        return $this;
    }

    public function hasPresence(): bool
    {
        return (bool) $this->evaluate($this->hasPresence);
    }
}
