<?php

namespace App\Livewire\Admin\Concerns;

use App\Models\User;
use App\Moderation\Journal;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;

/** A dangerous action is confirmed with the administrator's own password. */
trait ConfirmsPassword
{
    /** A refused confirmation is written to the journal under the name of the action. */
    private function confirmPassword(User $administrator, #[\SensitiveParameter] string $password, string $field, string $action): void
    {
        $key = 'admin-password:'.$administrator->getKey();

        if (RateLimiter::tooManyAttempts($key, 5) || ! Hash::check($password, $administrator->getAuthPassword())) {
            RateLimiter::hit($key);
            app(Journal::class)->record($administrator, $action, result: 'refused');

            throw ValidationException::withMessages([$field => __('account::restrictions.wrong_password')]);
        }

        RateLimiter::clear($key);
    }
}
