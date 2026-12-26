<?php

namespace Wirechat\Wirechat\Console\Commands;

use Illuminate\Console\Command;
use Wirechat\Wirechat\Jobs\DeleteExpiredMessagesJob;

class DeleteExpiredMessage extends Command
{
    #[\Override]
    protected $signature = 'wirechat:delete-expired';

    #[\Override]
    protected $description = 'Deletes expired disappearing messages from conversations';

    public function handle()
    {
        // Run the job that deletes expired messages
        DeleteExpiredMessagesJob::dispatch();

        $this->info('Expired messages have been deleted successfully!');
    }
}
