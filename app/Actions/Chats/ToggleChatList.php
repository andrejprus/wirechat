<?php

namespace Wirechat\Wirechat\Actions\Chats;

use Closure;
use Illuminate\Database\Eloquent\Collection;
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
     * @param  ?bool  $wanted  whether the list is to hold the chat; a screen that may repeat
     *                         a request says so, and null turns it over
     */
    public function handle(Model $viewer, mixed $list, Closure $offered, ?bool $wanted = null): Conversation
    {
        $chat = $offered('lists');
        $lists = app(ContactLists::class);
        $chosen = $lists->find($viewer, $list);

        if ($wanted === null || in_array($chosen->getKey(), $lists->holding($viewer, new Collection([$chosen]), $chat), true) !== $wanted) {
            $lists->toggleChat($viewer, $chosen, $chat);
        }

        return $chat;
    }
}
