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
        $identity = ReverbSession::grantIdentity($data);
        if (! ReverbAccess::acceptsChannel($channel) || $identity === null || empty($auth)) {
            $this->sendSubscriptionError($connection, '', 'Forbidden', 'Private channel required');

            return;
        }

        // A socket belongs to a single login even when several tabs or
        // widgets subscribe to the same conversation.
        $current = $connection->channels()[0] ?? null;
        if ($current !== null && $this->channels->for($connection->app())->find($current)?->find($connection)?->data('user_id') !== $identity) {
            $this->sendSubscriptionError($connection, $channel, 'Forbidden', 'Session mismatch');

            return;
        }

        parent::subscribe($connection, $channel, $auth, $data);
    }
}
