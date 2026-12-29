<?php

namespace Wirechat\Wirechat\Rules;

/** The rule for unpadded base64url text, as a browser sends keys, nonces and signatures. */
final class Base64Url
{
    /** @param  int|null  $length  The exact number of characters, or null for one or more. */
    public static function rule(?int $length = null): string
    {
        return 'regex:/\A[A-Za-z0-9_-]'.($length === null ? '+' : '{'.$length.'}').'\z/';
    }
}
