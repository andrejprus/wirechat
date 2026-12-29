<?php

namespace Wirechat\Wirechat\Actions\Chats;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Model;
use Wirechat\Wirechat\Models\Conversation;
use Wirechat\Wirechat\Panel;
use Wirechat\Wirechat\Support\Access;

/**
 * Clears the history of a private chat, or of the one with oneself, or deletes
 * such a chat, each for the viewer alone: the open chat or one from the list. The
 * caller has checked that the viewer may view the chat and that no PIN closes it.
 */
class RemoveChat
{
    /** @param  ?Model  $participant  the viewer's own, as the screen holds it */
    public function clear(Panel $panel, Model|Authenticatable|null $viewer, Conversation $conversation, ?Model $participant): void
    {
        abort_unless($viewer !== null, 401);
        abort_unless($panel->hasClearChatAction(), 403);
        $this->authorize($conversation, $participant);

        $conversation->clearFor($viewer);
    }

    /** @param  ?Model  $participant  the viewer's own, as the screen holds it */
    public function delete(Panel $panel, Model|Authenticatable|null $viewer, Conversation $conversation, ?Model $participant): void
    {
        abort_unless($viewer !== null, 401);
        abort_unless($panel->hasDeleteChatAction(), 403);
        $this->authorize($conversation, $participant);

        $conversation->deleteFor($viewer);
    }

    private function authorize(Conversation $conversation, ?Model $participant): void
    {
        abort_unless($participant !== null, 403, __('wirechat::chat.message_request.messages.accept_required'));
        abort_unless($conversation->isSelf() || $conversation->isPrivate(), 403, __('wirechat::errors.not_for_groups'));
        abort_unless(Access::removableChat($conversation), 403);
    }
}
