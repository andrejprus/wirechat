<?php

namespace Wirechat\Wirechat\Actions\Messages;

use Closure;
use Throwable;
use Wirechat\Wirechat\Events\MessageCreated;
use Wirechat\Wirechat\Jobs\NotifyParticipants;
use Wirechat\Wirechat\Models\Conversation;
use Wirechat\Wirechat\Models\Message;
use Wirechat\Wirechat\Support\LiveUpdates;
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

            if ($notify && ($pending === null || ! $pending())) {
                NotifyParticipants::dispatch($conversation, $message, $panelId);
            }

            // A line about somebody else is written by nobody's screen.
            if ($toOthers) {
                $this->toOwnDevices($message);
            }
        } catch (Throwable $failure) {
            MessageDelivery::reportFailure(MessageCreated::class, $failure);
        }
    }

    /**
     * Tells the sender's other tabs and devices that their chat list, and a chat
     * with themselves, hold something new. It goes to the sender's own channel
     * and raises no notification. An open chat with others hears of the message
     * on the conversation's channel.
     */
    public function toOwnDevices(Message $message): void
    {
        $sender = $message->participant;

        if ($sender !== null) {
            app(LiveUpdates::class)->participant(
                $message, (string) $sender->participantable_type, $sender->participantable_id, $message->conversation_id, 'own-message',
            );
        }
    }
}
