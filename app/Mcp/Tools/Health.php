<?php

namespace App\Mcp\Tools;

use App\Services\Admin\SystemReport;
use Illuminate\Database\Migrations\Migrator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Redis;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Tool;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Description('Health of the application: database, pending migrations, Redis, Reverb, queue worker, scheduler, disk space and versions.')]
#[IsReadOnly]
class Health extends Tool
{
    public function handle(SystemReport $report, Migrator $migrator): ResponseFactory
    {
        $files = $migrator->getMigrationFiles([...$migrator->paths(), database_path('migrations')]);
        $ran = rescue(static fn (): array => $migrator->getRepository()->getRan(), null, false);
        $services = $report->services($this->reverb());
        $disk = $report->disk();

        return Response::structured([
            'environment' => app()->environment(),
            'debug' => (bool) config('app.debug'),
            'maintenance' => app()->isDownForMaintenance(),
            'database' => rescue(static fn (): string => DB::select('select 1') === [] ? 'down' : 'up', 'down', false),
            'pending_migrations' => $ran === null ? null : count(array_diff(array_keys($files), $ran)),
            'redis' => rescue(static fn (): string => Redis::connection()->command('ping') ? 'up' : 'down', 'down', false),
            'reverb' => $services['reverb'],
            'queue_connection' => $services['queue'],
            'worker_last_seen' => $services['worker'],
            'scheduler_last_seen' => $services['scheduler'],
            'database_bytes' => $disk['database'],
            'disk_used_percent' => $report->usedPercent(),
            'php' => $services['php'],
            'laravel' => $services['laravel'],
        ]);
    }

    /** "up" or "down"; null when broadcasting does not go through Reverb. */
    private function reverb(): ?string
    {
        $options = config('broadcasting.connections.reverb.options');

        if (config('broadcasting.default') !== 'reverb' || ! is_array($options)) {
            return null;
        }

        $socket = @fsockopen((string) $options['host'], (int) $options['port'], $code, $error, 1.0);

        if ($socket === false) {
            return 'down';
        }

        fclose($socket);

        return 'up';
    }
}
