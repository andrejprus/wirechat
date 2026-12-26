<?php

namespace Wirechat\Wirechat\Panel\Concerns;

use Closure;

trait HasLiveUpdates
{
    protected bool|Closure $hasLiveUpdates = true;

    protected int $liveUpdatesThrottle = 1000;

    /**
     * Dialogs, the chat header and the chat list render again when somebody else
     * changes what they show. Needs broadcasting. The throttle is the shortest
     * time in milliseconds between two renders of one part.
     */
    public function liveUpdates(bool|Closure $condition = true, int $throttle = 1000): static
    {
        $this->hasLiveUpdates = $condition;
        $this->liveUpdatesThrottle = max(0, $throttle);

        return $this;
    }

    public function hasLiveUpdates(): bool
    {
        return $this->hasBroadcasting() && (bool) $this->evaluate($this->hasLiveUpdates);
    }

    public function getLiveUpdatesThrottle(): int
    {
        return $this->liveUpdatesThrottle;
    }
}
