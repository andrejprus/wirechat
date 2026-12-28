<?php

namespace Wirechat\Wirechat\View\Composers;

use Livewire\Component;
use Wirechat\Wirechat\Support\Toast as FlashedToast;

/** components.toast: what a form post left to be said. */
class Toast extends Composer
{
    #[\Override]
    protected function data(array $data, ?Component $component): array
    {
        return ['flashedToast' => session(FlashedToast::FLASH)];
    }
}
