<?php

namespace Wirechat\Wirechat\Events;

use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Contracts\Broadcasting\ShouldRescue;
use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Illuminate\Foundation\Events\Dispatchable;

/**
 * Asks a page to read the statuses it may see again. It carries nothing about
 * anybody, and is sent only to those who may see who changed.
 */
class PresenceChanged implements ShouldBroadcastNow, ShouldDispatchAfterCommit, ShouldRescue
{
    use Dispatchable, InteractsWithSockets;

    /**
     * @param  list<string>  $channels
     */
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
