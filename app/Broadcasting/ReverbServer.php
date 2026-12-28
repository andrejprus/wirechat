<?php

declare(strict_types=1);

namespace App\Broadcasting;

use Laravel\Reverb\Contracts\ApplicationProvider;
use Laravel\Reverb\Contracts\Connection;
use Laravel\Reverb\Protocols\Pusher\Exceptions\InvalidOrigin;
use Laravel\Reverb\Protocols\Pusher\Exceptions\RateLimitExceeded;
use Laravel\Reverb\Protocols\Pusher\Server;
use Ratchet\RFC6455\Messaging\Frame;
use Ratchet\RFC6455\Messaging\FrameInterface;
use React\EventLoop\Loop;
use React\EventLoop\TimerInterface;
use Throwable;

final class ReverbServer extends Server
{
    /** @var array<int, TimerInterface> */
    private array $pending = [];

    private ?TimerInterface $revalidation = null;

    #[\Override]
    public function open(Connection $connection): void
    {
        $this->revalidation ??= Loop::addPeriodicTimer(config('reverb.revalidate_seconds'), $this->revalidate(...));

        parent::open($connection);

        if (($this->connections->for($connection->app())[$connection->id()] ?? null) !== $connection) {
            return;
        }

        // Echo needs a socket ID before it can request a private grant. Pings
        // alone must not reserve a connection slot indefinitely.
        $id = spl_object_id($connection);
        $this->pending[$id] = Loop::addTimer(config('reverb.subscribe_timeout'), function () use ($id, $connection): void {
            unset($this->pending[$id]);
            if ($connection->channels() === []) {
                $connection->terminate();
            }
        });
    }

    /**
     * A subscription outlives the request that granted it. Close the sockets
     * whose session has since expired, been destroyed or been revoked.
     */
    private function revalidate(): void
    {
        $alive = [];

        foreach (app(ApplicationProvider::class)->all() as $application) {
            foreach ($this->channels->for($application)->connections() as $connection) {
                $identity = (string) $connection->data('user_id');

                try {
                    $alive[$identity] ??= ReverbSession::alive($identity);

                    if (! $alive[$identity] || ReverbSession::revokedSince($identity, (int) $connection->data('issued_at'))) {
                        $connection->connection()->disconnect();
                    }
                } catch (Throwable $e) {
                    // The store is away: look again at the next turn.
                    report($e);

                    return;
                }
            }
        }
    }

    #[\Override]
    public function close(Connection $connection): void
    {
        $id = spl_object_id($connection);
        if (isset($this->pending[$id])) {
            Loop::cancelTimer($this->pending[$id]);
            unset($this->pending[$id]);
        }

        parent::close($connection);
    }

    #[\Override]
    public function control(Connection $from, FrameInterface $message): void
    {
        // Reverb normally applies the incoming rate limit to messages only.
        if (in_array($message->getOpcode(), [Frame::OP_PING, Frame::OP_PONG], true)) {
            try {
                $this->ensureWithinRateLimit($from);
            } catch (RateLimitExceeded) {
                // terminate_on_limit has closed this socket.
                return;
            }
        }

        parent::control($from, $message);
    }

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
