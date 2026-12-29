<?php

namespace Wirechat\Wirechat\Actions\Chats;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Model;
use Wirechat\Wirechat\Models\Conversation;
use Wirechat\Wirechat\Panel;

/**
 * Opens the private chat with a person the way the panel does: as a message
 * request where it has them. The user's own methods say who may.
 */
class OpenPrivateChat
{
    /**
     * @return Conversation|null Null while a dismissed request keeps the user waiting.
     */
    public function handle(Model|Authenticatable $user, Model $peer, Panel $panel): ?Conversation
    {
        return $panel->hasMessageRequests()
            ? $user->sendMessageRequestTo($peer)
            : $user->createConversationWith($peer);
    }
}
