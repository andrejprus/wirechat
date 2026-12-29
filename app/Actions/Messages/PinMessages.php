<?php

namespace Wirechat\Wirechat\Actions\Messages;

use Closure;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Model;
use Wirechat\Wirechat\Enums\MessageType;
use Wirechat\Wirechat\Events\PinsUpdated;
use Wirechat\Wirechat\Facades\Wirechat;
use Wirechat\Wirechat\Models\Conversation;
use Wirechat\Wirechat\Models\Message;
use Wirechat\Wirechat\Models\Participant;
use Wirechat\Wirechat\Panel;
use Wirechat\Wirechat\Services\OpenChat;
use Wirechat\Wirechat\Services\Pins;
use Wirechat\Wirechat\Support\MessageDelivery;

/**
 * Pins and unpins messages of a chat, and tells the others. The caller has
 * checked that the viewer may view the chat and that no PIN closes it.
 */
class PinMessages
{
    /**
     * @param  string  $token  the message's key, encrypted as its row carries it
     * @param  bool  $forAll  for everyone, or for the viewer alone
     * @param  Closure(Participant): bool  $mayPost  the screen's answer to Posting::allows()
     * @param  Closure(): void  $limit  counts the write against the account's minute
     * @param  Closure(): void  $pinned  runs once the pin is stored, before anybody is told
     * @param  Closure(Message): void  $lineStored  shows "X pinned a message" to who pinned it
     * @return Written unchanged when the message was pinned like that already
     */
    public function pin(
        Panel $panel,
        Model|Authenticatable|null $viewer,
        Conversation $conversation,
        string $token,
        bool $forAll,
        Closure $mayPost,
        Closure $limit,
        Closure $pinned,
        Closure $lineStored,
    ): Written {
        [$message, $participant] = $this->target($panel, $viewer, $conversation, $token);

        abort_if(isset($message->meta['service']), 403);

        $pins = app(Pins::class);
        if ($forAll) {
            abort_unless($pins->mayPinForAll($viewer, $conversation, $participant), 403);
        } else {
            abort_if($conversation->isGroup(), 403);
        }

        $limit();

        if (! $pins->pin($conversation, $message, $forAll ? null : (int) $participant->getKey())) {
            return Written::unchanged();
        }

        $pinned();

        if ($forAll) {
            $this->announce($panel, $conversation);
            // The line is a message in their name: whoever may not write pins without one.
            if (! $conversation->isSelf() && $mayPost($participant)) {
                $this->writeLine($panel, $conversation, $participant, $message, $lineStored);
            }
        }

        return Written::done();
    }

    /**
     * @param  Closure(): void  $limit
     * @param  Closure(): void  $unpinned  runs once a pin is gone, before anybody is told
     * @return Written unchanged when there was no pin the viewer may remove
     */
    public function unpin(Panel $panel, Model|Authenticatable|null $viewer, Conversation $conversation, string $token, Closure $limit, Closure $unpinned): Written
    {
        [$message, $participant] = $this->target($panel, $viewer, $conversation, $token);

        return $this->remove($panel, $viewer, $conversation, $participant, [(int) $message->getKey()], $limit, $unpinned);
    }

    /**
     * @param  Closure(): void  $limit
     * @param  Closure(): void  $unpinned
     */
    public function unpinAll(Panel $panel, Model|Authenticatable|null $viewer, Conversation $conversation, Closure $limit, Closure $unpinned): Written
    {
        abort_unless($panel->hasMessagePinning(), 403);
        $participant = $conversation->participant($viewer);
        abort_unless($participant !== null, 403);

        return $this->remove($panel, $viewer, $conversation, $participant, null, $limit, $unpinned);
    }

    /** @return array{0: Message, 1: Participant} the message to act on and the viewer's side of the chat */
    private function target(Panel $panel, Model|Authenticatable|null $viewer, Conversation $conversation, string $token): array
    {
        abort_unless($panel->hasMessagePinning(), 403);
        $message = app(OpenChat::class)->message($panel, $viewer, $conversation, $token);
        $participant = $conversation->participant($viewer);
        abort_unless($participant !== null, 403);

        return [$message, $participant];
    }

    /**
     * @param  list<int>|null  $messages  null unpins every message
     * @param  Closure(): void  $limit
     * @param  Closure(): void  $unpinned
     */
    private function remove(
        Panel $panel,
        Model|Authenticatable|null $viewer,
        Conversation $conversation,
        Participant $participant,
        ?array $messages,
        Closure $limit,
        Closure $unpinned,
    ): Written {
        $pins = app(Pins::class);
        $forAll = $pins->mayPinForAll($viewer, $conversation, $participant);
        $limit();

        if ($pins->unpin($conversation, $participant, $messages, $forAll) === 0) {
            return Written::unchanged();
        }

        $unpinned();
        $this->announce($panel, $conversation);

        return Written::done();
    }

    private function announce(Panel $panel, Conversation $conversation): void
    {
        if (! $panel->hasBroadcasting() || $conversation->isSelf()) {
            return;
        }

        MessageDelivery::toOthers($conversation, new PinsUpdated($conversation->getKey(), $panel->getId()));
    }

    /**
     * "X pinned a message", in the history.
     *
     * @param  Closure(Message): void  $stored
     */
    private function writeLine(Panel $panel, Conversation $conversation, Participant $participant, Message $message, Closure $stored): void
    {
        $line = Wirechat::messageModelClass()::create([
            'conversation_id' => $conversation->getKey(),
            'participant_id' => $participant->getKey(),
            'type' => MessageType::TEXT,
            'meta' => ['service' => ['pinned' => (int) $message->getKey()]],
        ]);

        $conversation->touch();
        $stored($line);

        if ($panel->hasBroadcasting()) {
            // The job updates the chat lists of people who have the chat closed.
            MessageDelivery::afterCommit($line, fn () => app(AnnounceMessage::class)->handle($conversation, $line, $panel->getId()));
        }
    }
}
