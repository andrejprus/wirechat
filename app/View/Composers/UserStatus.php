<?php

namespace Wirechat\Wirechat\View\Composers;

use Livewire\Component;

/** components.user-status: how long the shown status has left, at the moment it renders. */
class UserStatus extends Composer
{
    #[\Override]
    protected function data(array $data, ?Component $component): array
    {
        $status = $this->prop($data, 'status');
        $ends = $status['ends'] ?? null;
        $left = $ends === null ? null : max(0, $ends - now()->getTimestamp()) * 1000;

        return [
            // One that ran out since it was read is not shown.
            'shownStatus' => $status === null || $left === 0 ? null : $status,
            'statusLeft' => $left,
        ];
    }
}
