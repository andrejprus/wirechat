<?php

namespace Wirechat\Wirechat\View\Composers;

use Livewire\Component;
use Wirechat\Wirechat\Models\Attachment;
use Wirechat\Wirechat\Support\MediaDuration;

/**
 * components.recording-player.
 */
class RecordingPlayer extends Composer
{
    #[\Override]
    protected function data(array $data, ?Component $component): array
    {
        $attachment = $this->prop($data, 'attachment');
        $duration = $attachment?->durationSeconds();

        return [
            'attachmentLabel' => Attachment::previewLabel($attachment),
            'durationLabel' => $duration ? MediaDuration::label($duration) : '',
        ];
    }
}
