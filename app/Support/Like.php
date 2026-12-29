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

    /** @var WeakMap<Sqlite, true>|null PDO connections that know the functions. */
    private static ?WeakMap $prepared = null;

    /**
     * @param  Builder<covariant \Illuminate\Database\Eloquent\Model>  $query
     * @param  string|null  $meta  For a message body, which may be stored encrypted: its `meta` column.
     */
    public static function orWhereContains(Builder $query, string $column, string $needle, ?string $meta = null): void
    {
        $expression = $query->getGrammar()->wrap($column);

        /** @var Connection $connection */
        $connection = $query->getQuery()->getConnection();

        if (self::prepare($connection)) {
            // Stored envelopes are searched by what they say; other rows are not decrypted.
            if ($meta !== null) {
                $expression = 'case when '.$expression." like '".WirechatEncryption::PREFIX."%' then ".self::BODY."({$expression}, "
                    .$query->getGrammar()->wrap($meta).") else {$expression} end";
            }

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

    /**
     * Puts the rows whose text is the needle first and those that start with it next,
     * so that a list cut off after some rows keeps the best matches.
     *
     * @param  Builder<covariant \Illuminate\Database\Eloquent\Model>  $query
     * @param  array<string>  $columns
     */
    public static function orderByCloseness(Builder $query, array $columns, string $needle): void
    {
        /** @var Connection $connection */
        $connection = $query->getQuery()->getConnection();
        $folds = self::prepare($connection);
        $needle = trim($needle);
        $needle = $folds ? (string) self::fold($needle) : $needle;
        $start = str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $needle).'%';

        if ($columns === [] || $needle === '' || strlen($start) > self::SQLITE_PATTERN_BYTES) {
            return;
        }

        $exact = $starts = [];

        foreach ($columns as $column) {
            $expression = $query->getGrammar()->wrap($column);
            $expression = $folds ? self::FUNCTION."({$expression})" : $expression;
            $exact[] = $expression.' = ?';
            $starts[] = $expression." like ? escape '!'";
        }

        $query->orderByRaw('case when '.implode(' or ', $exact).' then 0 when '.implode(' or ', $starts).' then 1 else 2 end', [
            ...array_fill(0, count($exact), $needle),
            ...array_fill(0, count($starts), $start),
        ]);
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
     * Teach the SQLite connections a query can run on the two functions.
     * A PDO made without PDO::connect() cannot learn them and keeps the plain LIKE.
     */
    private static function prepare(Connection $connection): bool
    {
        self::$prepared ??= new WeakMap;

        foreach ([$connection->getPdo(), $connection->getReadPdo()] as $pdo) {
            if (! $pdo instanceof Sqlite) {
                return false;
            }

            if (! isset(self::$prepared[$pdo])) {
                $encryption = app(WirechatEncryption::class);

                $pdo->createFunction(self::FUNCTION, self::fold(...), 1, Sqlite::DETERMINISTIC);
                $pdo->createFunction(self::BODY, static function (?string $body, ?string $meta) use ($encryption): ?string {
                    try {
                        $decoded = json_decode((string) $meta, true);

                        return $encryption->decryptStringFromStorage($body, is_array($decoded) ? $decoded : null);
                    } catch (Throwable) {
                        return null;
                    }
                }, 2);
                self::$prepared[$pdo] = true;
            }
        }

        return true;
    }
}
