<?php

namespace Wirechat\Wirechat\Actions\Chats;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Model;
use Wirechat\Wirechat\Enums\MessageRequestStatus;
use Wirechat\Wirechat\Models\Conversation;
use Wirechat\Wirechat\Support\MessageDelivery;

/**
 * Dismisses the request waiting for a recipient, which removes a chat they were
 * never part of, and tells about it once that is committed. The caller
 * authorizes and reads the sender first.
 */
class DismissMessageRequest
{
    /**
     * @param  Model|null  $sender  Who asked, read before the request is removed.
     * @param  string|null  $panelId  The panel named in the event.
     * @return bool False when no request was waiting any more.
     */
    public function handle(Conversation $conversation, Model|Authenticatable $recipient, ?Model $sender, ?string $panelId = null): bool
    {
        $conversationId = $conversation->getKey();

        if ($conversation->dismissMessageRequestFor($recipient, $recipient) === null) {
            return false;
        }

        MessageDelivery::requestDecided($conversation, $sender, $conversationId, MessageRequestStatus::DISMISSED, $panelId, $recipient);

        return true;
    }
}
