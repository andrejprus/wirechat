<?php

namespace Wirechat\Wirechat\View\Composers;

use Livewire\Component;
use Wirechat\Wirechat\Support\MediaFrame;

/**
 * livewire.chat.partials.image.
 */
class ImageAttachment extends Composer
{
    #[\Override]
    protected function data(array $data, ?Component $component): array
    {
        return MediaFrame::image($data['attachment'] ?? null);
    }
}
