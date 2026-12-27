<?php

namespace Wirechat\Wirechat\Support;

use Closure;
use Illuminate\Database\Eloquent\Model;

/** Reserve the SQLite write lock before reading any state the decision depends on. */
final class WriteTransaction
{
    /**
     * @template TReturn
     *
     * @param  Model  $parent  A model on the database to be written, including a new model.
     * @param  Closure(): TReturn  $operation
     * @return TReturn
     */
    public static function run(Model $parent, Closure $operation, int $attempts = 3): mixed
    {
        $connection = $parent->getConnection();

        return $connection->transaction(function () use ($connection, $parent, $operation) {
            // A zero-row write takes the lock even in a deferred transaction.
            // Use this model's table so a separate account connection also works.
            $key = $parent->getKeyName();
            $connection->table($parent->getTable())->whereRaw('1 = 0')
                ->update([$key => $connection->raw($connection->getQueryGrammar()->wrap($key))]);

            return $operation();
        }, $attempts);
    }
}
