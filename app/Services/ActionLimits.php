<?php

namespace Wirechat\Wirechat\Services;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\RateLimiter;

/**
 * The limits a minute that `wirechat.rate_limits` sets on single actions. Every
 * screen that offers an action counts it here, so that they share one budget.
 */
class ActionLimits
{
    /**
     * Counts one attempt against wirechat.rate_limits.{$action}, which is a number
     * per minute and per account. Zero or null turns the limit off.
     *
     * @return bool False past the limit, where the attempt is not counted.
     */
    public function attempt(string $action, Model|Authenticatable|null $user): bool
    {
        // For limits added after a host may have published its config.
        $default = match ($action) {
            'invite_links' => 30,
            'mentions' => 120,
            'status' => 20,
            'people_search' => 120,
            default => 0,
        };

        $perMinute = (int) config("wirechat.rate_limits.$action", $default);

        if ($perMinute < 1 || ! $user instanceof Model) {
            return true;
        }

        $key = "wirechat:$action:{$user->getMorphClass()}:{$user->getKey()}";

        if (RateLimiter::tooManyAttempts($key, $perMinute)) {
            return false;
        }

        RateLimiter::hit($key);

        return true;
    }
}
