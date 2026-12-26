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
        $perMinute = (int) config("wirechat.rate_limits.$action");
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
