<?php

namespace Wirechat\Wirechat\Support;

use Illuminate\Database\Connection;
use Illuminate\Database\Eloquent\Builder;
use Pdo\Sqlite;
use Throwable;
use WeakMap;
use Wirechat\Wirechat\Services\WirechatEncryption;

/**
 * A "contains" search in which %, _ and the like are ordinary characters.
 *
 * SQLite's LIKE ignores case for ASCII only. PHP folds both operands first.
 */
final class Like
{
    /** The SQL name of the folding function on SQLite connections. */
    private const string FUNCTION = 'wirechat_fold';

    /** The SQL name of the function that reads an encrypted body. */
    private const string BODY = 'wirechat_body';

    /** SQLite's default SQLITE_MAX_LIKE_PATTERN_LENGTH. */
    private const int SQLITE_PATTERN_BYTES = 50000;

    /** @var WeakMap<Sqlite, true>|null PDO connections that know the function. */
    private static ?WeakMap $prepared = null;

    /** @var WeakMap<Sqlite, true>|null PDO connections that can read bodies. */
    private static ?WeakMap $readers = null;

    /**
     * @param  Builder<covariant \Illuminate\Database\Eloquent\Model>  $query
     * @param  array{0: WirechatEncryption, 1: string, 2: string}|null  $body  For a message body: the reader, the envelope prefix and the `meta` column.
     */
    public static function orWhereContains(Builder $query, string $column, string $needle, ?array $body = null): void
    {
        $expression = $query->getGrammar()->wrap($column);

        /** @var Connection $connection */
        $connection = $query->getQuery()->getConnection();

        if ($body !== null && self::readsBodies($connection, $body[0])) {
            // Stored envelopes are searched by what they say; other rows never call PHP.
            $expression = 'case when '.$expression." like '".$body[1]."%' then ".self::BODY."({$expression}, "
                .$query->getGrammar()->wrap($body[2]).") else {$expression} end";
        }

        if (self::foldsOn($connection)) {
            $expression = self::FUNCTION."({$expression})";
            $needle = (string) self::fold($needle);
        }

        $pattern = '%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $needle).'%';

        // SQLite refuses a longer pattern with an error. No name is that long, so nothing matches.
        if (strlen($pattern) > self::SQLITE_PATTERN_BYTES) {
            $query->orWhereRaw('1 = 0');

            return;
        }

        $query->orWhereRaw($expression." like ? escape '!'", [$pattern]);
    }

    /** Register the body reader on the SQLite connections a query can run on. */
    private static function readsBodies(Connection $connection, WirechatEncryption $encryption): bool
    {
        self::$readers ??= new WeakMap;

        foreach ([$connection->getPdo(), $connection->getReadPdo()] as $pdo) {
            if (! $pdo instanceof Sqlite) {
                return false;
            }

            if (! isset(self::$readers[$pdo])) {
                $pdo->createFunction(self::BODY, static function (?string $body, ?string $meta) use ($encryption): ?string {
                    try {
                        $decoded = json_decode((string) $meta, true);

                        return $encryption->decryptStringFromStorage($body, is_array($decoded) ? $decoded : null);
                    } catch (Throwable) {
                        return null;
                    }
                }, 2);
                self::$readers[$pdo] = true;
            }
        }

        return true;
    }

    /**
     * What two texts that differ in upper and lower case only have in common.
     */
    public static function fold(mixed $value): ?string
    {
        if ($value === null) {
            return null;
        }

        // Folding "İ" gives "i" and a combining dot, which "istanbul" would not find.
        return mb_convert_case(str_replace('İ', 'i', (string) $value), MB_CASE_FOLD, 'UTF-8');
    }

    /**
     * Teach the SQLite connections a query can run on the folding function.
     * A PDO made without PDO::connect() cannot learn it and keeps the plain LIKE.
     */
    private static function foldsOn(Connection $connection): bool
    {
        self::$prepared ??= new WeakMap;

        foreach ([$connection->getPdo(), $connection->getReadPdo()] as $pdo) {
            if (! $pdo instanceof Sqlite) {
                return false;
            }

            if (! isset(self::$prepared[$pdo])) {
                $pdo->createFunction(self::FUNCTION, self::fold(...), 1, Sqlite::DETERMINISTIC);
                self::$prepared[$pdo] = true;
            }
        }

        return true;
    }
}
