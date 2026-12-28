<?php

namespace Wirechat\Wirechat\View\Composers;

use Livewire\Component;

/**
 * livewire.scripts and components.appearance-script.
 */
class AssetUrls extends Composer
{
    #[\Override]
    protected function data(array $data, ?Component $component): array
    {
        return [
            'runtimeUrl' => $this->versioned('wirechat.min.js'),
            'appearanceUrl' => $this->versioned('appearance.js'),
        ];
    }

    /** The publish time in the address, so a cache cannot serve the script of the last release. */
    private function versioned(string $file): string
    {
        $path = 'vendor/wirechat/'.$file;

        return asset($path).(is_file(public_path($path)) ? '?v='.filemtime(public_path($path)) : '');
    }
}
