<?php

namespace Wirechat\Wirechat\Ui;

use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Database\Eloquent\Model;
use JsonException;
use Wirechat\Wirechat\Support\PurposeSeal;

/**
 * A place to continue a read from, sealed while the browser holds it: it names the
 * account, what it is a place in and which kind of place.
 */
final class Cursor
{
    /** @param  array<string, mixed>  $place */
    public static function seal(string $kind, Model $viewer, string $scope, array $place): string
    {
        return PurposeSeal::for('cursor')->encryptString(json_encode(
            [$kind, $viewer->getMorphClass(), (string) $viewer->getKey(), $scope, $place],
            JSON_THROW_ON_ERROR,
        ));
    }

    /**
     * Refuses with 422 what was not sealed here for this account and kind, and with
     * 409 a place in something else, as in another search: the page reads afresh.
     *
     * @return array<string, mixed>
     */
    public static function open(string $value, string $kind, Model $viewer, string $scope): array
    {
        try {
            $read = json_decode(PurposeSeal::for('cursor')->decryptString($value), true, 8, JSON_THROW_ON_ERROR);
        } catch (DecryptException|JsonException) {
            abort(422);
        }

        abort_unless(is_array($read)
            && array_slice($read, 0, 3) === [$kind, $viewer->getMorphClass(), (string) $viewer->getKey()]
            && is_array($read[4] ?? null), 422);
        abort_unless($read[3] === $scope, 409);

        return $read[4];
    }
}
