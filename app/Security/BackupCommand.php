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
        $workspace = null;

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

            $workspace = new Workspace($directory);
            $this->trap([SIGINT, SIGTERM], static function () use ($workspace): void {
                $workspace->remove();
                exit(1);
            });

            // A consistent copy, including what still waits in the write-ahead log.
            $database = new PDO('sqlite:'.$from, options: [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_TIMEOUT => 10]);
            $database->prepare('VACUUM INTO ?')->execute([$workspace->file('snapshot')]);
            unset($database);

            EncryptedFile::encrypt($workspace->file('snapshot'), $workspace->file('sealed'), $key);

            if (! @link($workspace->file('sealed'), $to)) {
                return $this->refuse('Cannot create '.$to.'.');
            }
        } catch (Throwable $e) {
            return $this->refuse($e->getMessage());
        } finally {
            $workspace?->remove();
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
