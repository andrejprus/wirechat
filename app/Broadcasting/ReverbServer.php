<?php

declare(strict_types=1);

namespace App\Broadcasting;

use Laravel\Reverb\Contracts\Connection;
use Laravel\Reverb\Protocols\Pusher\Exceptions\InvalidOrigin;
use Laravel\Reverb\Protocols\Pusher\Server;

final class ReverbServer extends Server
{
    #[\Override]
    protected function verifyOrigin(Connection $connection): void
    {
        // Reverb's allowed_origins contains host names. Check scheme and port
        // as well, before the connection enters the registry.
        if (! ReverbAccess::acceptsOrigin($connection->origin())) {
            throw new InvalidOrigin;
        }

        parent::verifyOrigin($connection);
    }
}
