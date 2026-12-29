<?php

namespace Wirechat\Wirechat\View\Composers;

use Livewire\Component;
use Wirechat\Wirechat\Ui\Presenters\AttachmentPresenter;

/**
 * components.video.
 */
class VideoPlayer extends Composer
{
    #[\Override]
    protected function data(array $data, ?Component $component): array
    {
        return app(AttachmentPresenter::class)->video(
            $this->prop($data, 'frameOrientation'), $this->prop($data, 'mediaWidth'), $this->prop($data, 'mediaHeight'), $this->prop($data, 'duration'),
        );
    }
}
