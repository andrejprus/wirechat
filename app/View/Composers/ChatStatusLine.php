<?php

namespace Wirechat\Wirechat\View\Composers;

use Livewire\Component;
use Wirechat\Wirechat\Ui\Presenters\ChatHeaderPresenter;

/**
 * livewire.chat.partials.status: in the header of a chat and in its info panel.
 */
class ChatStatusLine extends Composer
{
    #[\Override]
    protected function data(array $data, ?Component $component): array
    {
        $panel = $component !== null && method_exists($component, 'panel') ? $component->panel() : null;

        return ['statusLine' => $panel === null ? null
            : app(ChatHeaderPresenter::class)->statusLine($panel, $data['conversation'], $data['memberCount'] ?? null)];
    }
}
