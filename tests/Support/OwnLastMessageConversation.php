<?php

namespace Wirechat\Wirechat\Tests\Support;

use Illuminate\Database\Eloquent\Relations\HasOne;
use Wirechat\Wirechat\Facades\Wirechat;
use Wirechat\Wirechat\Models\Conversation;

/** An application's model with its own idea of the last message. */
class OwnLastMessageConversation extends Conversation
{
    public function lastMessage(): HasOne
    {
        return $this->hasOne(Wirechat::messageModelClass(), 'conversation_id')->latestOfMany();
    }
}
