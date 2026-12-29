<?php

namespace Wirechat\Wirechat\Actions\Messages;

use Closure;
use Illuminate\Database\Eloquent\Model;
use Throwable;
use Wirechat\Wirechat\Events\MessageCreated;
use Wirechat\Wirechat\Events\NotifyParticipant;
use Wirechat\Wirechat\Jobs\NotifyParticipants;
use Wirechat\Wirechat\Models\Conversation;
use Wirechat\Wirechat\Models\Message;
use Wirechat\Wirechat\Models\Participant;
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
     * Announces a message that its sender has just stored: to the open chats, then
     * to a recipient who has not accepted the chat yet, else to the participants,
     * and to the sender's other devices. A chat with oneself hears only the last.
     *
     * @param  ?Model  $sender  the sender's participant, as the caller has read it
     */
    public function ownMessage(Conversation $conversation, Message $message, ?string $panelId, ?Model $sender): void
    {
        if ($conversation->isSelf()) {
            // Nobody else to tell: only the person's other tabs and devices.
            $this->toOwnDevices($message);

            return;
        }

        $this->handle($conversation, $message, $panelId, pending: function () use ($conversation, $message, $panelId, $sender): bool {
            if ($this->toPendingRecipient($conversation, $message, $panelId)) {
                return true;
            }

            // Share the freshly authorized sender across a multi-file send.
            // Keep any relationship provided by a host model or observer.
            if ($message::class === Message::class && ! $message->relationLoaded('participant')
                && $sender instanceof Participant && $sender::class === Participant::class
                && $sender->getKey() === $message->participant_id
                && $sender->conversation_id === $message->conversation_id) {
                $message->setRelation('participant', $sender);
            }

            return false;
        });
    }

    /** A further part of a long text reaches the open chats; the first one has already notified. */
    public function furtherPart(Conversation $conversation, Message $message, ?string $panelId): void
    {
        if ($conversation->isSelf()) {
            return;
        }

        $this->handle($conversation, $message, $panelId, notify: false);
    }

    /**
     * Tells the recipient of a waiting message request about a change in the chat: they
     * have no participant row for the notification job to find.
     *
     * @return bool whether the chat is waiting for them, so that there is nobody else to notify
     */
    public function toPendingRecipient(Conversation $conversation, Message $message, ?string $panelId): bool
    {
        if (! $conversation->isPrivate()) {
            return false;
        }

        // Preserve host overrides and a previously loaded request collection.
        $knownActive = $conversation::class !== Conversation::class || $conversation->relationLoaded('messageRequests')
            ? $conversation->hasActiveMessageRequest()
            : null;
        if ($knownActive === false) {
            return false;
        }

        $request = $conversation->pendingMessageRequests()->with('recipient')->first();
        if ($recipient = $request?->recipient) {
            broadcast(new NotifyParticipant($recipient, $message, $panelId));
        }

        return $knownActive ?? ($request !== null);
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
