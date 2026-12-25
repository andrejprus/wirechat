<?php

namespace App\Http\Requests\Auth;

use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;

trait ThrottlesForms
{
    /**
     * Counts one attempt and refuses with a form error once the limit is reached.
     */
    protected function throttle(string $key, int $maxAttempts): void
    {
        if (RateLimiter::tooManyAttempts($key, $maxAttempts)) {
            throw ValidationException::withMessages([
                'throttle' => __('demo::auth.errors.throttle', ['seconds' => RateLimiter::availableIn($key)]),
            ]);
        }

        RateLimiter::hit($key);
    }
}
