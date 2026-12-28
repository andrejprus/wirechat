<?php

declare(strict_types=1);

namespace App\Security;

use Illuminate\Console\Command;
use PDO;
use Throwable;

/** Run by hand only. Its output is always encrypted. */
class BackupCommand extends Command
{
    #[\Override]
    protected $signature = 'db:backup
        {to : The new backup file, outside the project}
        {--from= : The SQLite file to read instead of the application database}';

    #[\Override]
    protected $description = 'Write an encrypted backup of the SQLite database';

    public function handle(): int
    {
        $from = (string) ($this->option('from') ?: config('database.connections.sqlite.database'));
        $to = (string) $this->argument('to');
        $directory = realpath(dirname($to));
        $mask = umask(0077);
        $workspace = $part = null;
        $cleanUp = static function () use (&$workspace, &$part): void {
            $workspace?->remove();

            if ($part !== null) {
                @unlink($part);
            }
        };

        try {
            $key = BackupKey::read();

            if (! is_file($from)) {
                return $this->refuse('There is no database at '.$from.'.');
            }

            if ($directory === false || str_starts_with($directory.'/', base_path().'/')) {
                return $this->refuse('Choose an existing directory outside the project.');
            }

            if (file_exists($to)) {
                return $this->refuse('A file already exists at '.$to.'.');
            }

            // The plain copy stays on this machine: the destination may be a shared or synced disk.
            $workspace = new Workspace(storage_path('app'));
            $this->trap([SIGHUP, SIGINT, SIGTERM], static function () use ($cleanUp): void {
                $cleanUp();
                exit(1);
            });

            // A consistent copy, including what still waits in the write-ahead log.
            $database = new PDO('sqlite:'.$from, options: [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_TIMEOUT => 10]);
            $database->prepare('VACUUM INTO ?')->execute([$workspace->file('snapshot')]);
            unset($database);

            // Only ciphertext reaches the destination, under its own name once it is complete.
            $part = $to.'.'.bin2hex(random_bytes(4)).'.part';
            EncryptedFile::encrypt($workspace->file('snapshot'), $part, $key);
            clearstatcache();

            if (file_exists($to) || ! @rename($part, $to)) {
                return $this->refuse('Cannot create '.$to.'.');
            }
        } catch (Throwable $e) {
            return $this->refuse($e->getMessage());
        } finally {
            $cleanUp();
            umask($mask);
        }

        $this->info('Encrypted backup written to '.$to.'.');
        $this->line('Attachments are not in it. Reading its private fields also needs the application key, kept separately.');

        return self::SUCCESS;
    }

    private function refuse(string $why): int
    {
        $this->error($why);

        return self::FAILURE;
    }
}
