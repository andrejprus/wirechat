<?php

declare(strict_types=1);

namespace App\Security;

use Illuminate\Console\Command;
use RuntimeException;

class BackupKeyCommand extends Command
{
    #[\Override]
    protected $signature = 'db:backup-key';

    #[\Override]
    protected $description = 'Create the key of the encrypted backups, when there is none yet';

    public function handle(): int
    {
        try {
            $this->info('Backup key created at '.BackupKey::create().'. Keep a copy away from this machine and from the backups.');
        } catch (RuntimeException $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }

        return self::SUCCESS;
    }
}
