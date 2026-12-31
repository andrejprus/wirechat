<?php

namespace Wirechat\Wirechat\Support;

use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Crypt;

/** Values the browser sends back, encrypted as the page carried them. */
final class ClientValues
{
    /** Anything not encrypted by the application names nothing. */
    public static function decrypt(string $value): mixed
    {
        return self::read($value) ?? abort(404);
    }

    /**
     * The number or text that an encrypted value holds, and null for anything else.
     * A page carries only those, so nothing else is ever read: no list and no object
     * is built from what the browser sends.
     */
    public static function read(mixed $value): int|string|null
    {
        if (! is_string($value)) {
            return null;
        }

        try {
            $plain = Crypt::decrypt($value, unserialize: false);
        } catch (DecryptException) {
            return null;
        }

        // The type is checked before PHP reads the value.
        if (! is_string($plain) || preg_match('/\A(?:i:-?\d+;\z|s:\d+:")/', $plain) !== 1) {
            return null;
        }

        $read = @unserialize($plain, ['allowed_classes' => false]);

        return is_int($read) || is_string($read) ? $read : null;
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
