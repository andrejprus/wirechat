<?php

namespace Wirechat\Wirechat\Livewire\Concerns;

/**
 * An open chat is checked again on every later request. A trait hook, not
 * hydrate(): a subclass may have its own hydrate() without losing the check.
 */
trait RechecksOpenChat
{
    public function hydrateRechecksOpenChat(): void
    {
        $this->recheckOpenChat();
    }

    abstract protected function recheckOpenChat(): void;
}
