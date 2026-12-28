<?php

namespace App\Http\Requests\Auth;

use App\View\Composers\LockNotice;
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
            $this->refuseLocked(RateLimiter::availableIn($key));
        }

        RateLimiter::hit($key, $decaySeconds);
    }

    /** Refuses with the time left, which the sign-in pages count down (see LockNotice). */
    protected function refuseLocked(int $seconds): never
    {
        session()->flash('locked_until', now()->getTimestamp() + $seconds);

        throw ValidationException::withMessages([
            'throttle' => __('app::auth.errors.locked', ['time' => LockNotice::clock($seconds)]),
        ]);
    }
}
