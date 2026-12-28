<?php

namespace App\Moderation;

use App\Models\User;
use Illuminate\Auth\Events\Failed;
use Illuminate\Auth\Events\Login;
use Illuminate\Support\Str;

/** Keeps the history of sign-ins. A failure to write it never stops anyone signing in. */
class SignInRecorder
{
    public function succeeded(Login $event): void
    {
        if ($event->user instanceof User) {
            $this->store($event->user, $event->user->email, true);
            // The language of the page the person signed in on.
            RecipientLocale::remember($event->user, app()->getLocale());
        }
    }

    public function failed(Failed $event): void
    {
        $email = $event->credentials['email'] ?? null;

        if ($event->guard === 'web' && is_string($email)) {
            $this->store($event->user instanceof User ? $event->user : null, $email, false);
        }
    }

    private function store(?User $user, #[\SensitiveParameter] string $email, bool $succeeded): void
    {
        rescue(static fn () => SignIn::query()->create([
            'user_id' => $user?->getKey(),
            'email' => Str::limit($email, 250, ''),
            'succeeded' => $succeeded,
            'ip' => request()->ip(),
            'device' => Str::limit((string) request()->userAgent(), 250, ''),
        ]));
    }
}
