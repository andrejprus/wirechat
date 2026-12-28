<?php

declare(strict_types=1);

namespace Database\Seeders\Demo;

use Closure;
use Illuminate\Console\Command;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Events\Dispatcher;
use Illuminate\Support\Facades\DB;
use Wirechat\Wirechat\Facades\Wirechat;

/** Orchestrate the stages. Record checkpoints inside each domain operation, never across the whole run. */
final class Generation
{
    private array $timings = [];

    private int $queries = 0;

    private int $warnings = 0;

    public function __construct(private readonly Dataset $s, private readonly ?Command $console) {}

    public function run(?Manifest $existing, bool $refresh, bool $dry, bool $complete): void
    {
        $started = hrtime(true);
        $s = $this->s;
        $output = $this->console;
        $output?->line("{$s->profile} · seed {$s->seed} · {$s->days} days · ".$s->reference->toIso8601String());
        $output?->line("Plan · {$s->users} accounts · {$s->groups} groups · {$s->private} pairs · {$s->saved} saved threads · {$s->messages} messages");
        $original = DB::connection()->getEventDispatcher();
        if ($s->profiling && $original instanceof Dispatcher) {
            $events = clone $original;
            $events->listen(QueryExecuted::class, function (): void {
                $this->queries++;
            });
            DB::connection()->setEventDispatcher($events);
        }
        try {
            $before = Statistics::databaseBytes();
            [$graph, $media, $inputs, $absent] = $this->stage('Plan and local media', fn () => $this->preflight($existing, $refresh));
            if ($dry) {
                $output?->info('Dry run passed. No changes made.');

                return;
            }
            if ($existing && $refresh) {
                $this->stage('Remove unmodified fixture', fn () => (new Ownership($existing))->remove());
                $existing = null;
            }

            if ($existing) {
                $m = $existing;
                if ($absent) {
                    $this->stage('Restore missing records', fn () => (new Recovery($m, $graph, $media))->run($absent));
                }
                $restored = (new MediaChecks($m))->restoreMissing($media);
                $output?->line("Restored {$restored} absent files.");
            } else {
                $m = new Manifest($s, bin2hex(random_bytes(16)));
                DB::table('demo_datasets')->insert([
                    'name' => $s->name, 'instance' => $m->instance, 'spec' => json_encode($s, JSON_THROW_ON_ERROR),
                    'state' => 'building', 'created_at' => now(),
                ]);
                $complete = false;
            }
            $reports = new Reports($m);
            $previous = $m->records('message')->count();
            if (! $complete) {
                $users = $this->stage('Profiles and settings', fn () => (new Accounts($m, $graph->directory, $media))->seed());
                $chats = $this->stage('Groups, peers and requests', fn () => (new Conversations($m, $graph, $users, $media))->seed());
                $this->stage('Messages and reactions', function () use ($m, $users, $graph, $media, $chats, $output): void {
                    $bar = $output?->getOutput()->isDecorated() ? $output->getOutput()->createProgressBar($this->s->messages) : null;
                    $bar?->start();
                    (new Messages($m, $graph, $users, $media))->seed($chats, fn ($done) => $bar?->setProgress($done));
                    if ($bar) {
                        $bar->finish();
                        $output->newLine();
                    }
                });
                $this->stage('Visibility and read markers', fn () => (new States($m, $graph, $users))->seed($chats));
            } else {
                $output?->line('Already complete. Validating existing data.');
            }
            $stats = $this->stage('Count persisted records', fn () => Statistics::collect($m));
            $verify = new Verify($m, $graph);
            $evidence = $this->stage('Verify integrity and access', fn () => $verify->run(! $complete, $stats, writingReports: true));
            $performance = [
                'seconds' => round((hrtime(true) - $started) / 1e9, 3), 'phases' => $this->timings,
                'peak_bytes' => memory_get_peak_usage(true), 'queries' => $s->profiling && $this->queries ? $this->queries : null,
                'database_before' => $before, 'database_delta' => $stats['database_bytes'] - $before,
                'messages_per_second' => round(($stats['records']['message'] - $previous)
                    / max(0.001, $this->timings['Messages and reactions'] ?? 0), 2),
                'warnings' => $this->warnings,
            ];
            $reports->write($stats, $evidence, $performance, $inputs);
            if (! $complete) {
                Dataset::ensure(DB::table('demo_datasets')->where('instance', $m->instance)->where('state', 'building')
                    ->update(['state' => 'complete', 'completed_at' => now()]) === 1, 'The dataset changed during generation.');
            }
            $this->summary($stats, $performance);
            $output?->line('Primary account · '.$graph->directory->people[1]['email']);
            $output?->line('Private directory · '.$reports->path().'/accounts.csv');
            $output?->line($m->files()->where('fixture', 'access')->exists()
                ? "Login · php artisan wirechat:demo:accounts --dataset={$s->name} --show-password"
                : 'Login · use your configured WIRECHAT_DEMO_PASSWORD.');
        } finally {
            if ($original) {
                DB::connection()->setEventDispatcher($original);
            }
        }
    }

    private function preflight(?Manifest $existing, bool $refresh): array
    {
        $s = $this->s;
        $directory = new Directory($s);
        $directory->validate($existing);
        Accounts::configuredPassword();
        Dataset::ensure(config('filesystems.disks.local.driver') === 'local', 'The reports require a private local disk.');
        Dataset::ensure(Wirechat::getPanel('chats')->hasGroupInvitations(), 'Enable group invitations in the host panel.');
        $graph = new SocialGraph($directory);
        if ($s->media && ($s->locales['ru'] ?? 0) > 0) {
            foreach (range(1, 10) as $topic) {
                PrivateDialogue::photo($s, $topic, 0);
            }
        }
        $counts = (new Timeline($s))->counts($graph->introductions());
        foreach ($graph->groups as $n => $group) {
            $key = "group/{$n}";
            $episodes = (int) ceil($counts[$key] / 8);
            $reserved = GroupProjects::schedule($s, $key, $episodes, $group['members']);
            if ($key === 'group/10') {
                Marketplace::schedule($directory, $group['members'], $episodes, $reserved);
            }
        }
        $library = new MediaLibrary($s);
        $inputs = $library->inspect();
        $this->console?->line($s->media
            ? count($inputs)." offline sources verified · {$s->users} avatars · {$s->groups} covers · contextual attachments"
            : 'No media selected.');
        if ($library->generatedArt) {
            $this->warnings++;
            $this->console?->warn("{$library->generatedArt} accounts beyond the portrait pack will use original generated artwork.");
        }
        $absent = [];
        if ($existing) {
            $guard = new Ownership($existing);
            if ($refresh) {
                $guard->preflight();
                $this->console?->line('Refresh · replace the selected owned records and unshared files.');
            } else {
                $absent = $guard->checkRows(allowMissing: true);
                $guard->checkSharedFiles();
                $guard->checkReferences();
                $guard->checkFiles(allowMissing: true);
                if ($existing->rows('user')->exists()) {
                    Accounts::verifyLogin($existing);
                }
                if ($absent) {
                    (new Recovery($existing, $graph, $library))->plan($absent);
                    $this->console?->line(array_sum($absent).' owned records to reconstruct.');
                }
            }
        }

        return [$graph, $library, $inputs, $absent];
    }

    private function stage(string $title, Closure $action): mixed
    {
        $this->console?->line($title.' …');
        $start = hrtime(true);
        $result = $action();
        $duration = $this->timings[$title] = round((hrtime(true) - $start) / 1e9, 3);
        $this->console?->line(sprintf('  %.3f s · %.1f MiB', $duration, memory_get_usage(true) / 1048576));

        return $result;
    }

    private function summary(array $stats, array $performance): void
    {
        $r = $stats['records'];
        $c = $stats['conversations'];
        $h = $stats['messages'];
        $f = $stats['media'];
        $this->console?->table(['Persisted', 'Count', 'Persisted', 'Count'], [
            ['Accounts', $r['user'], 'Groups', $r['group']],
            ['Ordinary pairs', $c['ordinary_private'], 'Saved chats', $c['self']],
            ['Group messages', $h['group'], 'Private messages', $h['private']],
            ['Saved messages', $h['saved'], 'All messages', $h['total']],
            ['Replies', $h['replies'], 'Edits', $h['edits']],
            ['Reactions', $h['reactions'], 'Invites', $r['invite']],
            ['Join requests', $r['join_request'], 'Contact requests', $r['message_request']],
            ['Portraits', $f['portraits'], 'Covers', $f['covers']],
            ['Images', $f['pictures'], 'Documents', $f['documents']],
            ['Videos', $f['videos'], 'Media bytes', $f['bytes']],
            ['Voice notes', $f['voice_messages'], '', ''],
        ]);
        $this->console?->info(sprintf('Verified in %.3f s overall · peak %.1f MiB · %.1f new messages/s · %d warnings',
            $performance['seconds'], $performance['peak_bytes'] / 1048576, $performance['messages_per_second'], $this->warnings));
        if ($performance['queries'] !== null) {
            $this->console?->line("{$performance['queries']} SQL queries · SQLite growth {$performance['database_delta']} bytes.");
        }
    }
}
