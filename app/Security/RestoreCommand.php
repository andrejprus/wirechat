<?php

declare(strict_types=1);

namespace App\Security;

use Illuminate\Console\Command;
use PDO;
use Throwable;

class RestoreCommand extends Command
{
    #[\Override]
    protected $signature = 'db:restore
        {from : The encrypted backup}
        {--to= : The SQLite file to write instead of the application database}
        {--force : Replace an existing file}';

    #[\Override]
    protected $description = 'Restore an encrypted backup of the SQLite database';

    public function handle(): int
    {
        $from = (string) $this->argument('from');
        $to = (string) ($this->option('to') ?: config('database.connections.sqlite.database'));
        $mask = umask(0077);
        $workspace = null;

        try {
            $key = BackupKey::read();

            if (file_exists($to) && ! $this->option('force')) {
                return $this->refuse($to.' exists. Stop the application and pass --force to replace it.');
            }

            // A log left beside the old database would be replayed into the restored one.
            foreach (['-wal', '-shm', '-journal'] as $suffix) {
                if (file_exists($to.$suffix)) {
                    return $this->refuse($to.$suffix.' exists. Stop the application, web server included, and move it away.');
                }
            }

            $workspace = new Workspace(dirname($to));
            $this->trap([SIGHUP, SIGINT, SIGTERM], static function () use ($workspace): void {
                $workspace->remove();
                exit(1);
            });

            $restored = $workspace->file('restored');
            EncryptedFile::decrypt($from, $restored, $key);

            $database = new PDO('sqlite:'.$restored, options: [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
            $sound = $database->query('PRAGMA integrity_check')->fetchColumn() === 'ok';
            unset($database);

            if (! $sound) {
                return $this->refuse('The restored database fails its integrity check.');
            }

            // link() never replaces a file that appeared in the meantime.
            if (! ($this->option('force') ? @rename($restored, $to) : @link($restored, $to))) {
                return $this->refuse('Cannot create '.$to.'.');
            }
        } catch (Throwable $e) {
            return $this->refuse($e->getMessage());
        } finally {
            $workspace?->remove();
            umask($mask);
        }

        $this->info('Restored to '.$to.'.');

        return self::SUCCESS;
    }

    private function refuse(string $why): int
    {
        $this->error($why);

        return self::FAILURE;
    }
}
