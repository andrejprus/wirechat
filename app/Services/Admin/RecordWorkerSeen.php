<?php

namespace App\Services\Admin;

use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Cache;

/** The administration shows when a queue worker last carried out a job. */
class RecordWorkerSeen implements ShouldQueue
{
    use Queueable;

    public function handle(): void
    {
        Cache::forever('worker-seen', now()->timestamp);
        Cache::forget('worker-probe');
    }
}
