<?php

namespace Wirechat\Wirechat\View\Composers;

use Livewire\Component;
use Wirechat\Wirechat\Livewire\Chat\Chat;
use Wirechat\Wirechat\Ui\Presenters\AttachmentPresenter;

/**
 * livewire.chat.partials.image.
 */
class ImageAttachment extends Composer
{
    #[\Override]
    protected function data(array $data, ?Component $component): array
    {
        $panel = $this->renderedBy($component, Chat::class)->panel();

        return app(AttachmentPresenter::class)->image($panel, $data['attachment'] ?? null);
    }
}
