<?php

namespace Wirechat\Wirechat\View\Composers;

use Livewire\Component;
use Wirechat\Wirechat\Models\Message;
use Wirechat\Wirechat\Ui\Presenters\PinnedMessagesPresenter;

/**
 * chat.partials.pinned-bar.
 */
class PinnedBar extends Composer
{
    #[\Override]
    protected function data(array $data, ?Component $component): array
    {
        $current = $data['currentPin'];

        return app(PinnedMessagesPresenter::class)->bar(
            $data['conversation'],
            $data['pinnedMessages'],
            $current instanceof Message ? $current : null,
            $data['pinState'],
            (bool) $data['attachmentsHidden'],
        );
    }
}
