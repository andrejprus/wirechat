<?php

namespace App\Services\Admin;

use App\Models\User;
use App\Moderation\Journal;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class UserBlocking
{
    public function __construct(private readonly Journal $journal) {}

    /** Administrators, the one acting included, cannot be blocked. */
    public function block(User $administrator, User $user): void
    {
        abort_if($user->is($administrator) || $user->isAdministrator(), 403);

        // A new token ends every "remember me" cookie. Open sessions end on their
        // next request (SignOutBlockedUsers).
        DB::transaction(function () use ($administrator, $user): void {
            $before = ['blocked_at' => $user->blocked_at?->toIso8601String()];
            $user->forceFill(['blocked_at' => $user->blocked_at ?? now(), 'remember_token' => Str::random(60)])->save();
            $this->journal->record($administrator, 'user_blocked', $user, $before, ['blocked_at' => $user->blocked_at?->toIso8601String()]);
        });
    }

    public function unblock(User $administrator, User $user): void
    {
        DB::transaction(function () use ($administrator, $user): void {
            $before = ['blocked_at' => $user->blocked_at?->toIso8601String()];
            $user->forceFill(['blocked_at' => null])->save();
            $this->journal->record($administrator, 'user_unblocked', $user, $before, ['blocked_at' => null]);
        });
    }
}
