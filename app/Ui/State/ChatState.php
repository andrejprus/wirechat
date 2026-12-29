<?php

namespace Wirechat\Wirechat\Ui\State;

use Illuminate\Database\Eloquent\Model;
use Wirechat\Wirechat\Facades\Wirechat;
use Wirechat\Wirechat\Models\Conversation;
use Wirechat\Wirechat\Panel;
use Wirechat\Wirechat\Services\OpenChat;

/**
 * The reads of an open chat for its Vue screen. Every read passes the guards of the
 * chat's window first, in one order. Nothing here writes.
 */
class ChatState
{
    public function __construct(private readonly OpenChat $chats) {}

    /**
     * The chat of the address, once every guard of its window has passed, and the page
     * that a secret chat is read on instead. Nothing of a secret chat is read here.
     *
     * @return array{Conversation, ?string}
     */
    public function open(Panel $panel, Model $viewer, string $id): array
    {
        $conversation = Wirechat::conversationModelClass()::find($id);
        abort_if($conversation === null, 404);

        $this->chats->mustBeViewable($viewer, $conversation);
        $this->chats->mustBeListed($panel, $viewer, $conversation);

        if (($page = $this->chats->secretPage($panel, $conversation->getKey(), absolute: false)) !== null) {
            return [$conversation, $page];
        }

        $this->chats->mustBeUnlocked($viewer, $conversation);

        return [$conversation, null];
    }
}
