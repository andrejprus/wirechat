<?php

/**
 * Audit evidence (Phase 01): one (component, N) cell per process.
 *   BENCH_COMPONENT=chat|chats BENCH_N=50 [BENCH_RUNS=5] [BENCH_PER_DAY=20] \
 *   [BENCH_HISTORY=1100] [BENCH_OUT=results.jsonl] vendor/bin/pest tests/Bench/SweepTest.php
 * The window is set directly (bench subclass) instead of clicking loadOlder/loadMore;
 * BENCH_VIA=clicks builds it through the real methods to check they agree.
 */

require_once __DIR__.'/SweepSupport.php';

use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Wirechat\Wirechat\Livewire\Chat\Chat;
use Wirechat\Wirechat\Livewire\Chats\Chats;

uses(BenchCase::class);

class BenchChats extends Chats
{
    public static int $depth = 10;

    public function mount(): void
    {
        parent::mount();
        $this->reloadDepth = self::$depth;
    }
}

it('sweeps', function () {
    benchBoot();
    $component = getenv('BENCH_COMPONENT') ?: 'chat';
    $n = (int) (getenv('BENCH_N') ?: 10);
    $runs = (int) (getenv('BENCH_RUNS') ?: ($n > 250 ? 3 : 5));
    $perDay = (int) (getenv('BENCH_PER_DAY') ?: 20);
    $history = (int) (getenv('BENCH_HISTORY') ?: 1100);
    $clicks = getenv('BENCH_VIA') === 'clicks';

    DB::beginTransaction();
    $data = $component === 'chat' ? benchSeedChat($history, $perDay) : benchSeedChats($n + 20);
    DB::commit();

    $me = $data['me'];
    BenchChats::$depth = $n;
    $mount = function () use ($component, $n, $data, $me, $clicks) {
        test()->actingAs(User::findOrFail($me->id));
        if ($component === 'chat') {
            $t = Livewire::test(Chat::class, ['conversation' => $data['conversation']->id] + ($clicks ? [] : ['chunk' => $n]));
            for ($i = 10; $clicks && $i < $n; $i += 10) {
                $t->call('loadOlder');
            }
        } else {
            $t = Livewire::test($clicks ? Chats::class : BenchChats::class);
            $response = (fn () => $this->lastState->getResponse())->call($t);
            throw_if($response->getStatusCode() !== 200, $response->exception ?? new RuntimeException('mount '.$response->getStatusCode()));
            for ($i = 10; $clicks && $i < $n; $i += 10) {
                $t->call('loadMore');
            }
        }

        return $t;
    };
    $loaded = fn ($t) => $component === 'chat'
        ? collect($t->get('loadedMessages'))->flatten(1)->count()
        : count($t->get('conversationIds'));

    // Warm up compiled views and autoloading; not recorded.
    $mount();

    $samples = ['mount' => [], 'refresh' => [], 'incoming' => []];
    $sizes = [];
    $request = [];

    foreach (range(1, $runs) as $run) {
        $r = benchRun($me, $mount);
        $t = $r['result'];
        $samples['mount'][] = $r;
        expect($loaded($t))->toBe($n);
        if ($run === $runs) {
            $sizes['mount'] = benchSizes($t);
        }

        $before = benchSnapshot($t);
        $r = benchRun($me, fn () => $t->call('$refresh'));
        $samples['refresh'][] = $r;
        if ($run === $runs) {
            $sizes['refresh'] = benchSizes($t);
            $request['refresh'] = benchRequestBytes($before, '$refresh');
        }

        if ($component === 'chat') {
            $id = benchInsert($data['conversation']->id, $data['other']);
            $method = 'appendNewMessage';
            $params = [['message' => ['id' => $id, 'conversation_id' => $data['conversation']->id]]];
        } else {
            // A chat low in the loaded page gets a message and moves to the top.
            $ids = $t->get('conversationIds');
            $target = $ids[intdiv(count($ids), 2)];
            $sender = DB::table('wirechat_participants')->where('conversation_id', $target)->where('participantable_id', '!=', $me->id)->value('id');
            $id = benchInsert($target, $sender);
            Carbon::setTestNow(now()->addSecond());
            DB::table('wirechat_conversations')->where('id', $target)->update(['updated_at' => now()->toDateTimeString()]);
            $method = 'refreshComponent';
            $params = [['message' => ['id' => $id, 'conversation_id' => $target]]];
        }
        $before = benchSnapshot($t);
        $r = benchRun($me, fn () => $t->call($method, ...$params));
        $samples['incoming'][] = $r;
        // Guard against measuring a silently skipped handler.
        if ($component === 'chat') {
            expect($loaded($t))->toBe($n + 1);
            // Keep the next run's window at exactly N.
            DB::table('wirechat_messages')->where('id', $id)->delete();
        } else {
            expect((int) $t->get('conversationIds')[0])->toBe((int) $target);
        }
        if ($run === $runs) {
            $sizes['incoming'] = benchSizes($t);
            $request['incoming'] = benchRequestBytes($before, $method, $params);
        }
    }

    $cell = ['component' => $component, 'n' => $n, 'via' => $clicks ? 'clicks' : 'direct', 'history' => $component === 'chat' ? $history : null,
        'per_day' => $component === 'chat' ? $perDay : null, 'days_loaded' => $component === 'chat' ? (int) ceil($n / $perDay) : null];
    foreach ($samples as $op => $list) {
        $cell[$op] = benchSummary($list) + $sizes[$op] + ['request_bytes' => $request[$op] ?? null];
    }
    benchWrite("{$component}-{$n}".($clicks ? '-clicks' : '').($perDay !== 20 ? "-perday{$perDay}" : ''), $cell);
});
