<?php

namespace Wirechat\Wirechat\Support;

use Carbon\CarbonInterface;
use DateTimeZone;
use Wirechat\Wirechat\Services\DateFormats;
use Wirechat\Wirechat\Services\Presence;

/**
 * What the server can already print for the reader: their time zone is known
 * from the first heartbeat on. The browser still sets the exact local form.
 */
class ViewerTime
{
    public static function zone(): string
    {
        $zone = session(Presence::TIMEZONE_KEY);

        return is_string($zone) ? $zone : (string) config('app.timezone', 'UTC');
    }

    /** The value itself when it names a time zone, else null. Browsers still send old names such as Europe/Kiev. */
    public static function known(mixed $zone): ?string
    {
        return is_string($zone) && in_array($zone, timezone_identifiers_list(DateTimeZone::ALL_WITH_BC), true) ? $zone : null;
    }

    public static function clock(?CarbonInterface $at): string
    {
        return $at === null ? '' : app(DateFormats::class)->current()->time($at->toImmutable()->setTimezone(self::zone()), 'HH:mm');
    }
}
