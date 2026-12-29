<?php

namespace Wirechat\Wirechat\View\Composers;

use Livewire\Component;
use Wirechat\Wirechat\Ui\Presenters\AttachmentPresenter;

/**
 * components.audio-player.
 */
class AudioPlayer extends Composer
{
    #[\Override]
    protected function data(array $data, ?Component $component): array
    {
        return app(AttachmentPresenter::class)->audio($this->prop($data, 'name'), $this->prop($data, 'src'), $this->prop($data, 'duration'));
    }
}
