<?php

namespace Wirechat\Wirechat\Enums;

use Illuminate\Support\Carbon;

/** How long a chat may be muted for. */
enum MuteDuration: string
{
    case HOUR = 'hour';
    case EIGHT_HOURS = 'hours';
    case WEEK = 'week';
    case FOREVER = 'forever';

    public function until(): Carbon
    {
        return match ($this) {
            self::HOUR => now()->addHour(),
            self::EIGHT_HOURS => now()->addHours(8),
            self::WEEK => now()->addWeek(),
            self::FOREVER => Carbon::parse('9999-12-31 00:00:00'),
        };
    }
}
