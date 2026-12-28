<?php

declare(strict_types=1);

namespace App\Security;

/**
 * Keeps files that hold secrets readable by their owner only. Called on web requests: a change
 * only succeeds for the owner, so it never takes a file away from the web server's PHP.
 */
final class PrivateFiles
{
    /**
     * SQLite gives a new -wal and -shm file the mode of its database, so the database comes first.
     */
    public static function restrict(string $database, string ...$secrets): void
    {
        $files = $secrets;

        if ($database !== '' && $database !== ':memory:') {
            array_push($files, $database, $database.'-wal', $database.'-shm', $database.'-journal');
        }

        foreach ($files as $file) {
            clearstatcache(true, $file);

            if ($file !== '' && file_exists($file) && ((int) fileperms($file) & 0077) !== 0) {
                // A file of another user cannot be changed; the request goes on.
                @chmod($file, is_dir($file) ? 0700 : 0600);
            }
        }
    }
}
