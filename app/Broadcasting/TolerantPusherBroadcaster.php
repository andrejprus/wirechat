<?php

namespace App\Broadcasting;

use Illuminate\Broadcasting\BroadcastException;

/**
 * The web application and synchronous jobs can still send or delete a
 * message while Reverb is unavailable. Queue workers retry failed jobs.
 */
class TolerantPusherBroadcaster extends ReverbBroadcaster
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
