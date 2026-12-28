<?php

namespace Wirechat\Wirechat\Enums;

use Carbon\CarbonInterface;

/** How long a chat stays without a message before it moves to the archive. */
enum AutoArchivePeriod: string
{
    case OFF = 'off';
    case WEEK = '7d';
    case MONTH = '30d';
    case THREE_MONTHS = '3m';
    case SIX_MONTHS = '6m';

    /** A chat with nothing newer than this is inactive. */
    public function inactiveBefore(CarbonInterface $now): ?CarbonInterface
    {
        return match ($this) {
            self::OFF => null,
            self::WEEK => $now->copy()->subDays(7),
            self::MONTH => $now->copy()->subDays(30),
            self::THREE_MONTHS => $now->copy()->subMonthsNoOverflow(3),
            self::SIX_MONTHS => $now->copy()->subMonthsNoOverflow(6),
        };
    }
}
