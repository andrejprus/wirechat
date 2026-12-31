<?php

namespace Wirechat\Wirechat\View\Composers;

use Livewire\Component;
use Wirechat\Wirechat\Ui\Presenters\PresencePresenter;

/**
 * The presence owner supplies the shared configuration once. Activity in
 * the composer only needs its conversation id.
 */
class PresenceConfig extends Composer
{
    #[\Override]
    protected function data(array $data, ?Component $component): array
    {
        // The Vue list stands on a page without a component, which names the panel.
        $panel = $component !== null && method_exists($component, 'panel') ? $component->panel() : ($data['presencePanel'] ?? null);

        return ['presence' => app(PresencePresenter::class)->present($panel, auth()->user())];
    }
}
