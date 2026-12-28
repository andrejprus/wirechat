<?php

namespace Wirechat\Wirechat\Enums;

/** How long a chat stays unanswered before it returns to the top of the list. */
enum WaitingReplyDelay: string
{
    case OFF = 'off';
    case HOUR = '1h';
    case FOUR_HOURS = '4h';
    case DAY = '24h';
    case THREE_DAYS = '3d';

    public function seconds(): ?int
    {
        return match ($this) {
            self::OFF => null,
            self::HOUR => 3600,
            self::FOUR_HOURS => 14400,
            self::DAY => 86400,
            self::THREE_DAYS => 259200,
        };
    }
}
