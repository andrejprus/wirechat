<?php

namespace Wirechat\Wirechat\Actions\Messages;

use Closure;
use Throwable;
use Wirechat\Wirechat\Events\MessageCreated;
use Wirechat\Wirechat\Jobs\NotifyParticipants;
use Wirechat\Wirechat\Models\Conversation;
use Wirechat\Wirechat\Models\Message;
use Wirechat\Wirechat\Support\MessageDelivery;

/**
 * Tells the open chats about a stored message, then its recipients. The caller
 * runs this after commit and decides whether there is anything to announce.
 */
class AnnounceMessage
{
    /**
     * @param  bool  $toOthers  Whether the sender's own connection is left out.
     * @param  (Closure(): bool)|null  $pending  Tells a recipient who has not accepted yet; true skips the job.
     * @param  bool  $notify  Whether the participants are notified at all.
     */
    public function handle(Conversation $conversation, Message $message, ?string $panelId, bool $toOthers = true, ?Closure $pending = null, bool $notify = true): void
    {
        try {
            $event = new MessageCreated($message, $panelId);

            if ($toOthers) {
                $event->dontBroadcastToCurrentUser();
            }

            // A statement of its own: it is sent when it is destroyed, which must happen here.
            broadcast($event);

            if (! $notify || ($pending !== null && $pending())) {
                return;
            }

            NotifyParticipants::dispatch($conversation, $message, $panelId);
        } catch (Throwable $failure) {
            MessageDelivery::reportFailure(MessageCreated::class, $failure);
        }
    }
}
