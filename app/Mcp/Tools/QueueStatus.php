<?php

namespace App\Mcp\Tools;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Schema;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Tool;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Description('Waiting jobs per Redis queue, the number of failed jobs and the last ten of them: job class, queue, time and exception class. Never payloads or exception messages.')]
#[IsReadOnly]
class QueueStatus extends Tool
{
    /** The queues the workers of this installation serve. */
    private const array QUEUES = ['default', 'messages'];

    public function handle(): ResponseFactory
    {
        $waiting = [];

        foreach (self::QUEUES as $queue) {
            $waiting[$queue] = rescue(static fn (): int => Queue::connection('redis')->size($queue), null, false);
        }

        if (! Schema::hasTable('failed_jobs')) {
            return Response::structured(['waiting' => $waiting, 'failed' => 0, 'latest_failures' => []]);
        }

        return Response::structured([
            'waiting' => $waiting,
            'failed' => DB::table('failed_jobs')->count(),
            'latest_failures' => DB::table('failed_jobs')->orderByDesc('id')->limit(10)
                ->selectRaw('queue, failed_at, json_extract(payload, \'$.displayName\') as job, substr(exception, 1, 300) as exception')
                ->get()->map(static fn (object $row): array => [
                    'job' => $row->job,
                    'queue' => $row->queue,
                    'failed_at' => $row->failed_at,
                    // Only the class name at the start: what follows is the message.
                    'exception' => preg_match('~\A[A-Za-z_\\\\][\w\\\\]*~', (string) $row->exception, $class) === 1 ? $class[0] : null,
                ])->all(),
        ]);
    }
}
