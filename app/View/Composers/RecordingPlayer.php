<?php

namespace Wirechat\Wirechat\View\Composers;

use Livewire\Component;
use Wirechat\Wirechat\Ui\Presenters\AttachmentPresenter;

/**
 * components.recording-player.
 */
class RecordingPlayer extends Composer
{
    #[\Override]
    protected function data(array $data, ?Component $component): array
    {
        return app(AttachmentPresenter::class)->recording($this->prop($data, 'attachment'));
    }
}
