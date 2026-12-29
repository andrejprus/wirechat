<?php

namespace Wirechat\Wirechat\Livewire\Concerns;

/** The window attributes of the drawer and widget shells. */
trait OpensAsDrawer
{
    public static function modalAttributes(): array
    {
        return [
            'closeOnEscape' => true,
            'closeOnEscapeIsForceful' => false,
            'dispatchCloseEvent' => true,
            'destroyOnClose' => true,
        ];
    }
}
