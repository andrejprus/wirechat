<?php

namespace Wirechat\Wirechat\Enums;

/** How a user wants the time of day written. Automatic follows each place's own form. */
enum TimeFormat: string
{
    case AUTO = 'auto';
    case H24 = 'h24';
    case H12 = 'h12';
}
