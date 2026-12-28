<?php

namespace App\Services\Admin;

use App\Models\User;
use Illuminate\Support\Str;

class UserBlocking
{
    /** Administrators, the one acting included, cannot be blocked. */
    public function block(User $administrator, User $user): void
    {
        abort_if($user->is($administrator) || $user->isAdministrator(), 403);

        // A new token ends every "remember me" cookie. Open sessions end on their
        // next request (SignOutBlockedUsers).
        $user->forceFill(['blocked_at' => $user->blocked_at ?? now(), 'remember_token' => Str::random(60)])->save();
    }

    public function unblock(User $user): void
    {
        $user->forceFill(['blocked_at' => null])->save();
    }
}
