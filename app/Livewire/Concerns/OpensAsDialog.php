<?php

namespace Wirechat\Wirechat\Livewire\Concerns;

/** A dialog that is discarded when it closes, by Escape too. */
trait OpensAsDialog
{
    #[\Override]
    public static function modalAttributes(): array
    {
        return [
            'closeOnEscape' => true,
            'closeOnEscapeIsForceful' => false,
            'destroyOnClose' => true,
        ];
    }
}
