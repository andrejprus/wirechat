<?php

/**
 * Audit evidence (Phase 01, performance): shared helpers of the benchmark files.
 * Copy this directory to tests/Bench/ of a disposable clone; never into the suite.
 */

use App\Models\User;
use Dom\HTMLDocument;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Livewire\Features\SupportTesting\Testable;
use Wirechat\Wirechat\Facades\Wirechat;
use Wirechat\Wirechat\Tests\TestCase;

use function Livewire\on;

abstract class BenchCase extends TestCase
{
    protected function defineEnvironment($app)
    {
        parent::defineEnvironment($app);
        $app['config']->set('database.connections.testbench.foreign_key_constraints', true);

        if ($db = getenv('BENCH_DB')) {
            $app['config']->set('database.connections.testbench.database', $db);
        }
    }
}

function benchBoot(): void
{
    ini_set('memory_limit', '2G');
    Storage::fake(Wirechat::storage()->disk());
    testPanelProvider()->attachments()->groupInvitations()->deleteChatAction()->maxGroupMembers(500)->registerRoutes(true);
    Queue::fake();
    Carbon::setTestNow('2026-06-30 12:00:00');
}

/** Counters that are only fed while benchStats()->on is true. */
function benchStats(): stdClass
{
    static $s = null;

    if ($s === null) {
        $s = (object) ['on' => false, 'queries' => 0, 'sql' => 0.0, 'models' => 0, 'phase' => []];
        DB::listen(function ($q) use ($s): void {
            if ($s->on) {
                $s->queries++;
                $s->sql += $q->time;
            }
        });
        app('events')->listen('eloquent.retrieved: *', function () use ($s): void {
            if ($s->on) {
                $s->models++;
            }
        });
        // Livewire emits these when app.debug is on (set by the package TestCase).
        on('profile', function (string $phase, $id, array $range) use ($s): void {
            if ($s->on) {
                $s->phase[$phase] = ($s->phase[$phase] ?? 0) + ($range[1] - $range[0]) * 1000;
            }
        });
    }

    return $s;
}

/** Runs $act once and returns its counters. A request loads its user once. */
function benchRun(User $actor, Closure $act): array
{
    test()->actingAs(User::query()->findOrFail($actor->getKey()));
    cache()->flush();
    $s = benchStats();
    $s->queries = $s->models = 0;
    $s->sql = 0.0;
    $s->phase = [];
    gc_collect_cycles();
    memory_reset_peak_usage();
    $before = memory_get_usage();
    $s->on = true;
    $started = hrtime(true);
    $result = $act();
    $ms = (hrtime(true) - $started) / 1e6;
    $s->on = false;
    $memory = memory_get_peak_usage() - $before;

    return [
        'result' => $result,
        'queries' => $s->queries,
        'models' => $s->models,
        'sql_ms' => $s->sql,
        'ms' => $ms,
        'hydrate_ms' => $s->phase['hydrate'] ?? null,
        'render_ms' => $s->phase['render'] ?? null,
        'dehydrate_ms' => $s->phase['dehydrate'] ?? null,
        'peak_memory_bytes' => $memory,
    ];
}

function benchSnapshot(Testable $t): array
{
    return (fn () => $this->lastState->getSnapshot())->call($t);
}

/** The body a browser would post for this call, rebuilt from the previous snapshot. */
function benchRequestBytes(array $snapshot, string $method, array $params = []): int
{
    return strlen(json_encode([
        '_token' => str_repeat('t', 40),
        'components' => [[
            'snapshot' => json_encode($snapshot),
            'updates' => new stdClass,
            'calls' => [['path' => '', 'method' => $method, 'params' => $params]],
        ]],
    ]));
}

/** Sizes of the component after a request; computed outside the timed region. */
function benchSizes(Testable $t): array
{
    [$response, $effects] = (fn () => [$this->lastState->getResponse(), $this->lastState->getEffects()])->call($t);
    expect($response->getStatusCode())->toBe(200);
    $update = str_contains((string) $response->headers->get('content-type'), 'json');
    $html = $update ? ($effects['html'] ?? '') : $t->html(false);
    $body = $update ? (string) $response->getContent() : $html;
    $dom = null;

    if ($html !== '') {
        $doc = HTMLDocument::createFromString('<!DOCTYPE html><body>'.$t->html(), LIBXML_NOERROR);
        $dom = $doc->body->querySelectorAll('*')->length;
    }

    return [
        'snapshot_bytes' => strlen(json_encode(benchSnapshot($t))),
        'response_bytes' => strlen($body),
        'response_gzip_bytes' => strlen(gzencode($body, 6)),
        'html_bytes' => $html === '' ? null : strlen($html),
        'server_html_elements' => $dom,
    ];
}

/** Median of the timings; counters of the last run, with their range when they differ. */
function benchSummary(array $runs): array
{
    $out = end($runs);
    unset($out['result']);

    foreach (['ms', 'sql_ms', 'hydrate_ms', 'render_ms', 'dehydrate_ms', 'peak_memory_bytes'] as $key) {
        $values = array_values(array_filter(array_column($runs, $key), fn ($v) => $v !== null));
        sort($values);
        $n = count($values);
        $median = $n === 0 ? null : ($n % 2 ? $values[intdiv($n, 2)] : ($values[$n / 2 - 1] + $values[$n / 2]) / 2);
        $out[$key] = $median === null ? null : ($key === 'peak_memory_bytes' ? (int) $median : round($median, 1));
        if ($key === 'ms' && $n) {
            $out['ms_min'] = round($values[0], 1);
            $out['ms_max'] = round($values[$n - 1], 1);
        }
    }
    $out['runs'] = count($runs);

    foreach (['queries', 'models'] as $key) {
        if (count(array_unique(array_column($runs, $key))) > 1) {
            $out[$key.'_range'] = [min(array_column($runs, $key)), max(array_column($runs, $key))];
        }
    }

    return $out;
}

function benchWrite(string $key, mixed $value): void
{
    $line = json_encode(['cell' => $key, 'load' => round(sys_getloadavg()[0], 1)] + $value);
    fwrite(STDERR, "\n".$line."\n");

    if ($out = getenv('BENCH_OUT')) {
        file_put_contents($out, $line."\n", FILE_APPEND);
    }
}
