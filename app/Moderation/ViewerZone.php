<?php

namespace App\Moderation;

use App\Models\User;
use Closure;
use Illuminate\Support\Carbon;

/** The time zone of the profile, else the application's. */
class ViewerZone
{
    public static function of(User $user): string
    {
        $zone = rescue(static fn (): mixed => $user->profile()->toBase()->value('timezone'), null, false);

        return is_string($zone) && in_array($zone, timezone_identifiers_list(), true) ? $zone : (string) config('app.timezone');
    }

    /**
     * Writes a stored time (UTC) in the zone; no time stays null.
     *
     * @return Closure(mixed): ?string
     */
    public static function dates(string $zone, string $format = 'LLL'): Closure
    {
        return static fn (mixed $at): ?string => $at === null ? null : Carbon::parse($at, 'UTC')->setTimezone($zone)->isoFormat($format);
    }
}
