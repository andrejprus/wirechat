<?php

namespace Wirechat\Wirechat\View\Composers;

use Livewire\Component;
use Wirechat\Wirechat\Support\MediaDuration;
use Wirechat\Wirechat\Support\Waveform;

/**
 * components.audio-player.
 */
class AudioPlayer extends Composer
{
    #[\Override]
    protected function data(array $data, ?Component $component): array
    {
        $duration = $this->prop($data, 'duration');

        return [
            // A sound file shows its title and a line, not a waveform.
            'waveform' => $this->prop($data, 'name') ? [] : Waveform::bars((string) $this->prop($data, 'src')),
            'durationLabel' => $duration ? MediaDuration::label((int) $duration) : '',
        ];
    }
}
