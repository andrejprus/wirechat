<?php

namespace Wirechat\Wirechat\Livewire\Concerns;

use Wirechat\Wirechat\Models\Conversation;

/**
 * The chat header shows how many members a group has. It is told the new
 * number, so the open chat and its messages are not rendered again.
 */
trait AnnouncesMemberCount
{
    protected function memberCountText(Conversation $conversation): string
    {
        $count = $conversation->participants()->count();

        return trans_choice('wirechat::presence.group.members', $count, ['count' => $count]);
    }

    protected function announceMemberCount(Conversation $conversation): void
    {
        $this->dispatch('wc-member-count', conversation: (string) $conversation->getKey(), text: $this->memberCountText($conversation));
    }
}
