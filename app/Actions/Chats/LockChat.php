<?php

namespace Wirechat\Wirechat\Actions\Chats;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Model;
use Wirechat\Wirechat\Services\ChatLocks;

/**
 * Closes a chat behind its PIN again in this session, from its row in the list
 * or from the open chat. It touches only the viewer's own PIN.
 */
class LockChat
{
    /** @return bool False where the viewer set no PIN on the chat. */
    public function handle(Model|Authenticatable|null $viewer, mixed $conversationId): bool
    {
        $locks = app(ChatLocks::class);
        $lock = $locks->find($conversationId, $viewer);

        if ($lock === null) {
            return false;
        }

        $locks->lock($lock);

        return true;
    }
}
