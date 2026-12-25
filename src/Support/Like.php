<?php

namespace Wirechat\Wirechat\Support;

use Illuminate\Database\Eloquent\Builder;

/**
 * A "contains" search in which %, _ and the like are ordinary characters.
 */
final class Like
{
    /**
     * Whether upper and lower case match follows the database: SQLite ignores case
     * for ASCII letters only, PostgreSQL not at all.
     *
     * @param  Builder<covariant \Illuminate\Database\Eloquent\Model>  $query
     */
    public static function orWhereContains(Builder $query, string $column, string $needle): void
    {
        // "!" instead of a backslash, which MySQL also reads as a string escape.
        $pattern = '%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $needle).'%';

        $query->orWhereRaw($query->getGrammar()->wrap($column)." like ? escape '!'", [$pattern]);
    }
}
