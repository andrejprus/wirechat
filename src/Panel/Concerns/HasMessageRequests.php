<?php

namespace Wirechat\Wirechat\Panel\Concerns;

use Closure;

trait HasMessageRequests
{
    protected bool|Closure $hasMessageRequests = false;

    protected int|Closure $maxPendingRequestMessages = 3;

    protected int|Closure $messageRequestCooldownDays = 7;

    public function messageRequests(bool|Closure $condition = true): static
    {
        $this->hasMessageRequests = $condition;

        return $this;
    }

    public function hasMessageRequests(): bool
    {
        return (bool) $this->evaluate($this->hasMessageRequests);
    }

    /**
     * How many messages a sender may put in a thread while its request is pending.
     * Only applies when message requests are enabled.
     */
    public function maxPendingRequestMessages(int|Closure $limit): static
    {
        $this->maxPendingRequestMessages = $limit;

        return $this;
    }

    public function getMaxPendingRequestMessages(): int
    {
        return max(0, (int) $this->evaluate($this->maxPendingRequestMessages));
    }

    /**
     * How many days a sender must wait before sending a new request to someone
     * who dismissed one. Zero turns the wait off.
     */
    public function messageRequestCooldownDays(int|Closure $days): static
    {
        $this->messageRequestCooldownDays = $days;

        return $this;
    }

    public function getMessageRequestCooldownDays(): int
    {
        return max(0, (int) $this->evaluate($this->messageRequestCooldownDays));
    }
}
