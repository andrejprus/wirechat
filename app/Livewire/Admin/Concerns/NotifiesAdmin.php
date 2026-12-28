<?php

namespace App\Livewire\Admin\Concerns;

use Wirechat\Wirechat\Livewire\Concerns\SendsToasts;

/** Says what was done in the words of the journal. One toast for a bulk action, not one per record. */
trait NotifiesAdmin
{
    use SendsToasts;

    protected function notifyRecorded(string $action): void
    {
        $this->notifyDone(__('account::journal.actions.'.$action), key: 'admin');
    }
}
