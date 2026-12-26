<?php

namespace Wirechat\Wirechat\Livewire\Concerns;

use Wirechat\Wirechat\PanelRegistry;

/**
 * For the modal and the drawers, which take their arguments from the browser.
 */
trait ChecksPanelArgument
{
    /**
     * PanelRegistry::get() would load any provider class named here, so only a
     * panel id, or the class of a provider the application has registered, stays.
     */
    protected function withoutUnregisteredPanel(array $arguments): array
    {
        $panel = $arguments['panel'] ?? null;

        if ($panel !== null && ! (is_string($panel)
            && (isset(app(PanelRegistry::class)->all()[$panel]) || app()->getProvider($panel) !== null))) {
            unset($arguments['panel']);
        }

        return $arguments;
    }
}
