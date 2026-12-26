<?php

namespace Wirechat\Wirechat\Livewire\Concerns;

/**
 * A lobby checks on every later request that its group still exists. A trait
 * hook, not hydrate(): a subclass may have its own hydrate() without losing it.
 */
trait RechecksLobbyGroup
{
    public function hydrateRechecksLobbyGroup(): void
    {
        $this->recheckLobbyGroup();
    }

    abstract protected function recheckLobbyGroup(): void;
}
