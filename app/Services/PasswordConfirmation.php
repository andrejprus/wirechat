<?php

namespace Wirechat\Wirechat\Services;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Wirechat\Wirechat\Contracts\ConfirmsAccountPassword;

/** A few wrong passwords, then a wait. */
class PasswordConfirmation implements ConfirmsAccountPassword
{
    private const int ATTEMPTS = 5;

    private const int DECAY = 900;

    public function refusal(Model $user, #[\SensitiveParameter] string $password): ?string
    {
        $key = 'wirechat:chat-lock-password:'.$user->getMorphClass().':'.$user->getKey();

        if (RateLimiter::tooManyAttempts($key, self::ATTEMPTS)) {
            return __('wirechat::chat_lock.wait', ['seconds' => RateLimiter::availableIn($key)]);
        }

        RateLimiter::hit($key, self::DECAY);
        $guard = Auth::guard();

        if ($password === '' || ! $guard->getProvider()->validateCredentials($guard->user(), ['password' => $password])) {
            return __('wirechat::chat_lock.wrong_password');
        }

        RateLimiter::clear($key);

        return null;
    }
}
