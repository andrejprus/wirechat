<?php

namespace Wirechat\Wirechat\Actions\Chats;

use Closure;
use Illuminate\Database\Eloquent\Model;
use Wirechat\Wirechat\Models\Conversation;
use Wirechat\Wirechat\Services\ContactLists;

/** Puts a listed chat into one of the viewer's own lists, or takes it out. */
class ToggleChatList
{
    /**
     * @param  mixed  $list  the list's id, as the browser sent it
     * @param  Closure(string): Conversation  $offered  the chat of the row, refused where its
     *                                                  menu does not offer the entry of that name (see ChatRowMenu::entry)
     */
    public function handle(Model $viewer, mixed $list, Closure $offered): Conversation
    {
        $chat = $offered('lists');
        $lists = app(ContactLists::class);
        $lists->toggleChat($viewer, $lists->find($viewer, $list), $chat);

        return $chat;
    }
}
