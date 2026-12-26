<?php

namespace Wirechat\Wirechat\Support;

use Illuminate\Database\Connection;
use Illuminate\Database\Eloquent\Builder;
use Pdo\Sqlite;
use WeakMap;

/**
 * A "contains" search in which %, _ and the like are ordinary characters.
 *
 * SQLite's LIKE ignores case for ASCII letters only, so there both sides are folded
 * by PHP first. Other databases compare as their collation says.
 */
final class Like
{
    /** The SQL name of the folding function on SQLite connections. */
    private const string FUNCTION = 'wirechat_fold';

    /** SQLite's default SQLITE_MAX_LIKE_PATTERN_LENGTH. */
    private const int SQLITE_PATTERN_BYTES = 50000;

    /** @var WeakMap<Sqlite, true>|null PDO connections that know the function. */
    private static ?WeakMap $prepared = null;

    /**
     * @param  Builder<covariant \Illuminate\Database\Eloquent\Model>  $query
     */
    public static function orWhereContains(Builder $query, string $column, string $needle): void
    {
        $expression = $query->getGrammar()->wrap($column);

        /** @var Connection $connection */
        $connection = $query->getQuery()->getConnection();

        if (self::foldsOn($connection)) {
            $expression = self::FUNCTION."({$expression})";
            $needle = (string) self::fold($needle);
        }

        // "!" instead of a backslash, which MySQL also reads as a string escape.
        $pattern = '%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $needle).'%';

        // SQLite refuses a longer pattern with an error. No name is that long, so nothing matches.
        if (strlen($pattern) > self::SQLITE_PATTERN_BYTES && $connection->getDriverName() === 'sqlite') {
            $query->orWhereRaw('1 = 0');

            return;
        }

        $query->orWhereRaw($expression." like ? escape '!'", [$pattern]);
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
        if ($connection->getDriverName() !== 'sqlite') {
            return false;
        }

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
