<?php

namespace Wirechat\Wirechat\Support;

use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Database\Eloquent\Model;

/** Values the browser sends back, encrypted as the page carried them. */
final class ClientValues
{
    /** Anything not encrypted by the application names nothing. */
    public static function decrypt(string $value): mixed
    {
        try {
            return decrypt($value);
        } catch (DecryptException) {
            abort(404);
        }
    }

    /** A record selector must name one key, even when the host can encrypt other kinds of values. */
    public static function recordKey(string $value, ?Model $model = null): int|string
    {
        $key = self::decrypt($value);
        if (is_int($key)) {
            return $key;
        }

        abort_unless(is_string($key) && $key !== '', 404);
        abort_unless($model?->getKeyType() === 'string' || (string) (int) $key === $key, 404);

        return $key;
    }
}
