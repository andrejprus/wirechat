<?php

namespace Wirechat\Wirechat\View\Composers;

use Livewire\Component;
use Wirechat\Wirechat\Livewire\Chat\Chat;
use Wirechat\Wirechat\Ui\Presenters\ChatFooterPresenter;

/**
 * livewire.chat.partials.attach-menu and livewire.chat.partials.previews: what
 * their file inputs accept.
 */
class AttachmentAccept extends Composer
{
    #[\Override]
    protected function data(array $data, ?Component $component): array
    {
        return app(ChatFooterPresenter::class)->accepts($this->renderedBy($component, Chat::class)->panel());
    }
}
