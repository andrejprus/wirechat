<?php

declare(strict_types=1);

namespace App\Security;

/** Keeps files that hold secrets readable by their owner only. */
final class PrivateFiles
{
    /**
     * SQLite gives a new -wal and -shm file the mode of its database, so the database comes first.
     */
    public static function restrict(string $environmentFile, string $database): void
    {
        $files = [$environmentFile];

        if ($database !== '' && $database !== ':memory:') {
            array_push($files, $database, $database.'-wal', $database.'-shm', $database.'-journal');
        }

        foreach ($files as $file) {
            clearstatcache(true, $file);

            if (is_file($file) && ((int) fileperms($file) & 0077) !== 0) {
                // A file of another user cannot be changed; the request goes on.
                @chmod($file, 0600);
            }
        }
    }
}
