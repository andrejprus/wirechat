<?php

declare(strict_types=1);

namespace Database\Seeders\Demo;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Artisan;
use Throwable;

final class Commands
{
    public const string OPTIONS = '
        {--profile= : small, standard (default), large or stress}
        {--seed= : Independent deterministic streams, default 2026}
        {--reference= : Reference date or ISO 8601 timestamp}
        {--days= : Activity horizon in calendar days}
        {--users= : Number of fictional adults}
        {--groups= : Number of groups}
        {--private= : Number of ordinary direct conversations}
        {--messages= : Total messages across groups, direct and saved chats}
        {--locales= : Percentages, for example ru=75,lt=15,en=8,pl=1,uk=1}
        {--reactions= : Reaction density, 0 to 100}
        {--replies= : Reply density, 0 to 100}
        {--read= : Fully read membership percentage, 0 to 100}
        {--batch= : Maximum messages per checkpoint}
        {--media-dir= : Directory of licensed offline inputs}
        {--without-media : Skip all images, files and videos}
        {--without-moderation : Skip the moderation history}
        {--profiling : Count database queries and report throughput}
        {--resume : Continue an existing dataset using its original specification}
        {--refresh : Replace only this dataset after checking ownership}
        {--dry-run : Inspect the plan without writing anything}';

    public static function register(): void
    {
        $commands = [
            'seed' => ['Create or resume an isolated Wirechat demo dataset', self::OPTIONS],
            'media' => ['Validate the offline media collection', '
                {--media-dir= : Root of a licensed local collection}
                {--users=} {--groups=} {--profile=} {--dry-run}
                {--prepare-portraits : Create a new Portraits/manifest.json after validation}
                {--source= : Portrait source or generation method}
                {--permission= : License or permission for these adult portraits}'],
            'verify' => ['Validate owned rows, application behavior and stored media', ''],
            'stats' => ['Measure this dataset on disk and in SQLite', ''],
            'accounts' => ['Show fictional logins and testing roles', '{--show-password : Reveal the generated password in an interactive terminal}'],
            'cleanup' => ['Remove unmodified demo data after checking dependencies', '{--dry-run : Show conflicts without deleting}'],
        ];
        foreach ($commands as $action => [$description, $options]) {
            $name = $action === 'seed' ? 'wirechat:demo' : 'wirechat:demo:'.$action;
            Artisan::command($name.' {--dataset=vilnius : Logical dataset name} '.$options, function () use ($action): int {
                /** @var Command $this */
                try {
                    app(DemoRunner::class)->run($action, $this->options(), $this);

                    return Command::SUCCESS;
                } catch (Throwable $exception) {
                    $this->error(DemoRunner::error($exception));

                    return Command::FAILURE;
                }
            })->purpose($description);
        }
    }
}
