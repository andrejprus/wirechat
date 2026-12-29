<?php

namespace Wirechat\Wirechat\Livewire\Concerns;

/** A window that takes the whole screen, as the settings do, and is discarded when it closes. */
trait OpensAsSettingsWindow
{
    #[\Override]
    public static function modalAttributes(): array
    {
        return [
            'settingsWindow' => true,
            'closeOnEscape' => true,
            'closeOnEscapeIsForceful' => false,
            'destroyOnClose' => true,
            'closeOnClickAway' => true,
        ];
    }
}
