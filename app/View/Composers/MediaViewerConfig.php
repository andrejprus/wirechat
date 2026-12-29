<?php

namespace Wirechat\Wirechat\View\Composers;

use Livewire\Component;
use Wirechat\Wirechat\Livewire\Chat\Chat;
use Wirechat\Wirechat\Ui\Presenters\AttachmentPresenter;

/**
 * livewire.chat.partials.media-viewer.
 */
class MediaViewerConfig extends Composer
{
    #[\Override]
    protected function data(array $data, ?Component $component): array
    {
        $chat = $this->renderedBy($component, Chat::class);

        return app(AttachmentPresenter::class)->mediaViewer($chat->panel(), $data['conversation'], $chat->attachmentsHidden);
    }
}
