<?php

namespace Wirechat\Wirechat\Livewire\Concerns;

/**
 * The arguments of a dialog can set the public $search property to anything, and
 * the queries expect text or null. Later updates are refused by the component.
 *
 * The hook runs before the component's own mount().
 */
trait NormalizesSearch
{
    public function initializeNormalizesSearch(): void
    {
        if ($this->search !== null && ! is_string($this->search)) {
            $this->search = is_int($this->search) || is_float($this->search) ? (string) $this->search : null;
        }
    }
}
