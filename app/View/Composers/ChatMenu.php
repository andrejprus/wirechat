<?php

namespace Wirechat\Wirechat\View\Composers;

use Livewire\Component;
use Wirechat\Wirechat\Support\Mute;

/**
 * livewire.chats.partials.chat-menu.
 */
class ChatMenu extends Composer
{
    #[\Override]
    protected function data(array $data, ?Component $component): array
    {
        return ['muteDurations' => Mute::DURATIONS];
    }
}
