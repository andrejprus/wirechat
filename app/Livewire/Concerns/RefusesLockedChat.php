<?php

namespace Wirechat\Wirechat\Livewire\Concerns;

use Wirechat\Wirechat\Models\Conversation;
use Wirechat\Wirechat\Services\ChatLocks;

/** A chat behind its PIN opens none of the dialogs that show or change it (see ChatLocks). */
trait RefusesLockedChat
{
    protected static function refuseLockedChat(Conversation $conversation): void
    {
        abort_if(app(ChatLocks::class)->isClosed($conversation->getKey(), auth()->user()), 403, __('wirechat::chat_lock.is_locked'));
    }
}
