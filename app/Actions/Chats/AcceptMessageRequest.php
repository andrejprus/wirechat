<?php

namespace Wirechat\Wirechat\Actions\Chats;

use Closure;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Model;
use Wirechat\Wirechat\Enums\MessageRequestStatus;
use Wirechat\Wirechat\Models\Conversation;
use Wirechat\Wirechat\Support\MessageDelivery;

/**
 * Accepts the request waiting for a recipient, moves the chat up and tells about
 * it once that is committed. The caller authorizes and reads the sender first.
 */
class AcceptMessageRequest
{
    /**
     * @param  Model|null  $sender  Who asked, read before the request is removed.
     * @param  string|null  $panelId  The panel named in the event.
     * @param  (Closure(): void)|null  $announce  A caller's own telling, in place of the event to every other session.
     * @param  bool  $rescueTouch  Whether a failure to move the chat up is only reported.
     */
    public function handle(Conversation $conversation, Model|Authenticatable $recipient, ?Model $sender, ?string $panelId = null, ?Closure $announce = null, bool $rescueTouch = false): void
    {
        $conversation->acceptMessageRequestFor($recipient, $recipient);

        if ($rescueTouch) {
            // Accepted by now: a lock on the list order alone must not read as "nothing happened".
            rescue(fn () => $conversation->touch());
        } else {
            $conversation->touch();
        }

        if ($announce !== null) {
            MessageDelivery::requestAfterCommit($conversation, $announce);

            return;
        }

        MessageDelivery::requestDecided($conversation, $sender, $conversation->getKey(), MessageRequestStatus::ACCEPTED, $panelId, $recipient);
    }
}
