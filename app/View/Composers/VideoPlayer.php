<?php

namespace Wirechat\Wirechat\View\Composers;

use Livewire\Component;
use Wirechat\Wirechat\Support\MediaDuration;
use Wirechat\Wirechat\Support\MediaFrame;

/**
 * components.video.
 */
class VideoPlayer extends Composer
{
    #[\Override]
    protected function data(array $data, ?Component $component): array
    {
        $duration = $this->prop($data, 'duration');

        return [
            'isPortrait' => MediaFrame::isPortraitVideo(
                $this->prop($data, 'frameOrientation'), $this->prop($data, 'mediaWidth'), $this->prop($data, 'mediaHeight'),
            ),
            'durationLabel' => $duration ? MediaDuration::label((int) $duration) : '',
        ];
    }
}
