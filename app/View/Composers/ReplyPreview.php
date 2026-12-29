<?php

namespace Wirechat\Wirechat\View\Composers;

use Livewire\Component;
use Wirechat\Wirechat\Livewire\Chat\Chat;
use Wirechat\Wirechat\Ui\Presenters\ReplyPreviewPresenter;

/** A composer preview can be rendered on its own, without the history or footer. */
final class ReplyPreview extends Composer
{
    #[\Override]
    protected function data(array $data, ?Component $component): array
    {
        $chat = $this->renderedBy($component, Chat::class);

        return app(ReplyPreviewPresenter::class)->present(
            $chat->panel(),
            $chat->conversation,
            $chat->auth,
            $data['replyMessage'] ?? null,
            static fn (): bool => $chat->attachmentsHidden,
        );
    }
}
