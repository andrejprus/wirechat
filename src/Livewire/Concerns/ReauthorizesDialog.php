<?php

namespace Wirechat\Wirechat\Livewire\Concerns;

/**
 * A dialog can stay open after its user was removed or demoted, so the check
 * made when it opened is repeated on every later request.
 */
trait ReauthorizesDialog
{
    public function hydrateReauthorizesDialog(): void
    {
        abort_unless(auth()->check(), 401);

        $this->authorizeDialog();
    }

    abstract protected function authorizeDialog(): void;
}
