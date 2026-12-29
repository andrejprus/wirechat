<?php

namespace Wirechat\Wirechat\Livewire\Concerns;

use Wirechat\Wirechat\Models\Conversation;
use Wirechat\Wirechat\Ui\Presenters\ChatHeaderPresenter;

/**
 * The chat header shows how many members a group has. It is told the new
 * number, so the open chat and its messages are not rendered again.
 */
trait AnnouncesMemberCount
{
    protected function memberCountText(Conversation $conversation): string
    {
        return app(ChatHeaderPresenter::class)->memberCount($conversation);
    }

    protected function announceMemberCount(Conversation $conversation): void
    {
        $this->dispatch('wc-member-count', conversation: (string) $conversation->getKey(), text: $this->memberCountText($conversation));
    }
}
