<?php

namespace Wirechat\Wirechat\View\Composers;

use Livewire\Component;
use Wirechat\Wirechat\Livewire\Chat\Chat;
use Wirechat\Wirechat\Support\MediaFrame;

/**
 * livewire.chat.partials.image.
 */
class ImageAttachment extends Composer
{
    #[\Override]
    protected function data(array $data, ?Component $component): array
    {
        $attachment = $data['attachment'] ?? null;
        $panel = $this->renderedBy($component, Chat::class)->panel();

        return MediaFrame::image($attachment) + [
            'imageSource' => $attachment?->thumbnailUrl('large', $panel) ?? $attachment?->url,
        ];
    }
}
