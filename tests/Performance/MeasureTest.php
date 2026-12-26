<?php

/**
 * Performance measurement, not a regression test. It is outside the Unit and
 * Feature suites, so `vendor/bin/pest` does not run it. Run it by path:
 *
 *     vendor/bin/pest tests/Performance/MeasureTest.php
 *
 * Set WIRECHAT_PERF_OUT to also write the numbers to a JSON file.
 *
 * Each scenario reports SQL queries, median wall and SQL time of RUNS runs
 * (after one unrecorded warm-up run), rows the selects returned (counted in the
 * separate diagnostic pass after warm-up), Eloquent models hydrated, peak
 * memory above the level before the request and the response size in bytes: the
 * rendered HTML for an opening request, the JSON body of the Livewire update for
 * later requests. Set WIRECHAT_PERF_SQL to print the statements of the
 * scenarios whose name contains it. WIRECHAT_PERF_TRACE writes the untimed
 * diagnostic pass (normalized SQL, origins, plans and hydration) separately.
 * WIRECHAT_PERF_WITHOUT_GROUP_INDEXES=1 measures the same checkout without
 * the two Phase 07 indexes, exclusively on the in-memory Testbench fixture.
 * The data is seeded into an in-memory SQLite database at a frozen time.
 */

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Livewire\Features\SupportTesting\Testable;
use Wirechat\Wirechat\Facades\Wirechat;
use Wirechat\Wirechat\Tests\Support\ChatWorkloads;
use Wirechat\Wirechat\Tests\TestCase;

uses(TestCase::class);

const RUNS = 5;

/**
 * @param  Closure(): mixed  $prepare  builds the state, not measured
 * @param  Closure(mixed): mixed  $act  the measured request
 */
function perfMeasure(User $actor, Closure $prepare, Closure $act, ?Closure $cleanup = null): array
{
    $iterations = [];
    foreach (range(-1, RUNS) as $run) {
        [$result, $metrics] = ChatWorkloads::once($actor, $prepare, $act, profile: $run === 0);
        $bytes = perfBytes($result);
        if ($run === 0) {
            $diagnostics = $metrics;
        } elseif ($run > 0) {
            $iterations[] = $metrics + $bytes;
        }
        $cleanup?->__invoke();
        unset($result);
    }

    $summary = ['rows' => $diagnostics['rows']];
    $ranges = [];
    foreach (array_keys($iterations[0]) as $metric) {
        $values = array_column($iterations, $metric);
        sort($values);
        $summary[$metric] = $values[intdiv(RUNS, 2)];
        $ranges[$metric] = ['min' => $values[0], 'max' => $values[RUNS - 1]];
    }

    return $summary + ['ranges' => $ranges, 'iterations' => $iterations, 'diagnostics' => $diagnostics];
}

function perfBytes(mixed $result): array
{
    if (! $result instanceof Testable) {
        expect($result->getStatusCode())->toBe(200);

        return ['bytes' => strlen((string) $result->getContent()), 'snapshot' => null];
    }

    [$response, $effects, $snapshot] = (fn () => [
        $this->lastState->getResponse(),
        $this->lastState->getEffects(),
        $this->lastState->getSnapshot(),
    ])->call($result);

    expect($response->getStatusCode())->toBe(200);

    // An opening request has no update body: measure the rendered component.
    $isUpdate = str_contains((string) $response->headers->get('content-type'), 'json');

    return [
        'bytes' => $isUpdate ? strlen((string) $response->getContent()) : strlen($result->html(false)),
        'snapshot' => strlen(json_encode($snapshot)),
    ];
}

it('measures', function (string $name) {
    if (getenv('WIRECHAT_PERF_WITHOUT_GROUP_INDEXES') === '1') {
        expect(app()->environment())->toBe('testing')
            ->and(DB::getDefaultConnection())->toBe('testbench')
            ->and(DB::getDriverName())->toBe('sqlite')
            ->and(DB::getDatabaseName())->toBe(':memory:')
            ->and(DB::selectOne('pragma database_list')->file)->toBe('')
            ->and(config('cache.default'))->toBe('array');
        $count = fn () => count(Schema::getIndexes(Wirechat::participantModelTable()))
            + count(Schema::getIndexes(Wirechat::joinRequestModelTable()));
        $installed = $count();
        (require __DIR__.'/../../database/migrations/2026_12_26_000002_add_wirechat_group_lookup_indexes.php')->down();
        expect($count())->toBe($installed - 2);
    }

    $data = ChatWorkloads::seed(ChatWorkloads::DATASETS[$name]);
    $results = $trace = [];

    foreach (ChatWorkloads::scenarios($data) as $scenario => $steps) {
        // Sends are limited per minute.
        cache()->flush();
        $results[$scenario] = perfMeasure(...$steps);

        $printed = getenv('WIRECHAT_PERF_SQL');

        if ($printed !== false && str_contains($scenario, $printed)) {
            fwrite(STDERR, "\n--- {$name}: {$scenario}\n".implode("\n", array_column($results[$scenario]['diagnostics']['statements'], 'sql'))."\n");
        }

        $trace[$scenario] = $results[$scenario]['diagnostics'];
        unset($results[$scenario]['diagnostics']);
    }

    fwrite(STDERR, sprintf("\n%s (%s)\n%-36s %8s %6s %7s %9s %8s %8s %10s %10s\n", $name, json_encode(ChatWorkloads::DATASETS[$name]), 'scenario', 'queries', 'rows', 'models', 'ms', 'sql ms', 'peak KB', 'bytes', 'snapshot'));

    foreach ($results as $scenario => $r) {
        fwrite(STDERR, sprintf("%-36s %8d %6d %7d %9.1f %8.2f %8d %10d %10s\n", $scenario, $r['queries'], $r['rows'], $r['models'], $r['ms'], $r['sql_ms'], $r['peak_kb'], $r['bytes'], $r['snapshot'] ?? '-'));
    }

    if ($out = getenv('WIRECHAT_PERF_TRACE')) {
        $all = is_file($out) ? json_decode(file_get_contents($out), true, flags: JSON_THROW_ON_ERROR) : [];
        $all[$name] = $trace;
        file_put_contents($out, json_encode($all, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES)."\n");
    }

    if ($out = getenv('WIRECHAT_PERF_OUT')) {
        $all = is_file($out) ? json_decode(file_get_contents($out), true) : [];
        $all[$name] = ['size' => ChatWorkloads::DATASETS[$name], 'php' => PHP_VERSION, 'results' => $results];
        file_put_contents($out, json_encode($all, JSON_PRETTY_PRINT)."\n");
    }
})->with(array_keys(ChatWorkloads::DATASETS));
