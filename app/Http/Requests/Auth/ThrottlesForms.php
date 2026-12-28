<?php

namespace App\Http\Requests\Auth;

use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;

trait ThrottlesForms
{
    /**
     * Counts one attempt and refuses with a form error once the limit is reached.
     * Refused attempts are not counted, so the limit always runs out.
     */
    protected function throttle(string $key, int $maxAttempts, int $decaySeconds = 60): void
    {
        if (RateLimiter::tooManyAttempts($key, $maxAttempts)) {
            throw ValidationException::withMessages([
                'throttle' => __('app::auth.errors.throttle', ['seconds' => RateLimiter::availableIn($key)]),
            ]);
        }

        RateLimiter::hit($key, $decaySeconds);
    }
}
