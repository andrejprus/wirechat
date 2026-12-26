<?php

/**
 * Cost of the conversation list by loaded depth and by total conversations.
 * Skipped unless WIRECHAT_LIST_DEPTH_OUT names an output directory; one JSON
 * file is written per total. WIRECHAT_LIST_DEPTH_RUNS sets the timed samples
 * (default 5, after one warm-up).
 *
 * Isolate the compiled views and storage from other test runs:
 *
 *     LARAVEL_STORAGE_PATH=$TMP/storage VIEW_COMPILED_PATH=$TMP/storage/framework/views \
 *     CACHE_STORE=array SESSION_DRIVER=array WIRECHAT_LIST_DEPTH_OUT=$OUT \
 *     php -d memory_limit=2G vendor/bin/pest tests/Performance/ConversationListDepthTest.php \
 *     --cache-directory=$TMP/pest
 *
 * Timed samples use LivewireProbe. Rows, bindings and statement origins come
 * from one separate QueryProbe pass, never used for timing. Every sample starts
 * from a clone of the same component state; writes are rolled back.
 */

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Wirechat\Wirechat\Livewire\Chats\Chats;
use Wirechat\Wirechat\Support\Enums\UnreadIndicatorType;
use Wirechat\Wirechat\Tests\Support\ConversationListFixtures;
use Wirechat\Wirechat\Tests\Support\LivewireProbe;
use Wirechat\Wirechat\Tests\Support\PerformanceFixtures;
use Wirechat\Wirechat\Tests\Support\QueryProbe;
use Wirechat\Wirechat\Tests\TestCase;

use function Livewire\on;

uses(TestCase::class);

const CONVLIST_SOURCES = [
    'app/Livewire/Chats/Chats.php',
    'app/Livewire/Concerns/InspectsRequest.php',
    'app/Models/Conversation.php',
    'app/Queries/UnreadMessages.php',
    'app/Queries/ParticipantSearch.php',
    'app/View/Composers/ConversationList.php',
    'app/View/Composers/ChatsHeader.php',
    'app/Panel/Concerns/HasConversationsQuery.php',
    'resources/views/livewire/chats/chats.blade.php',
    'resources/views/livewire/chats/partials/results.blade.php',
    'resources/views/livewire/chats/partials/list.blade.php',
    'resources/views/livewire/chats/partials/message-body.blade.php',
    'resources/views/livewire/chats/partials/load-more-button.blade.php',
    'resources/views/livewire/chats/partials/header.blade.php',
    'tests/Support/ConversationListFixtures.php',
    'tests/Support/LivewireProbe.php',
    'tests/Support/QueryProbe.php',
    'tests/Performance/ConversationListDepthTest.php',
];

function convListHashes(): array
{
    $root = dirname(__DIR__, 2);

    return array_combine(CONVLIST_SOURCES, array_map(
        fn (string $file) => is_file("$root/$file") ? hash_file('sha256', "$root/$file") : null,
        CONVLIST_SOURCES
    ));
}

function convListStats(array $values): array
{
    sort($values);
    $middle = intdiv(count($values), 2);
    $median = count($values) % 2 ? $values[$middle] : ($values[$middle - 1] + $values[$middle]) / 2;

    return ['median' => round($median, 2), 'min' => round($values[0], 2), 'max' => round(end($values), 2)];
}

function convListActor(User $me): void
{
    test()->actingAs(User::query()->findOrFail($me->getKey()));
}

function convListMount(User $me): Testable
{
    session()->flush();
    convListActor($me);

    return Livewire::test(Chats::class);
}

/** Time before, inside and after the list's own render (full or island). */
function convListPhases(Closure $request): array
{
    $marks = [];
    $hook = function ($component) use (&$marks) {
        if (! $component instanceof Chats) {
            return null;
        }
        $marks['render_start'] = hrtime(true);

        return function () use (&$marks) {
            $marks['render_end'] = hrtime(true);
        };
    };
    $off = [on('render', $hook), on('renderIsland', $hook)];
    try {
        $start = hrtime(true);
        $request();
        $end = hrtime(true);
    } finally {
        foreach ($off as $unsubscribe) {
            $unsubscribe();
        }
    }
    if (! isset($marks['render_end'])) {
        return [];
    }

    return [
        'before_render_ms' => ($marks['render_start'] - $start) / 1e6,
        'render_ms' => ($marks['render_end'] - $marks['render_start']) / 1e6,
        'after_render_ms' => ($end - $marks['render_end']) / 1e6,
    ];
}

/**
 * @param  Closure(): ?Testable  $prepare  the state for one sample, not measured
 * @param  Closure(?Testable): Testable  $act  the measured request
 */
function convListMeasure(User $me, Closure $prepare, Closure $act, Closure $check, ?Closure $write = null): array
{
    $runs = max(1, (int) (getenv('WIRECHAT_LIST_DEPTH_RUNS') ?: 5));
    $probe = app(LivewireProbe::class);
    $queries = app(QueryProbe::class);
    $sample = function (Closure $measure) use ($me, $prepare, $act, $write) {
        $state = $prepare();
        DB::beginTransaction();
        try {
            $write && $write();
            session()->flush();
            convListActor($me);

            return $measure(fn () => $act($state));
        } finally {
            DB::rollBack();
        }
    };

    $timed = [];
    $last = [];
    foreach (range(0, $runs) as $run) {
        [$result, $metrics] = $sample(fn (Closure $request) => $probe->measure($request));
        $result->assertStatus(200)->assertHasNoErrors();
        $check($result, $metrics);
        if ($run > 0) {
            $timed[] = $metrics;
            $last = [
                'conversation_ids' => count($result->get('conversationIds')),
                'conversation_ids_json_bytes' => strlen(json_encode($result->get('conversationIds'))),
            ];
        }
    }

    $phases = [];
    foreach (range(1, $runs) as $run) {
        $phases[] = $sample(fn (Closure $request) => convListPhases($request));
    }
    $phases = $phases[0] === [] ? null : array_combine(array_keys($phases[0]), array_map(
        fn (string $key) => convListStats(array_column($phases, $key)),
        array_keys($phases[0])
    ));

    [, $diagnostic] = $sample(fn (Closure $request) => $queries->measure($request, profile: true));
    $statements = array_map(fn (array $s) => [
        'origin' => $s['origin'],
        'phase' => $s['phase'],
        'bindings' => $s['bindings'],
        // Bound values plus integer keys that eager loads write into the SQL.
        'values' => substr_count($s['sql'], '?'),
        'rows' => $s['rows'],
        'sql_length' => strlen($s['sql']),
        'sql' => mb_strimwidth($s['sql'], 0, 400, '...'),
        'plan' => $s['plan'],
    ], $diagnostic['statements']);

    $one = $timed[0];
    $hydration = array_map(fn (array $model) => $model['count'], $diagnostic['hydration']);

    return [
        'queries' => $one['queries'],
        'duplicate_queries' => $one['duplicate_queries'],
        'bindings' => array_sum(array_column($statements, 'bindings')),
        'values_in_sql' => array_sum(array_column($statements, 'values')),
        'rows' => $diagnostic['rows'],
        'models' => $one['models'],
        'models_by_class' => $hydration,
        'ms' => convListStats(array_column($timed, 'ms')),
        'sql_ms' => convListStats(array_column($timed, 'sql_ms')),
        'php_ms' => convListStats(array_map(fn ($m) => $m['ms'] - $m['sql_ms'], $timed)),
        'peak_kb' => convListStats(array_column($timed, 'peak_kb')),
        'snapshot_bytes' => $one['snapshot'],
        'island_memo_bytes' => $one['island_memo'],
        'root_html_bytes' => $one['root_html'],
        'fragment_html_bytes' => $one['fragment_html'],
        'response_bytes' => $one['response'],
        'root_renders' => $one['root_renders'],
        'fragment_count' => $one['fragment_count'],
        'phases' => $phases,
        'raw_ms' => array_column($timed, 'ms'),
        'raw_sql_ms' => array_column($timed, 'sql_ms'),
        'statements' => $statements,
    ] + $last;
}

/** The ID query and the model loading of one refresh, outside Livewire's request cycle. */
function convListStages(User $me, int $depth): array
{
    $probe = app(QueryProbe::class);
    $runs = max(1, (int) (getenv('WIRECHAT_LIST_DEPTH_RUNS') ?: 5));
    $samples = ['ids' => [], 'models' => []];
    foreach (range(0, $runs) as $run) {
        convListActor($me);
        $component = new Chats;
        $component->initializePanel(testPanelProvider()->getId());
        $load = Closure::bind(function () use ($depth) {
            $this->reloadDepth = $depth;
            $this->loadConversationIds();
        }, $component, Chats::class);
        [, $ids] = $probe->measure($load);
        [, $models] = $probe->measure(fn () => $component->conversations());
        if ($run > 0) {
            $samples['ids'][] = $ids;
            $samples['models'][] = $models;
        }
    }

    return array_map(fn (array $stage) => [
        'queries' => $stage[0]['queries'],
        'models' => $stage[0]['models'],
        'ms' => convListStats(array_column($stage, 'ms')),
        'sql_ms' => convListStats(array_column($stage, 'sql_ms')),
    ], $samples);
}

/** Grow one real component with loadMore, yielding it at each wanted depth. */
function convListDepths(User $me, int $total, array $depths): Generator
{
    $list = convListMount($me);
    foreach ($depths as $depth) {
        while (count($list->get('conversationIds')) < min($depth, $total)) {
            convListActor($me);
            $before = count($list->get('conversationIds'));
            $list->call('loadMore');
            expect(count($list->get('conversationIds')))->toBeGreaterThan($before);
        }
        expect($list->get('conversationIds'))->toHaveCount(min($depth, $total));

        yield $depth => clone $list;
    }
}

it('measures the conversation list by depth', function (int $total, array $depths) {
    $out = getenv('WIRECHAT_LIST_DEPTH_OUT');
    PerformanceFixtures::guard();
    $isolation = [
        'env' => app()->environment(),
        'database' => DB::connection()->getDatabaseName(),
        'cache' => config('cache.default'),
        'session' => config('session.driver'),
        'storage_path' => storage_path(),
        'view_compiled' => config('view.compiled'),
    ];
    expect($isolation['env'])->toBe('testing')
        ->and($isolation['database'])->toBe(':memory:')
        ->and($isolation['session'])->toBe('array')
        ->and($isolation['cache'])->toBe('array')
        ->and($isolation['storage_path'])->not->toContain('/vendor/')
        ->and($isolation['view_compiled'])->not->toContain('/vendor/');

    $hashes = convListHashes();
    Queue::fake();
    $this->travelTo('2026-06-30 12:00:00');
    $panel = testPanelProvider()->chatsSearch()->messageRequests();
    $me = User::factory()->create(['id' => 1, 'name' => 'Viewer']);
    ConversationListFixtures::seed($me, $total);

    $results = ['open' => null, 'depths' => [], 'custom_order' => []];
    $full = fn (int $expected) => function ($result, $metrics) use ($expected) {
        expect($metrics['root_renders'])->toBe(1)->and($result->get('conversationIds'))->toHaveCount($expected);
    };
    $island = function (?int $expected = null) {
        return function ($result, $metrics) use ($expected) {
            expect($metrics['root_renders'])->toBe(0)->and($metrics['fragment_count'])->toBe(1);
            if ($expected !== null) {
                expect($result->get('conversationIds'))->toHaveCount($expected);
            }
        };
    };

    $results['open'] = convListMeasure(
        $me,
        fn () => null,
        fn () => Livewire::test(Chats::class),
        fn ($result) => expect($result->get('conversationIds'))->toHaveCount(min(10, $total))
    );

    foreach (convListDepths($me, $total, $depths) as $depth => $state) {
        $loaded = count($state->get('conversationIds'));
        $prepare = fn () => clone $state;
        $entry = ['loaded' => $loaded];

        $entry['load_more'] = $total > $loaded
            ? convListMeasure($me, $prepare, fn ($c) => $c->call('loadMore'), $island(min($loaded + 10, $total)))
            : null;

        // A chat below the loaded range, if any, receives a message and moves to the top.
        $target = $total > $loaded ? 1 : (int) last($state->get('conversationIds'));
        $write = fn () => ConversationListFixtures::incoming($me, $target);
        $incoming = function ($result, $metrics) use ($full, $loaded, $target) {
            $full($loaded)($result, $metrics);
            expect((int) $result->get('conversationIds')[0])->toBe($target);
        };
        $event = fn ($c) => $c->call('refreshComponent', ['is_request' => false]);
        $entry['incoming_event'] = convListMeasure($me, $prepare, $event, $incoming, $write);
        $entry['depth_refresh'] = convListMeasure($me, $prepare, fn ($c) => $c->dispatch('refresh'), $full($loaded));
        $entry['rerender_only'] = convListMeasure($me, $prepare, fn ($c) => $c->call('$refresh'), $full($loaded));
        $entry['hard_refresh'] = convListMeasure($me, $prepare, fn ($c) => $c->dispatch('hardRefresh'), $full(min(10, $total)));
        $entry['stages'] = convListStages($me, $loaded);

        if ($depth === $depths[0] || $depth === last($depths)) {
            $commit = fn (string $term) => fn ($c) => $c->update(
                [['method' => '$commit', 'params' => [], 'metadata' => ['type' => 'model.live']]],
                ['search' => $term]
            );
            $entry['search_common'] = convListMeasure($me, $prepare, $commit('Peer'), $island(min(10, $total)));
            $entry['search_rare'] = convListMeasure($me, $prepare, $commit('n7x'), $island(1));
        }

        // The same event without the unread column, and with counts instead of dots.
        foreach (['off' => [false, UnreadIndicatorType::Dot], 'count' => [true, UnreadIndicatorType::Count]] as $name => [$enabled, $type]) {
            $panel->unreadIndicator($enabled, $type);
            $entry["incoming_event_unread_$name"] = convListMeasure($me, $prepare, $event, $incoming, $write);
        }
        $panel->unreadIndicator(true, UnreadIndicatorType::Dot);

        $results['depths'][$depth] = $entry;
    }

    // A panel order the time cursor cannot represent: loadMore excludes every known id.
    $panel->modifyConversationsQuery(fn ($query) => $query->orderBy($query->qualifyColumn('type')));
    foreach (convListDepths($me, $total, $depths) as $depth => $state) {
        $loaded = count($state->get('conversationIds'));
        $prepare = fn () => clone $state;
        $results['custom_order'][$depth] = [
            'loaded' => $loaded,
            'load_more' => $total > $loaded
                ? convListMeasure($me, $prepare, fn ($c) => $c->call('loadMore'), $island(min($loaded + 10, $total)))
                : null,
            'depth_refresh' => convListMeasure($me, $prepare, fn ($c) => $c->dispatch('refresh'), $full($loaded)),
        ];
    }
    $panel->modifyConversationsQuery(null);

    $after = convListHashes();
    $root = dirname(__DIR__, 2);
    is_dir($out) || mkdir($out, 0755, true);
    file_put_contents("$out/total-$total.json", json_encode([
        'meta' => [
            'total' => $total,
            'depths' => $depths,
            'runs' => max(1, (int) (getenv('WIRECHAT_LIST_DEPTH_RUNS') ?: 5)),
            'measured_at' => date(DATE_ATOM),
            'git_head' => trim((string) shell_exec('git -C '.escapeshellarg($root).' rev-parse HEAD')),
            'git_dirty' => array_filter(explode("\n", (string) shell_exec('git -C '.escapeshellarg($root).' status --porcelain -- app resources'))),
            'sha256' => $hashes,
            'sources_changed_during_run' => array_keys(array_diff_assoc($after, $hashes)),
            'php' => PHP_VERSION,
            'sqlite' => DB::scalar('select sqlite_version()'),
            'load_average' => sys_getloadavg(),
            'isolation' => $isolation,
            'fixture' => ConversationListFixtures::SHAPE,
            'panel' => 'test panel; chatsSearch, messageRequests, unread dot unless named; broadcasting default',
        ],
        'results' => $results,
    ], JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR)."\n");
})->with([
    'total 10' => [10, [10]],
    'total 100' => [100, [10, 50, 100]],
    'total 1000' => [1000, [10, 50, 100, 250, 500]],
    'total 5000' => [5000, [10]],
    'total 10000' => [10000, [10, 500]],
])->skip(! getenv('WIRECHAT_LIST_DEPTH_OUT'), 'Set WIRECHAT_LIST_DEPTH_OUT to measure.');
