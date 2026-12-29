<?php

namespace Wirechat\Wirechat\Livewire\Concerns;

use Illuminate\Support\Facades\RateLimiter;
use Wirechat\Wirechat\Support\Enums\ToastType;

trait RateLimitsActions
{
    /**
     * Count one attempt against wirechat.rate_limits.{$action}, which is a
     * number per minute and per user. Zero or null turns the limit off.
     */
    protected function withinRateLimit(string $action): bool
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
        $user = auth()->user();

        if ($perMinute < 1 || $user === null) {
            return true;
        }

        $key = "wirechat:$action:{$user->getMorphClass()}:{$user->getKey()}";

        if (RateLimiter::tooManyAttempts($key, $perMinute)) {
            $this->dispatch('wirechat-toast', type: ToastType::Warning->value, message: __('wirechat::chat.messages.rate_limit'));

            return false;
        }

        RateLimiter::hit($key);

        return true;
    }
}
