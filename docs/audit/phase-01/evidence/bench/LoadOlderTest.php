<?php

/**
 * Audit evidence (Phase 01): the real loadOlder() path, 10 messages per click,
 * from the initial window up to BENCH_UPTO (default 250). One run per step:
 * counters are exact, timings are single samples.
 *   BENCH_OUT=loadolder.jsonl vendor/bin/pest tests/Bench/LoadOlderTest.php
 */

require_once __DIR__.'/SweepSupport.php';

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Wirechat\Wirechat\Livewire\Chat\Chat;

uses(BenchCase::class);

it('grows the window', function () {
    benchBoot();
    DB::beginTransaction();
    $data = benchSeedChat(1100, 20);
    DB::commit();
    $upto = (int) (getenv('BENCH_UPTO') ?: 250);
    $me = $data['me'];
    test()->actingAs(User::findOrFail($me->id));
    $t = Livewire::test(Chat::class, ['conversation' => $data['conversation']->id]);
    $cumulative = benchSizes($t)['response_bytes'];
    $requests = 0;

    for ($loaded = 20; $loaded <= $upto; $loaded += 10) {
        $before = benchSnapshot($t);
        $run = benchRun($me, fn () => $t->call('loadOlder'));
        expect(collect($t->get('loadedMessages'))->flatten(1)->count())->toBe($loaded);
        $sizes = benchSizes($t);
        $cumulative += $sizes['response_bytes'];
        $requests += benchRequestBytes($before, 'loadOlder');
        unset($run['result']);
        benchWrite("loadOlder-{$loaded}", ['loaded' => $loaded] + $run + $sizes
            + ['request_bytes' => benchRequestBytes($before, 'loadOlder'), 'cumulative_response_bytes' => $cumulative, 'cumulative_request_bytes' => $requests]);
    }
});
