<?php

namespace Wirechat\Wirechat\Enums;

use Illuminate\Support\Carbon;

/**
 * Expiry choices offered when creating a group invite link.
 */
enum InviteExpiryPreset: string
{
    case ONE_HOUR = '1_hour';
    case ONE_DAY = '1_day';
    case ONE_WEEK = '1_week';
    case NEVER = 'never';

    public function expiresAt(): ?Carbon
    {
        return match ($this) {
            self::ONE_HOUR => now()->addHour(),
            self::ONE_DAY => now()->addDay(),
            self::ONE_WEEK => now()->addWeek(),
            self::NEVER => null,
        };
    }
}
