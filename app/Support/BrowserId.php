<?php

namespace Wirechat\Wirechat\Support;

/** A record id as the browser sends it. What the application answers to anything else stays with the caller. */
class BrowserId
{
    /** An integer, or a string of digits only; null for anything else. */
    public static function parse(mixed $value): ?int
    {
        return is_int($value) || (is_string($value) && ctype_digit($value)) ? (int) $value : null;
    }
}
