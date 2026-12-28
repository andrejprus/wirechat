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
        if (! ReverbAccess::acceptsChannel($channel) || $identity === null || empty($auth)
            || ! ReverbSession::proven($data, $connection->id(), $channel)) {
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

        $grant = json_decode((string) $data, true, 3);

        if (ReverbSession::revokedSince($identity, (int) ($grant['issued_at'] ?? 0))) {
            $this->sendSubscriptionError($connection, $channel, 'Forbidden', 'Grant revoked');

            return;
        }

        if ($current === null && $this->atLimit($connection, (string) ($grant['account'] ?? ''))) {
            $this->sendSubscriptionError($connection, $channel, 'Forbidden', 'Too many connections');

            return;
        }

        parent::subscribe($connection, $channel, $auth, $data);
    }

    /**
     * Counts subscribed sockets only, so their signatures have been verified:
     * a made-up grant cannot use up the places of an account.
     */
    private function atLimit(Connection $connection, string $account): bool
    {
        $open = 0;

        foreach ($this->channels->for($connection->app())->connections() as $other) {
            if ($other->data('account') === $account) {
                $open++;
            }
        }

        return $open >= config('reverb.max_connections_per_account');
    }
}
