<?php

namespace App\Services\Admin;

use App\Models\User;
use App\Moderation\AdminNotice;
use App\Moderation\RecipientLocale;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;

/** Mail to the administrators. Every kind of it is off until switched on in the settings. */
class Alerts
{
    /** @return Collection<int, User> the staff holding the right */
    public function staff(string $ability): Collection
    {
        return User::query()->where('is_staff', true)
            ->orWhereIn(DB::raw('lower(email)'), array_map(mb_strtolower(...), (array) config('admin.emails')))
            ->orderBy('name')->get()->filter(static fn (User $user): bool => $user->canAdminister($ability))->values();
    }

    /** @param list<array{string, array<string, string|int>}> $lines */
    public function sendTo(string $address, string $subject, array $lines): void
    {
        rescue(static fn () => Notification::route('mail', $address)->notify(new AdminNotice($subject, $lines)));
    }

    /** @param list<array{string, array<string, string|int>}> $lines */
    public function send(string $ability, string $subject, array $lines): void
    {
        // After the action is stored; a mail server that is down must not undo it.
        DB::afterCommit(function () use ($ability, $subject, $lines): void {
            foreach ($this->staff($ability) as $user) {
                rescue(static fn () => $user->notify((new AdminNotice($subject, $lines))->locale(RecipientLocale::of($user))));
            }
        });
    }
}
