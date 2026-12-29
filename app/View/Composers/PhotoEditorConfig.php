<?php

namespace Wirechat\Wirechat\View\Composers;

use Livewire\Component;
use Wirechat\Wirechat\Livewire\Chat\Chat;
use Wirechat\Wirechat\Ui\Presenters\ChatFooterPresenter;

/**
 * livewire.chat.partials.photo-editor.
 */
class PhotoEditorConfig extends Composer
{
    #[\Override]
    protected function data(array $data, ?Component $component): array
    {
        $chat = $this->renderedBy($component, Chat::class);

        return ['editor' => app(ChatFooterPresenter::class)->photoEditor($chat->panel(), $chat->conversation)];
    }
}
