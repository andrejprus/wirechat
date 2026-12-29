<?php

namespace Wirechat\Wirechat\Actions\Chats;

use Closure;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Model;
use Wirechat\Wirechat\Models\Conversation;
use Wirechat\Wirechat\Services\AwaitingReply;

/**
 * The marks a member sets on a chat from its row in the list: read, unread, and
 * that no reply is awaited any more.
 *
 * `$offered` hands over the chat of the row, or refuses where its menu does not
 * offer the entry of that name (see ChatRowMenu::entry).
 */
class MarkChat
{
    /** @param  Closure(string): Conversation  $offered */
    public function read(Closure $offered): Conversation
    {
        $chat = $offered('read');
        $chat->markAsRead();

        return $chat;
    }

    /** @param  Closure(string): Conversation  $offered */
    public function unread(Model|Authenticatable|null $viewer, Closure $offered): Conversation
    {
        $chat = $offered('unread');
        $chat->markAsUnread($viewer);

        return $chat;
    }

    /**
     * The chat leaves the top of the list and stays out until something new arrives.
     *
     * @param  Closure(string): Conversation  $offered
     */
    public function dismissReply(Model|Authenticatable|null $viewer, Closure $offered): Conversation
    {
        $chat = $offered('noreply');
        $participant = $chat->participant($viewer);
        abort_if($participant === null, 403);

        app(AwaitingReply::class)->dismiss($participant);

        return $chat;
    }
}
