<?php

declare(strict_types=1);

namespace App\Auth;

use App\Admin\TwoFactor;
use App\Models\User;
use App\Moderation\SecurityNotice;

use function Illuminate\Support\defer;

/**
 * What follows when the owner has really set another password. Not for the
 * framework hashing the same one anew at a sign-in, which writes the column too.
 */
final class PasswordChange
{
    public static function done(User $user): void
    {
        app(SignInAlerts::class)->forgetBaseline($user);
        // A second step that somebody began to set up and did not finish.
        app(TwoFactor::class)->discardPending($user);
        // After the response: a slow mail server holds up nothing.
        defer(static fn () => SecurityNotice::send($user, $user->email, 'password_changed'))->always();
    }
}
