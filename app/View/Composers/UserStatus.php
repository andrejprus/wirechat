<?php

namespace Wirechat\Wirechat\View\Composers;

use Livewire\Component;
use Wirechat\Wirechat\Services\Statuses;

/** components.user-status: how long the shown status has left, at the moment it renders. */
class UserStatus extends Composer
{
    #[\Override]
    protected function data(array $data, ?Component $component): array
    {
        $status = $this->prop($data, 'status');
        $left = Statuses::millisecondsLeft($status['ends'] ?? null);

        return [
            // One that ran out since it was read is not shown.
            'shownStatus' => $status === null || $left === 0 ? null : $status,
            'statusLeft' => $left,
        ];
    }
}
