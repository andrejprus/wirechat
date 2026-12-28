<?php

namespace Wirechat\Wirechat\View\Composers;

use Livewire\Component;
use Wirechat\Wirechat\Facades\Wirechat;
use Wirechat\Wirechat\Services\ChatLocks;

/**
 * pages.chat and pages.chats: the layout of the current panel.
 */
class PageLayout extends Composer
{
    #[\Override]
    protected function data(array $data, ?Component $component): array
    {
        return [
            'pageLayout' => Wirechat::currentPanel()->getLayout(),
            'chatLocked' => app(ChatLocks::class)->isClosed(request()->route('conversation'), auth()->user()),
        ];
    }
}
