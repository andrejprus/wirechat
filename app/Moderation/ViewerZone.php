<?php

namespace App\Moderation;

use App\Models\User;
use Closure;
use Illuminate\Support\Carbon;
use Wirechat\Wirechat\Services\DateFormats;
use Wirechat\Wirechat\Services\Presence;
use Wirechat\Wirechat\Support\ViewerTime;

/** The time zone dates are written and read in for someone. */
class ViewerZone
{
    /** Where the browser says which zone it is in (resources/js/zone-cookie.ts). */
    public const string COOKIE = 'wirechat_zone';

    /** On a page of the signed-in viewer: the profile's zone, else the browser's, else the application's. */
    public static function of(User $user): string
    {
        return self::detected($user) ?? (string) config('app.timezone');
    }

    /** As of(), for a guest too, and null where nothing is known: the caller says what then. */
    public static function detected(?User $user): ?string
    {
        return ($user === null ? null : self::profile($user))
            ?? ViewerTime::known(request()->cookie(self::COOKIE))
            ?? ViewerTime::known(session(Presence::TIMEZONE_KEY));
    }

    /**
     * In mail: the profile's zone, else the application's. The browser at hand
     * may be somebody else's, as with a sign-in from a new device.
     */
    public static function forMail(User $user): string
    {
        return self::profile($user) ?? (string) config('app.timezone');
    }

    private static function profile(User $user): ?string
    {
        return ViewerTime::known(rescue(static fn (): mixed => $user->profile()->toBase()->value('timezone'), null, false));
    }

    /**
     * As dates(), in the date and time format the user chose.
     *
     * @return Closure(mixed): ?string
     */
    public static function chosenDates(User $user, string $zone, string $auto = 'LL'): Closure
    {
        $formats = app(DateFormats::class)->for($user);

        return static function (mixed $at) use ($formats, $zone, $auto): ?string {
            if ($at === null) {
                return null;
            }

            $local = Carbon::parse($at, 'UTC')->setTimezone($zone);

            return str_contains($auto, 'LT') ? $formats->dateTime($local, $auto) : $formats->date($local, $auto);
        };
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
