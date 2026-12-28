<?php

namespace Wirechat\Wirechat\Panel\Concerns;

use Closure;

/**
 * A PIN that a member can set on one of their own chats. Off by default.
 *
 * @method mixed evaluate(mixed $value, array $data = [], array $namedInjections = [])
 */
trait HasChatLocks
{
    protected bool|Closure $hasChatLocks = false;

    /** Turning it off hides the setup only: PINs already set are still asked for. */
    public function chatLocks(bool|Closure $condition = true): static
    {
        $this->hasChatLocks = $condition;

        return $this;
    }

    public function hasChatLocks(): bool
    {
        return (bool) $this->evaluate($this->hasChatLocks);
    }
}
