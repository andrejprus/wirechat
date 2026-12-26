<?php

use App\Models\User;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Foundation\Http\Events\RequestHandled;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Queue;
use Livewire\Livewire;
use Wirechat\Wirechat\Facades\Wirechat;
use Wirechat\Wirechat\Livewire\Chat\Chat;
use Wirechat\Wirechat\Queries\MessageHistory;
use Wirechat\Wirechat\Tests\Fixtures\History\StudyChat;
use Wirechat\Wirechat\Tests\Fixtures\History\StudyData;
use Wirechat\Wirechat\Tests\Support\PerformanceFixtures;
use Wirechat\Wirechat\Tests\TestCase;

use function Livewire\on;

uses(TestCase::class);

it('compares server windows with whole and incremental Blade output', function (int $size) {
    PerformanceFixtures::guard();
    Queue::fake();
    fake()->seed(108);
    $this->travelTo('2026-12-01 12:00:00');
    $this->actingAs($me = User::factory()->create());
    $room = $me->createGroup('History study');
    $peer = $room->addParticipant(User::factory()->create());
    StudyData::seed($room, $peer, $size);
    $table = Wirechat::messageModelTable();
    expect(DB::table($table)->count())->toBe($size);
    $out = getenv('WIRECHAT_HISTORY_SERVER_OUT');
    $paired = $out && getenv('WIRECHAT_HISTORY_PAIRED') === '1';
    if ($paired) {
        DB::statement('ANALYZE');
    }
    $save = static function (array $row) use ($out, $size) {
        if ($out) {
            file_put_contents($out, json_encode(['size' => $size] + $row, JSON_THROW_ON_ERROR)."\n", FILE_APPEND | LOCK_EX);
        }
    };
    $middle = intdiv($size, 2);
    $target = $room->messages()->findOrFail($middle);
    $history = new MessageHistory($room);
    foreach (['older', 'newer'] as $side) {
        $query = $side === 'older'
            ? $history->before($target->created_at, $target->id)->orderByDesc('created_at')->orderByDesc('id')
            : $history->after($target->created_at, $target->id)->orderBy('created_at')->orderBy('id');
        $query->limit(21);
        $plan = array_column(DB::select('EXPLAIN QUERY PLAN '.$query->toSql(), $query->getBindings()), 'detail');
        expect($query->toSql())->not->toContain(' offset ');
        $save(['action' => 'plan', 'side' => $side, 'detail' => $plan]);
    }

    $sample = null;
    DB::listen(static function (QueryExecuted $event) use (&$sample, $table) {
        if ($sample !== null) {
            $sample['queries']++;
            $sample['sql_ms'] += $event->time;
            if (str_starts_with($event->sql, 'select count(') && str_contains($event->sql, $table)) {
                $sample['count_ms'] += $event->time;
            }
        }
    });
    Event::listen('eloquent.retrieved: *', static function () use (&$sample) {
        if ($sample !== null) {
            $sample['models']++;
        }
    });
    Event::listen(RequestHandled::class, static function (RequestHandled $event) use (&$sample, &$start, &$before) {
        if ($sample !== null) {
            $sample['request_ms'] = round((hrtime(true) - $start) / 1e6, 3);
            $sample['peak_bytes'] = memory_get_peak_usage() - $before;
            $sample['response_bytes'] = strlen($event->response->getContent());
        }
    });
    $off = on('render', static function ($component) use (&$sample) {
        if ($sample !== null && $component instanceof Chat) {
            $begin = hrtime(true);

            return static function () use (&$sample, $begin) {
                $sample['render_ms'] = round((hrtime(true) - $begin) / 1e6, 3);
            };
        }
    });
    $measure = static function (Closure $operation, array $meta) use (&$sample, &$start, &$before, $save) {
        gc_collect_cycles();
        $sample = $meta + ['queries' => 0, 'models' => 0, 'sql_ms' => 0, 'count_ms' => 0];
        memory_reset_peak_usage();
        $before = memory_get_usage();
        $start = hrtime(true);
        $chat = $operation();
        $row = $sample;
        $sample = null;
        $chat->assertOk()->assertHasNoErrors();
        $keys = $chat->get('loadedMessages')->collapse()->pluck('id')->all();
        preg_match_all('/data-message-id="(\d+)"/', $chat->html(), $matches);
        $rendered = array_map('intval', $matches[1]);
        $row['sql_ms'] = round($row['sql_ms'], 3);
        $row['count_ms'] = round($row['count_ms'], 3);
        $row['snapshot_bytes'] = strlen(json_encode($chat->snapshot, JSON_THROW_ON_ERROR));
        $row['retained'] = count($keys);
        $row['rendered'] = count($rendered);
        $row['first'] = $keys[0];
        $row['last'] = end($keys);
        $expected = $keys;
        if ($meta['mode'] === 'patch' && in_array($meta['action'], ['loadOlder', 'loadNewer'], true)) {
            $front = $meta['action'] === 'loadOlder' ? $meta['chunk'] + 2 : 2;
            $back = $meta['chunk'] + 4 - $front;
            $expected = [...array_slice($keys, 0, $front), ...array_slice($keys, -$back)];
        }
        expect($keys)->toBe(range($row['first'], $row['last']))
            ->and($rendered)->toBe($expected)
            ->and($row['retained'])->toBeLessThanOrEqual($meta['limit'])
            ->and($row['render_ms'])->toBeGreaterThan(0)
            ->and($row['peak_bytes'])->toBeGreaterThan(0);
        $save($row);

        return $chat;
    };

    try {
        $make = static fn () => Livewire::test(Chat::class, ['conversation' => $room->id]);
        $make()->assertOk(); // Compile the actual package views before timing.
        $base = ['mode' => 'shipping', 'chunk' => 10, 'limit' => 50];
        foreach (range(1, $out ? 3 : 1) as $run) {
            $chat = $measure($make, $base + ['action' => 'mount', 'run' => $run]);
            $measure(fn () => $chat->call('resyncConversation'), $base + ['action' => 'resync', 'run' => $run]);
        }

        $pairs = match (true) {
            $paired => [[10, 90], [20, 60], [20, 90], [30, 90]],
            (bool) $out => [[10, 60], [20, 60], [10, 90], [20, 90], [30, 90], [20, 150], [30, 150]],
            default => [[20, 60]],
        };
        $cases = [$base];
        foreach ($pairs as $i => [$chunk, $limit]) {
            foreach ($i % 2 ? ['patch', 'full'] : ['full', 'patch'] as $mode) {
                $cases[] = compact('mode', 'chunk', 'limit');
            }
        }
        $turn = static function ($chat, array $case, int $run) use ($measure) {
            $original = $chat->get('loadedMessages')->collapse()->pluck('id')->all();
            foreach (['loadOlder', 'loadNewer'] as $action) {
                $first = $chat->get('olderId') + ($action === 'loadOlder' ? -$case['chunk'] : $case['chunk']);
                $measure(fn () => $chat->call($action), $case + compact('action', 'run'))
                    ->assertSet('olderId', $first)->assertSet('newerId', $first + $case['limit'] - 1);
            }
            expect($chat->get('loadedMessages')->collapse()->pluck('id')->all())->toBe($original);
        };
        $sessions = [];
        foreach ($cases as $case) {
            ['mode' => $mode, 'chunk' => $chunk, 'limit' => $limit] = $case;
            // Prepare a full window in the middle via the actual cursor methods.
            $ready = on('dehydrate', static function ($component) use ($middle, $limit) {
                if ($component instanceof Chat) {
                    $component->jumpToMessage($middle);
                    while (($count = $component->loadedMessages->collapse()->count()) < $limit) {
                        $cursor = $component->olderId;
                        $component->loadOlder();
                        expect($component->olderId)->toBeLessThan($cursor)
                            ->and($component->loadedMessages->collapse()->count())->toBeGreaterThan($count);
                    }
                }
            });
            try {
                $chat = $mode === 'shipping' ? $make() : Livewire::test(StudyChat::class, [
                    'conversation' => $room->id, 'chunk' => $chunk,
                    'historyLimit' => $limit, 'pagePatch' => $mode === 'patch',
                ]);
            } finally {
                $ready();
            }
            $chat->assertOk()->assertSet('chunk', $chunk)->assertSet('canLoadOlder', true)->assertSet('canLoadNewer', true);
            expect($chat->get('loadedMessages')->collapse())->toHaveCount($limit);
            $chat->call('loadOlder')->call('loadNewer')->assertOk(); // Warm both paths.
            if ($paired) {
                $sessions[] = [$chat, $case];
            } else {
                foreach (range(1, $out ? 3 : 1) as $run) {
                    $turn($chat, $case, $run);
                }
            }
        }
        // Interleave the finalists so changes in host load affect both modes.
        if ($paired) {
            foreach (range(1, 5) as $run) {
                foreach ($run % 2 ? $sessions : array_reverse($sessions) as [$chat, $case]) {
                    $turn($chat, $case, $run);
                }
            }
        }
    } finally {
        $off();
    }
})->with(fn () => getenv('WIRECHAT_HISTORY_SERVER_OUT') ? [100000, 1000000] : [1000]);
