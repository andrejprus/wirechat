<?php

namespace Wirechat\Wirechat\Enums;

use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

/** How long a status is shown. */
enum StatusDuration: string
{
    case HALF_HOUR = '30m';
    case HOUR = '1h';
    case FOUR_HOURS = '4h';
    case TODAY = 'today';
    case WEEK = 'week';
    case CUSTOM = 'custom';
    case NEVER = 'never';

    /** The end, counted in the zone of $now; null for "never". "custom" takes a time of its own. */
    public function end(CarbonImmutable $now, ?CarbonImmutable $custom = null): ?CarbonImmutable
    {
        return match ($this) {
            self::HALF_HOUR => $now->addMinutes(30),
            self::HOUR => $now->addHour(),
            self::FOUR_HOURS => $now->addHours(4),
            self::TODAY => $now->endOfDay(),
            self::WEEK => $now->endOfWeek(CarbonInterface::SUNDAY),
            self::CUSTOM => $custom,
            self::NEVER => null,
        };
    }

    /** @return array{string, string} the picture of a dropdown and its colour */
    public function glyph(): array
    {
        return match ($this) {
            self::HALF_HOUR => ['clock', 'text-sky-600 dark:text-sky-400'],
            self::HOUR => ['clock', 'text-emerald-600 dark:text-emerald-400'],
            self::FOUR_HOURS => ['clock', 'text-amber-600 dark:text-amber-400'],
            self::TODAY => ['calendar', 'text-orange-600 dark:text-orange-400'],
            self::WEEK => ['calendar', 'text-violet-600 dark:text-violet-400'],
            self::CUSTOM => ['edit', 'text-pink-600 dark:text-pink-400'],
            self::NEVER => ['pin', 'text-red-600 dark:text-red-400'],
        };
    }
}
