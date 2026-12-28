<?php

namespace Wirechat\Wirechat\Panel\Concerns;

use Closure;

trait HasMessageLength
{
    protected int|Closure $maxMessageLength = 1700;

    protected bool|Closure $messageSplitting = false;

    protected int|Closure $maxMessageParts = 10;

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

    /**
     * A text longer than one message is sent as several, in order, instead of being
     * cut off in the composer; long messages are shown folded. $maxParts messages
     * is the most one text may make.
     */
    public function messageSplitting(bool|Closure $condition = true, int|Closure $maxParts = 10): static
    {
        $this->messageSplitting = $condition;
        $this->maxMessageParts = $maxParts;

        return $this;
    }

    public function hasMessageSplitting(): bool
    {
        return (bool) $this->evaluate($this->messageSplitting);
    }

    public function getMaxMessageParts(): int
    {
        return max(1, (int) $this->evaluate($this->maxMessageParts));
    }
}
