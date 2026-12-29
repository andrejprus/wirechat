<?php

namespace Wirechat\Wirechat\View\Composers;

use Livewire\Component;
use Wirechat\Wirechat\Livewire\Chat\Chat;
use Wirechat\Wirechat\Ui\Presenters\MessageTextPresenter;

/**
 * livewire.chat.partials.message: the text bubble of one message.
 */
class MessageBubble extends Composer
{
    #[\Override]
    protected function data(array $data, ?Component $component): array
    {
        $component = $this->renderedBy($component, Chat::class);

        return app(MessageTextPresenter::class)->present(
            $component->panel(),
            $component->auth,
            $data['message'] ?? null,
            $data['previousMessage'] ?? null,
            $data['nextMessage'] ?? null,
            (bool) $data['belongsToAuth'],
            (bool) $data['isGroup'],
            $component->messageOptions,
        );
    }
}
