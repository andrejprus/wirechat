<?php

declare(strict_types=1);

namespace Database\Seeders\Demo;

use Illuminate\Console\Command;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use InvalidArgumentException;
use Symfony\Component\Console\Output\OutputInterface;
use Throwable;
use Wirechat\Wirechat\Facades\Wirechat;

/** Single entry point and safety policy for Artisan commands and the traditional seeder. */
final class DemoRunner
{
    public static function error(Throwable $e): string
    {
        if ($e instanceof QueryException) {
            // QueryException includes bindings, which can include a hash or message content.
            return 'SQLite could not complete the operation ('.$e->getCode().'). Check migrations, free space and database locks.';
        }
        if ($e instanceof InvalidArgumentException) {
            return $e->getMessage();
        }

        return 'Demo operation failed in '.basename($e->getFile()).' at line '.$e->getLine().' ('.$e::class.').';
    }

    public function run(string $action, array $input = [], ?Command $console = null): void
    {
        Dataset::ensure(app()->environment(['local', 'testing']), 'Wirechat demo data is allowed only in local and testing environments.');
        Dataset::ensure(DB::connection()->getDriverName() === 'sqlite', 'Wirechat requires SQLite.');
        $name = Dataset::name($input);
        $database = DB::connection()->getDatabaseName();
        $console?->line('Wirechat · '.app()->environment().' · SQLite · '.basename($database).' · '.$name);
        if ($action === 'media') {
            // Inspecting a collection never requires enough users for the full social graph.
            $s = Dataset::from(['private' => 1] + $input);
            $media = new MediaLibrary($s);
            if ($input['prepare-portraits'] ?? false) {
                Dataset::ensure(isset($input['media-dir']), 'Specify --media-dir for a new portrait manifest.');
                $dry = (bool) ($input['dry-run'] ?? false);
                $count = $media->preparePortraits($input['source'] ?? '', $input['permission'] ?? '', $dry);
                $console?->line($dry ? 'Portrait manifest dry run passed.' : 'Created Portraits/manifest.json.');
            } else {
                Dataset::ensure(! isset($input['source']) && ! isset($input['permission']), 'Source and permission apply to --prepare-portraits.');
                $count = count($media->inspect());
            }
            $console?->info($count.' verified offline sources. '.$media->generatedArt.' additional generated avatars.');

            return;
        }
        $dry = (bool) ($input['dry-run'] ?? false);
        foreach (['demo_datasets', 'demo_records', 'demo_checkpoints', 'demo_files', 'user_profiles',
            Wirechat::formatTableName('presences'), Wirechat::formatTableName('presence_exceptions')] as $table) {
            Dataset::ensure(Schema::hasTable($table), "Missing {$table}. Install the current migrations with php artisan migrate.");
        }
        $lock = null;
        if (! $dry) {
            $key = hash('sha256', $database === ':memory:' ? $database.getmypid() : (realpath($database) ?: $database));
            $path = sys_get_temp_dir().'/wirechat-demo-'.$key.'.lock';
            $lock = ! is_link($path) ? @fopen($path, 'c') : null;
            Dataset::ensure($lock && flock($lock, LOCK_EX | LOCK_NB), 'Another demo command is active or the local lock is unavailable.');
        }

        try {
            DemoScope::run(function () use ($action, $name, $console, $input, $dry): void {
                $row = DB::table('demo_datasets')->where('name', $name)->first();
                $current = $row ? Dataset::from(['dataset' => $name], json_decode($row->spec, true, flags: JSON_THROW_ON_ERROR)) : null;
                $existing = $current ? new Manifest($current, $row->instance) : null;

                if ($action === 'seed') {
                    Dataset::ensure(! ($input['resume'] ?? false) || $existing !== null, 'No matching dataset to resume.');
                    $refresh = (bool) ($input['refresh'] ?? false);
                    Dataset::ensure($refresh || ($row->state ?? null) !== 'deleting', 'Finish wirechat:demo:cleanup before resuming.');
                    $reset = $refresh && isset($input['profile']);
                    $spec = Dataset::from($input, $reset ? null : $current?->jsonSerialize());
                    if ($existing && ! $refresh) {
                        $plan = $spec->jsonSerialize();
                        $original = $current->jsonSerialize();
                        unset($plan['profiling'], $original['profiling']);
                        Dataset::ensure($plan === $original, 'This dataset has a different specification. Use --dataset with a new name or --refresh.');
                    }
                    Dataset::ensure(! in_array($spec->profile, ['large', 'stress'], true)
                        || isset($input['profile']) || ($input['resume'] ?? false),
                        'Explicitly select --profile=large, --profile=stress or --resume.');
                    (new Generation($spec, $console))->run($existing, $refresh, $dry, ($row->state ?? null) === 'complete');

                    return;
                }
                if ($action === 'cleanup') {
                    if ($existing) {
                        $ownership = new Ownership($existing);
                        $console?->line($existing->records()->count().' tracked records, '.$existing->files()->count().' tracked files.');
                        if ($dry) {
                            $ownership->preflight();
                            $console?->info('Cleanup dry run passed. No changes made.');
                        } else {
                            $ownership->remove();
                            $console?->info('Removed the selected demo dataset and its unshared files.');
                        }
                    } else {
                        $console?->info('No matching dataset. Nothing to remove.');
                    }

                    return;
                }

                Dataset::ensure($existing !== null && $row->state === 'complete', 'No completed dataset for this name. Run wirechat:demo or use --resume.');
                $reports = new Reports($existing);
                $stats = Statistics::collect($existing);
                $console?->line($current->profile.' · '.$current->reference->toIso8601String());
                if ($action === 'verify') {
                    $graph = new SocialGraph(new Directory($current));
                    $evidence = (new Verify($existing, $graph))->run(false, $stats);
                    $console?->info('Verified '.$stats['messages']['total'].' messages and '.$stats['records']['user'].' accounts in '.$evidence['seconds'].' s.');
                } elseif ($action === 'stats') {
                    // Fail before reporting stored byte counts if the files have
                    // changed since the last integrity pass.
                    (new Ownership($existing))->checkFiles();
                    $console?->line(json_encode($stats, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));
                } elseif ($action === 'accounts') {
                    (new Ownership($existing))->checkRows();
                    $accounts = $reports->accounts($stats);
                    if ($input['show-password'] ?? false) {
                        Dataset::ensure($console && ! $console->option('no-interaction') && defined('STDOUT')
                            && defined('STDIN') && stream_isatty(STDIN) && stream_isatty(STDOUT),
                            'Use a private interactive terminal to reveal a generated password.');
                        Dataset::ensure($existing->files()->where('fixture', 'access')->exists(), 'Use your configured WIRECHAT_DEMO_PASSWORD.');
                        $console->getOutput()->writeln(Accounts::password($existing), OutputInterface::OUTPUT_RAW);
                    } else {
                        $console?->table(['ID', 'Name', 'Email', 'Language', 'Scenarios'],
                            array_map(fn ($a) => [$a['id'], $a['name'], $a['email'], $a['locale'], wordwrap($a['scenarios'], 38)], $accounts));
                    }
                } else {
                    throw new InvalidArgumentException('Unknown demo operation.');
                }
                $console?->line('Private reports in '.$reports->path());
            });
        } finally {
            if ($lock) {
                flock($lock, LOCK_UN);
                fclose($lock);
            }
        }
    }
}
