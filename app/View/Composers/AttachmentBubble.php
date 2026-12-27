<?php

namespace Wirechat\Wirechat\View\Composers;

use Livewire\Component;
use Wirechat\Wirechat\Support\ViewerTime;

/**
 * components.attachment-bubble.
 */
class AttachmentBubble extends Composer
{
    #[\Override]
    protected function data(array $data, ?Component $component): array
    {
        return ['clock' => ViewerTime::clock($this->prop($data, 'message')?->created_at)];
    }
}
