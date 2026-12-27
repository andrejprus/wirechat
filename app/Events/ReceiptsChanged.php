<?php

namespace Wirechat\Wirechat\Events;

use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Contracts\Broadcasting\ShouldRescue;
use Illuminate\Foundation\Events\Dispatchable;

/**
 * Messages of the recipient were delivered or read: ask again. It carries no
 * who and no when; the answer goes through the authorized heartbeat.
 */
class ReceiptsChanged implements ShouldBroadcastNow, ShouldRescue
{
    use Dispatchable, InteractsWithSockets;

    /** @param  list<string>  $channels */
    public function __construct(private readonly array $channels) {}

    public function broadcastOn(): array
    {
        return array_map(fn (string $channel) => new PrivateChannel($channel), $this->channels);
    }

    public function broadcastWith(): array
    {
        return [];
    }
}
