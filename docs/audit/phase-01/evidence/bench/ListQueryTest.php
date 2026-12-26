<?php

/**
 * Audit evidence (Phase 01): the chat-list id query (Chats::loadConversationIds) alone,
 * 30 executions on a disposable SQLite file, without and with ANALYZE. The minimum is
 * the least load-sensitive number.
 *   : > bench.sqlite; BENCH_PROFILE=NARROW|WIDE BENCH_DB=... BENCH_OUT=listquery.jsonl \
 *   vendor/bin/pest tests/Bench/ListQueryTest.php
 */

require_once __DIR__.'/ProfileSupport.php';

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Wirechat\Wirechat\Livewire\Chats\Chats;

uses(BenchCase::class);

it('times the chat list id query', function () {
    benchBoot();
    $profile = getenv('BENCH_PROFILE') ?: 'NARROW';
    [$conversations, $messages] = PROFILES[$profile];
    expect(getenv('BENCH_DB'))->not->toBeFalse();
    DB::beginTransaction();
    $data = benchSeedProfile($conversations, $messages);
    DB::commit();
    test()->actingAs(User::findOrFail($data['me']->id));

    $query = null;
    DB::listen(function ($q) use (&$query): void {
        if ($query === null && str_starts_with($q->sql, 'select "wirechat_conversations"."id", "wirechat_conversations"."updated_at"')) {
            $query = $q;
        }
    });
    Livewire::test(Chats::class);
    expect($query)->not->toBeNull();

    foreach (['no_statistics', 'analyzed'] as $variant) {
        if ($variant === 'analyzed') {
            DB::statement('ANALYZE');
        }
        $ms = [];
        foreach (range(1, 30) as $i) {
            $started = hrtime(true);
            DB::select($query->sql, $query->bindings);
            $ms[] = (hrtime(true) - $started) / 1e6;
        }
        sort($ms);
        benchWrite("listquery-{$profile}-{$variant}", ['profile' => $profile, 'variant' => $variant, 'conversations' => $conversations,
            'user_conversations' => $data['mine'], 'messages' => DB::table('wirechat_messages')->count(), 'main_history' => $data['history'],
            'min_ms' => round($ms[0], 2), 'median_ms' => round(($ms[14] + $ms[15]) / 2, 2), 'max_ms' => round($ms[29], 2),
            'plan' => array_column(DB::select('EXPLAIN QUERY PLAN '.$query->sql, $query->bindings), 'detail')]);
    }
});
