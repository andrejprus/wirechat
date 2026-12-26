<?php

use App\Models\User;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Livewire\Livewire;
use Wirechat\Wirechat\Facades\Wirechat;
use Wirechat\Wirechat\Livewire\Chat\Group\Members\PastMembers;
use Wirechat\Wirechat\Livewire\Chats\Chats;
use Wirechat\Wirechat\Tests\Support\PerformanceFixtures;
use Wirechat\Wirechat\Tests\TestCase;

uses(TestCase::class);

/** Capture the two real list statements and keep all bindings within this process. */
function listQueriesFor(User $viewer): array
{
    test()->actingAs($viewer);
    $component = new Chats;
    $component->initializePanel(testPanelProvider()->getId());
    $queries = [];
    $listening = true;
    DB::listen(function (QueryExecuted $query) use (&$queries, &$listening) {
        if ($listening && count($queries) < 2 && str_starts_with($query->sql, 'select')) {
            $queries[] = $query;
        }
    });
    $ids = $component->conversations()->modelKeys();
    $listening = false;
    expect($queries)->toHaveCount(2);

    return [$ids, ...$queries];
}

function listQueryCost(QueryExecuted $query, array $ids, bool $ordered): array
{
    $plan = array_column(DB::select('explain query plan '.$query->sql, $query->bindings), 'detail');
    $times = [];
    foreach (range(0, 7) as $run) {
        $start = hrtime(true);
        $rows = DB::select($query->sql, $query->bindings);
        $elapsed = round((hrtime(true) - $start) / 1e6, 3);
        if ($run > 0) {
            $times[] = $elapsed;
        }
        $keys = array_column($rows, 'id');
        if ($ordered) {
            expect(array_slice($keys, 0, 10))->toBe($ids);
        } else {
            expect($keys)->toEqualCanonicalizing($ids);
        }
    }
    sort($times);

    return ['queries' => 1, 'ids_checked' => count($ids), 'ms' => $times, 'median_ms' => $times[3], 'plan' => $plan];
}

/** Only for generated, connection-local fixtures. Includes the planner's page allocation. */
function experimentalIndex(Closure $build): array
{
    PerformanceFixtures::guard();
    $allocated = fn () => DB::scalar('pragma page_count') - DB::scalar('pragma freelist_count');
    $before = $allocated();
    $start = hrtime(true);
    $build();
    $result = [
        'build_ms' => round((hrtime(true) - $start) / 1e6, 3),
        'additional_page_bytes' => ($allocated() - $before) * DB::scalar('pragma page_size'),
    ];
    DB::statement('analyze');

    return $result;
}

it('compares sparse and dense memberships on the same roster before and after a disposable index', function () {
    PerformanceFixtures::guard();
    $this->travelTo(now()->startOfSecond());
    $viewer = User::factory()->create();
    $other = User::factory()->create(['id' => 1000001]);
    PerformanceFixtures::dialogs($viewer, 10);
    $results = [];
    foreach ([100, 1000, 10000] as $n) {
        PerformanceFixtures::dialogs($other, $n);
        [$few, $sparse, $check] = listQueriesFor($viewer);
        [$many, $dense, $recheck] = listQueriesFor($other);
        expect($few)->toBe(range(10, 1))->and($many)->toBe(range($n, $n - 9));
        $read = fn () => [
            'sparse' => listQueryCost($sparse, $few, true), 'dense' => listQueryCost($dense, $many, true),
            'sparse_page' => listQueryCost($check, $few, false), 'dense_page' => listQueryCost($recheck, $many, false),
        ];
        $results["$n default"] = $read();
    }
    DB::statement('analyze');
    $results['10000 analyzed'] = $read();

    // A hypothesis for Phase 07. This connection and the index die with the test.
    $results['index'] = experimentalIndex(fn () => Schema::table(Wirechat::conversationModelTable(), function (Blueprint $table) {
        $table->index(['updated_at', 'created_at', 'id'], 'experimental_list_order');
    }));
    $results['10000 order index'] = $read();
    $results['membership index'] = experimentalIndex(fn () => Schema::table(Wirechat::participantModelTable(), function (Blueprint $table) {
        $table->index(['participantable_id', 'participantable_type', 'exited_at', 'conversation_id'], 'experimental_membership');
    }));
    $results['10000 both indexes'] = $read();
    if ($out = getenv('WIRECHAT_LIST_OUT')) {
        file_put_contents($out, json_encode($results, JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR)."\n");
    }
});

it('checks the former member order index against two history densities', function (int $past) {
    PerformanceFixtures::guard();
    $this->travelTo(now()->startOfSecond());
    $viewer = User::factory()->create();
    $this->actingAs($viewer);
    $chat = $viewer->createGroup('Membership');
    PerformanceFixtures::members($chat, 1000);
    $chat->participants()->whereBetween('id', [2, $past + 1])->update(['exited_at' => now()]);
    DB::statement('analyze');
    $query = null;
    DB::listen(function (QueryExecuted $statement) use (&$query) {
        if (! $query && str_contains($statement->sql, 'order by "updated_at" desc, "id" asc')) {
            $query = $statement;
        }
    });
    $dialog = Livewire::test(PastMembers::class, ['conversation' => $chat]);
    $ids = $dialog->get('pastMembers')->modelKeys();
    expect($ids)->toBe(range(2, 11))->and($query)->toBeInstanceOf(QueryExecuted::class);
    $result['analyzed'] = listQueryCost($query, $ids, true);
    $result['index'] = experimentalIndex(function () {
        $table = DB::connection()->getQueryGrammar()->wrapTable(Wirechat::participantModelTable());
        DB::statement("create index experimental_former on {$table} (conversation_id, updated_at desc, id asc)");
    });
    $result['ordered'] = listQueryCost($query, $ids, true);
    if ($out = getenv('WIRECHAT_LIST_OUT')) {
        $data = is_file($out) ? json_decode(file_get_contents($out), true, flags: JSON_THROW_ON_ERROR) : [];
        $data["$past former of 1000"] = $result;
        file_put_contents($out, json_encode($data, JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR)."\n");
    }
})->with([10, 900]);
