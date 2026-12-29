<?php

namespace Wirechat\Wirechat\Actions\Chats;

use Closure;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Model;
use Wirechat\Wirechat\Models\Conversation;
use Wirechat\Wirechat\Services\ChatArchive;

/** Puts a listed chat into the viewer's archive, or takes it out. */
class ArchiveChat
{
    /**
     * @param  Closure(string): Conversation  $offered  the chat of the row, refused where its
     *                                                  menu does not offer the entry of that name (see ChatRowMenu::entry)
     */
    public function handle(Model|Authenticatable|null $viewer, bool $archived, Closure $offered): Conversation
    {
        $chat = $offered($archived ? 'archive' : 'unarchive');
        $participant = $chat->participant($viewer);
        abort_if($participant === null, 403);

        app(ChatArchive::class)->set($participant, $archived);

        return $chat;
    }
}
