<?php

namespace Wirechat\Wirechat\Enums;

/** How a user wants dates written. Automatic follows the interface language. */
enum DateFormat: string
{
    case AUTO = 'auto';
    case DAY_MONTH_YEAR_DOTS = 'dmy_dots';
    case DAY_MONTH_YEAR_SLASHES = 'dmy_slashes';
    case MONTH_DAY_YEAR = 'mdy_slashes';
    case YEAR_MONTH_DAY = 'ymd';
    case LONG = 'long';

    /** The isoFormat pattern of the numeric choices. */
    public function pattern(): ?string
    {
        return match ($this) {
            self::DAY_MONTH_YEAR_DOTS => 'DD.MM.YYYY',
            self::DAY_MONTH_YEAR_SLASHES => 'DD/MM/YYYY',
            self::MONTH_DAY_YEAR => 'MM/DD/YYYY',
            self::YEAR_MONTH_DAY => 'YYYY-MM-DD',
            default => null,
        };
    }
}
