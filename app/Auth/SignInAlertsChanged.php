<?php

declare(strict_types=1);

namespace App\Auth;

use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Contracts\Broadcasting\ShouldRescue;
use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Illuminate\Foundation\Events\Dispatchable;

/** Asks the open pages of one account to read its sign-in alerts again. It carries nothing about them. */
final class SignInAlertsChanged implements ShouldBroadcastNow, ShouldDispatchAfterCommit, ShouldRescue
{
    use Dispatchable;

    public function __construct(private readonly string $channel) {}

    public function broadcastOn(): PrivateChannel
    {
        return new PrivateChannel($this->channel);
    }

    /** @return array{changed: list<string>} */
    public function broadcastWith(): array
    {
        return ['changed' => ['sign-ins']];
    }
}
