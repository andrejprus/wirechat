<?php

namespace App\Moderation;

use App\Models\User;

/** The time zone of the profile, else the application's. */
class ViewerZone
{
    public static function of(User $user): string
    {
        $zone = rescue(static fn (): mixed => $user->profile()->toBase()->value('timezone'), null, false);

        return is_string($zone) && in_array($zone, timezone_identifiers_list(), true) ? $zone : (string) config('app.timezone');
    }
}
