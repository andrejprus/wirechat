<?php

declare(strict_types=1);

namespace App\Security;

use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Log;
use Laravel\Pulse\Facades\Pulse;
use Throwable;

/**
 * Reports a failed query without its values. The message of a QueryException, and of
 * anything that wraps one, holds them: e-mail addresses and the like.
 */
final class QueryErrorLog
{
    /** False when the default report, which writes the message, must not follow. */
    public static function report(Throwable $e): ?bool
    {
        $query = $e;

        while ($query !== null && ! $query instanceof QueryException) {
            $query = $query->getPrevious();
        }

        if ($query === null) {
            return null;
        }

        $origin = array_find($query->getTrace(), static fn (array $frame): bool => isset($frame['file'])
            && ! str_contains($frame['file'], DIRECTORY_SEPARATOR.'vendor'.DIRECTORY_SEPARATOR));

        Log::error('Database query failed', [
            'exception_class' => $e::class,
            'code' => $query->getCode(),
            'connection' => $query->getConnectionName(),
            'sql' => $query->getSql(),
            'cause' => $query->getPrevious()?->getMessage(),
            'at' => ($origin['file'] ?? $query->getFile()).':'.($origin['line'] ?? $query->getLine()),
        ]);

        // Returning false keeps Pulse's own report callback, registered later, from running.
        if (class_exists(Pulse::class)) {
            Pulse::report($e);
        }

        return false;
    }
}
