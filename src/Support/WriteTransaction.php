<?php

namespace Wirechat\Wirechat\Support;

use Closure;
use Illuminate\Database\Eloquent\Model;
use Wirechat\Wirechat\Enums\ConversationType;
use Wirechat\Wirechat\Facades\Wirechat;

/**
 * A transaction that takes its write lock before it reads, so that of two requests
 * the second one decides on what the first one wrote.
 *
 * On SQLite `lockForUpdate()` does nothing, and a transaction that reads before it
 * writes fails with "database is locked" instead of waiting. Read everything a
 * decision depends on inside the closure.
 */
final class WriteTransaction
{
    /**
     * @template TReturn
     *
     * @param  Model  $parent  the row every writer of this data locks
     * @param  Closure(): TReturn  $operation
     * @return TReturn
     */
    public static function run(Model $parent, Closure $operation): mixed
    {
        $connection = $parent->getConnection();

        return $connection->transaction(function () use ($connection, $parent, $operation) {
            if ($connection->getDriverName() === 'sqlite') {
                // A zero-row update reserves SQLite's write lock.
                $connection->table(Wirechat::conversationModelTable())
                    ->whereRaw('1 = 0')
                    ->update(['type' => ConversationType::PRIVATE->value]);
            }

            $parent->newQueryWithoutScopes()->whereKey($parent->getKey())->lockForUpdate()->first();

            return $operation();
        }, attempts: 3);
    }
}
