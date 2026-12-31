<?php

namespace Wirechat\Wirechat\Actions\Chats;

use Wirechat\Wirechat\Models\Conversation;
use Wirechat\Wirechat\Models\Message;
use Wirechat\Wirechat\Models\Participant;
use Wirechat\Wirechat\Queries\MessageHistory;

/**
 * The read mark of an open chat, moved on once its newest message was really seen.
 * The caller has checked that the viewer may view the chat and that no PIN closes it.
 */
class MarkChatRead
{
    /**
     * Whether the member's mark is older than a message written at this time.
     *
     * @param  ?Participant  $participant  the viewer's own, as the screen holds it
     */
    public function isBehind(?Participant $participant, string $writtenAt): bool
    {
        return ! $participant?->conversation_read_at?->gte($writtenAt);
    }

    /**
     * Whether messages came in after the one at this place. The mark covers the
     * whole chat, so a reader of an older message must not move it.
     */
    public function hasNewer(MessageHistory $history, ?string $writtenAt, int $id): bool
    {
        return $history->after($writtenAt, $id)->useWritePdo()->exists();
    }

    /**
     * Marks the chat read where the message that the reader saw last is its newest.
     *
     * @param  ?Participant  $participant  the viewer's own
     * @param  int  $id  the message; one that the viewer no longer sees is refused with 409
     * @return array{newer: bool, marked: bool}
     */
    public function seen(Conversation $conversation, ?Participant $participant, int $id): array
    {
        $message = $conversation->messages()->whereKey($id)->first();
        abort_unless($message instanceof Message, 409);
        [$writtenAt, $id] = MessageHistory::cursor($message);

        if ($this->hasNewer(new MessageHistory($conversation), $writtenAt, $id)) {
            return ['newer' => true, 'marked' => false];
        }

        // A message without a time, as some imports leave them, moves no mark.
        if ($writtenAt === null || ! $this->isBehind($participant, $writtenAt)) {
            return ['newer' => false, 'marked' => false];
        }

        $conversation->markAsRead();

        return ['newer' => false, 'marked' => true];
    }
}
