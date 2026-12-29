<?php

namespace App\Broadcasting;

use GuzzleHttp\Exception\GuzzleException;
use Illuminate\Broadcasting\BroadcastException;
use Pusher\PusherException;

/**
 * The web application and synchronous jobs can still send or delete a
 * message while Reverb is unavailable. Queue workers retry failed jobs.
 */
class TolerantPusherBroadcaster extends ReverbBroadcaster
{
    /** A publish that took this long to fail found a server that does not answer. */
    private const float SLOW_SECONDS = 1.0;

    /** How long nothing more is published after such a failure. */
    private const float QUIET_SECONDS = 10.0;

    private ?float $unansweredAt = null;

    #[\Override]
    public function broadcast(array $channels, $event, array $payload = [])
    {
        // It costs the wait once, not once for every chat and member.
        if ($this->unansweredAt !== null && microtime(true) - $this->unansweredAt < self::QUIET_SECONDS) {
            return;
        }

        $began = microtime(true);

        try {
            parent::broadcast($channels, $event, $payload);
        } catch (BroadcastException|GuzzleException|PusherException $e) {
            $ended = microtime(true);

            if ($ended - $began >= self::SLOW_SECONDS) {
                $this->unansweredAt = $ended;
            }

            report($e);
        }
    }
}
