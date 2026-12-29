<?php

namespace Wirechat\Wirechat\View\Composers;

use Livewire\Component;
use Wirechat\Wirechat\Ui\Presenters\ChatListRowsPresenter;

/**
 * livewire.chats.partials.message-body. The shipped rows hand it everything it
 * says; a published list may include it with the message alone.
 */
class ChatListLastLine extends Composer
{
    #[\Override]
    protected function data(array $data, ?Component $component): array
    {
        if (array_key_exists('showsReceipt', $data) || ! isset($data['lastMessage'])) {
            return [];
        }

        return app(ChatListRowsPresenter::class)->lastLine(
            $data['lastMessage'],
            (bool) ($data['locked'] ?? false),
            isset($data['group']),
            $data['attachmentLabel'] ?? null,
            $data['membershipLine'] ?? null,
            $data['receipt'] ?? null,
        );
    }
}
