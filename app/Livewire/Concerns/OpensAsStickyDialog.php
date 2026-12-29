<?php

namespace Wirechat\Wirechat\Livewire\Concerns;

/** A dialog that a click beside it does not close, so that a choice is not lost. */
trait OpensAsStickyDialog
{
    #[\Override]
    public static function modalAttributes(): array
    {
        return [
            'closeOnEscape' => true,
            'closeOnEscapeIsForceful' => false,
            'destroyOnClose' => true,
            'closeOnClickAway' => false,
        ];
    }
}
