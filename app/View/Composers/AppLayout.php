<?php

namespace Wirechat\Wirechat\View\Composers;

use Livewire\Component;
use Wirechat\Wirechat\Facades\Wirechat;

/**
 * layouts.app: the title and favicon of the current panel.
 */
class AppLayout extends Composer
{
    #[\Override]
    protected function data(array $data, ?Component $component): array
    {
        $panel = Wirechat::currentPanel();

        return [
            'documentTitle' => $panel->getHeading() ?? config('app.name', 'Laravel'),
            'faviconUrl' => $panel->hasFavicon() ? $panel->getFavicon() : null,
        ];
    }
}
