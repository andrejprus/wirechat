<?php

namespace Wirechat\Wirechat\Events;

use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Illuminate\Foundation\Events\Dispatchable;
use Wirechat\Wirechat\Models\Participant;

/**
 * Members may no longer read a conversation. Not a broadcast: an open
 * WebSocket subscription outlives that right, so a host listens here to close
 * the sockets of these accounts, which then have to be authorized again.
 */
class ConversationAccessRevoked implements ShouldDispatchAfterCommit
{
    use Dispatchable;

    /** @param  list<array{type: string, id: int|string}>  $participants */
    public function __construct(
        public int|string $conversationId,
        public array $participants,
    ) {}

    public static function for(Participant $participant): void
    {
        self::dispatch($participant->conversation_id, [
            ['type' => $participant->participantable_type, 'id' => $participant->participantable_id],
        ]);
    }
}
