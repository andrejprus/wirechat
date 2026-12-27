<?php

namespace Wirechat\Wirechat\Events;

use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Contracts\Broadcasting\ShouldRescue;
use Illuminate\Foundation\Events\Dispatchable;
use Wirechat\Wirechat\Enums\ChatAction;

/**
 * A member is typing, recording or uploading. Sent only to the private channels
 * of the other members, and never queued: a late one is wrong.
 */
class TypingChanged implements ShouldBroadcastNow, ShouldRescue
{
    use Dispatchable, InteractsWithSockets;

    /**
     * @param  list<string>  $channels  "{panel}.participant.{encoded type}.{id}" of each recipient
     */
    public function __construct(
        private readonly array $channels,
        public int|string $conversationId,
        public string $actor,
        public string $name,
        public ChatAction $action,
        public int $at,
    ) {}

    public function broadcastOn(): array
    {
        return array_map(fn (string $channel) => new PrivateChannel($channel), $this->channels);
    }

    public function broadcastWith(): array
    {
        return [
            'conversation_id' => (string) $this->conversationId,
            'actor' => $this->actor,
            'name' => $this->name,
            'action' => $this->action->value,
            'at' => $this->at,
        ];
    }
}
