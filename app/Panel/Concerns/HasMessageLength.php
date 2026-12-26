<?php

namespace Wirechat\Wirechat\Panel\Concerns;

use Closure;

trait HasMessageLength
{
    protected int|Closure $maxMessageLength = 1700;

    /**
     * The longest text a user may send or save from the chat screen.
     *
     * Messages are stored in a TEXT column, so keep this well below 16,000.
     */
    public function maxMessageLength(int|Closure $characters): static
    {
        $this->maxMessageLength = $characters;

        return $this;
    }

    public function getMaxMessageLength(): int
    {
        return max(1, (int) $this->evaluate($this->maxMessageLength));
    }
}
