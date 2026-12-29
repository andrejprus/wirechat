<?php

namespace Wirechat\Wirechat\View\Composers;

use Livewire\Component;
use Wirechat\Wirechat\Livewire\Chat\Chat;
use Wirechat\Wirechat\Support\VideoMetadata;

/**
 * livewire.chat.partials.attach-menu and livewire.chat.partials.previews: what
 * their file inputs accept, without what this server would refuse. An empty
 * list closes the input, as accept="" would allow everything.
 */
class AttachmentAccept extends Composer
{
    #[\Override]
    protected function data(array $data, ?Component $component): array
    {
        $panel = $this->renderedBy($component, Chat::class)->panel();

        return [
            'mediaAccept' => $this->accept($panel->getMediaUploadMimes()),
            'fileAccept' => $this->accept($panel->getFileMimes()),
        ];
    }

    /** @param  array<int|string, string>|null  $extensions */
    private function accept(?array $extensions): string
    {
        return collect(VideoMetadata::acceptedExtensions($extensions ?? []))->map(fn (string $extension): string => '.'.$extension)->implode(',');
    }
}
