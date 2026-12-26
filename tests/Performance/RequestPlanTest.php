<?php

use App\Models\User;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Wirechat\Wirechat\Enums\MessageRequestStatus;
use Wirechat\Wirechat\Facades\Wirechat;
use Wirechat\Wirechat\Livewire\Chats\Chats;
use Wirechat\Wirechat\Support\InviteLookups;
use Wirechat\Wirechat\Tests\Support\PerformanceFixtures;
use Wirechat\Wirechat\Tests\TestCase;

uses(TestCase::class);

/** Capture only the first matching statement. Discard its bindings after the experiment. */
function profileLookup(string $table, Closure $operation): QueryExecuted
{
    $query = null;
    DB::listen(function (QueryExecuted $event) use (&$query, $table) {
        if (! $query && str_starts_with($event->sql, 'select ') && str_contains($event->sql, '"'.$table.'"')) {
            $query = $event;
        }
    });
    $operation();
    expect($query)->toBeInstanceOf(QueryExecuted::class);

    return $query;
}

function readLookupCost(QueryExecuted $query, Closure $check): array
{
    $plan = array_column(DB::select('explain query plan '.$query->sql, $query->bindings), 'detail');
    $times = [];
    foreach (range(0, 7) as $run) {
        $started = hrtime(true);
        $rows = DB::select($query->sql, $query->bindings);
        $ms = round((hrtime(true) - $started) / 1e6, 3);
        if ($run !== 0) {
            $times[] = $ms;
        }
        $check($rows);
    }
    sort($times);

    return ['median_ms' => $times[3], 'ms' => $times, 'plan' => $plan];
}

function saveLookupCost(string $case, array $data): void
{
    if ($out = getenv('WIRECHAT_LOOKUP_OUT')) {
        $results = is_file($out) ? json_decode(file_get_contents($out), true, flags: JSON_THROW_ON_ERROR) : [];
        $results[$case] = $data;
        file_put_contents($out, json_encode($results, JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR)."\n");
    }
}

it('measures a sparse actor among pending requests before and after planner statistics', function () {
    PerformanceFixtures::guard();
    $viewer = User::factory()->create();
    $this->actingAs($viewer);
    testPanelProvider()->messageRequests();
    $list = new Chats;
    $list->initializePanel(testPanelProvider()->getId());
    $table = Wirechat::messageRequestModelTable();
    $results = [];
    $start = 1;
    foreach ([100, 1000, 10000] as $n) {
        PerformanceFixtures::dialogs($viewer, $n);
        $requests = [];
        for ($i = $start; $i <= $n; $i++) {
            $requests[] = [
                'conversation_id' => $i,
                'sender_id' => $i <= 5 ? $viewer->id : $i,
                'sender_type' => $viewer->getMorphClass(),
                'recipient_id' => $i > 5 && $i <= 10 ? $viewer->id : $i + 1,
                'recipient_type' => $viewer->getMorphClass(),
                'status' => MessageRequestStatus::PENDING->value,
            ];
        }
        foreach (array_chunk($requests, 100) as $batch) {
            DB::table($table)->insert($batch);
        }
        $start = $n + 1;
        $query = profileLookup($table, fn () => expect($list->pendingMessageRequestsCount())->toBe(10));
        $check = fn ($rows) => expect((int) $rows[0]->aggregate)->toBe(10);
        $results[$n] = readLookupCost($query, $check);
    }
    $steps = implode("\n", $results[10000]['plan']);
    expect($steps)->toContain('wmr_sender_status_idx', 'wmr_recipient_status_idx');
    DB::statement('analyze');
    $results['10000 analyzed'] = readLookupCost($query, $check);
    saveLookupCost('pending count', $results);
});

it('measures panel and token lookup selectivity with a disposable composite index', function () {
    PerformanceFixtures::guard();
    $panel = testPanelProvider()->groupInvitations()->registerRoutes(true);
    $me = User::factory()->create();
    $group = $me->createGroup('Batch')->group;
    $table = Wirechat::inviteModelTable();
    $tokens = [];
    for ($batch = 0; $batch < 100; $batch++) {
        $rows = [];
        foreach (range(1, 100) as $n) {
            $rows[] = [
                'panel_id' => $panel->getId(),
                'token' => str_pad((string) ($batch * 100 + $n), 22, 'x'),
                'inviteable_type' => $group->getMorphClass(),
                'inviteable_id' => $group->id,
            ];
        }
        DB::table($table)->insert($rows);
        $tokens[] = $rows[0]['token'];
    }

    $lookups = app(InviteLookups::class);
    $query = profileLookup($table, fn () => $lookups->loadPreviews($panel, $tokens));
    expect($lookups->previews)->toHaveCount(100);
    $check = fn ($rows) => expect(array_column($rows, 'token'))->toEqualCanonicalizing($tokens);
    $result['default'] = readLookupCost($query, $check);
    DB::statement('analyze');
    $result['analyzed'] = readLookupCost($query, $check);
    $before = DB::scalar('pragma page_count');
    $started = hrtime(true);
    Schema::table($table, fn (Blueprint $table) => $table->index(['panel_id', 'token'], 'experimental_panel_token'));
    $result['index'] = [
        'build_ms' => round((hrtime(true) - $started) / 1e6, 3),
        'additional_page_bytes' => (DB::scalar('pragma page_count') - $before) * DB::scalar('pragma page_size'),
    ];
    DB::statement('analyze');
    $result['composite'] = readLookupCost($query, $check);
    saveLookupCost('invite batch', $result);
});
