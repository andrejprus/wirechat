<?php

namespace Database\Seeders;

use App\Services\Account\DemoHistory;
use Illuminate\Database\Seeder;

/** Import sample history for existing accounts without provisioning any users. */
final class ChatHistorySeeder extends Seeder
{
    public function run(DemoHistory $history): void
    {
        if (! app()->environment(['local', 'testing'])) {
            $this->command?->warn('Sample chat history is available only in local and testing environments.');

            return;
        }

        $history->seed();
    }
}
