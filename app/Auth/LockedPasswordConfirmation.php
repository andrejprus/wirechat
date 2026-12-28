<?php

declare(strict_types=1);

namespace App\Auth;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Hash;
use Wirechat\Wirechat\Contracts\ConfirmsAccountPassword;
use Wirechat\Wirechat\Services\PasswordConfirmation;

/** A password asked for inside a chat counts against the same growing locks as any other. */
final readonly class LockedPasswordConfirmation implements ConfirmsAccountPassword
{
    public function __construct(private SignInLocks $locks, private PasswordConfirmation $unlocked) {}

    public function refusal(Model $user, #[\SensitiveParameter] string $password): ?string
    {
        // Without the table nothing would be counted, so the package's own limit applies.
        if (! $user instanceof User || ! $this->locks->available()) {
            return $this->unlocked->refusal($user, $password);
        }

        $attempt = $this->locks->confirmation($user, request());

        if ($attempt->wait > 0) {
            return $this->wait($attempt->wait);
        }

        if ($password === '' || ! Hash::check($password, $user->getAuthPassword())) {
            $seconds = $this->locks->failed($attempt);

            return $seconds > 0 ? $this->wait($seconds) : __('wirechat::chat_lock.wrong_password');
        }

        $this->locks->succeeded($attempt);

        return null;
    }

    private function wait(int $seconds): string
    {
        return __('wirechat::chat_lock.wait', ['seconds' => $seconds]);
    }
}
