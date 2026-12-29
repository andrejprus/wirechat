<?php

namespace Wirechat\Wirechat\View\Composers;

use Livewire\Component;
use Wirechat\Wirechat\Livewire\Chat\Chat;
use Wirechat\Wirechat\Ui\Presenters\AttachmentPresenter;

/**
 * livewire.chat.partials.photo-tags: the people named on a sent photo.
 */
class PhotoTagList extends Composer
{
    #[\Override]
    protected function data(array $data, ?Component $component): array
    {
        $chat = $this->renderedBy($component, Chat::class);

        return app(AttachmentPresenter::class)->photoTags($chat->conversation, $chat->auth, $data['message']);
    }
}
