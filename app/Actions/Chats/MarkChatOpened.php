<?php

namespace Wirechat\Wirechat\Actions\Chats;

use Closure;
use Wirechat\Wirechat\Models\Conversation;
use Wirechat\Wirechat\Models\Participant;

/**
 * What opening a chat writes: it is read, its member was active now, and a
 * deletion of theirs that has expired is forgotten. The caller has checked that
 * the viewer may view the chat and that no PIN closes it.
 */
class MarkChatOpened
{
    /**
     * @param  ?Participant  $participant  the viewer's own, as the screen holds it
     * @param  Closure(): void  $unmarked  runs when the chat had been marked unread by hand, for a list to follow
     */
    public function handle(Conversation $conversation, ?Participant $participant, Closure $unmarked): void
    {
        $marked = $participant?->marked_unread_at !== null;

        $conversation->markAsRead();

        if ($marked) {
            $unmarked();
        }

        if ($participant === null) {
            return;
        }

        $participant->update(['last_active_at' => now()]);

        if ($participant->hasDeletedConversation(true) == false) {
            $participant->update(['conversation_deleted_at' => null]);
        }
    }
}
