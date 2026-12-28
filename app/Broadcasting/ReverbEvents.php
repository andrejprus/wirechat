<?php

declare(strict_types=1);

namespace App\Broadcasting;

use Laravel\Reverb\Contracts\Connection;
use Laravel\Reverb\Protocols\Pusher\EventHandler;

final class ReverbEvents extends EventHandler
{
    #[\Override]
    public function subscribe(Connection $connection, string $channel, ?string $auth = null, ?string $data = null): void
    {
        // Refuse public, presence and cache channels before allocating them.
        // Reverb verifies every private subscription against this socket.
        if (! ReverbAccess::acceptsChannel($channel) || $data !== null) {
            $this->sendSubscriptionError($connection, '', 'Forbidden', 'Private channel required');

            return;
        }

        parent::subscribe($connection, $channel, $auth, $data);
    }
}
