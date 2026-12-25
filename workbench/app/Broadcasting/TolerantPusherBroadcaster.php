<?php

namespace Workbench\App\Broadcasting;

use Illuminate\Broadcasting\Broadcasters\PusherBroadcaster;
use Illuminate\Broadcasting\BroadcastException;

/**
 * Used by the local demo only. Its queue is "sync", so an unreachable Reverb
 * would otherwise fail the request that sends or deletes a message.
 */
class TolerantPusherBroadcaster extends PusherBroadcaster
{
    #[\Override]
    public function broadcast(array $channels, $event, array $payload = [])
    {
        try {
            parent::broadcast($channels, $event, $payload);
        } catch (BroadcastException $e) {
            report($e);
        }
    }
}
