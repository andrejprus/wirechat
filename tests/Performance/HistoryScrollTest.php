<?php

use App\Models\User;
use Illuminate\Foundation\Http\Events\RequestHandled;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Queue;
use Livewire\Livewire;
use Wirechat\Wirechat\Livewire\Chat\Chat;
use Wirechat\Wirechat\Tests\Support\PerformanceFixtures;
use Wirechat\Wirechat\Tests\TestCase;

use function Livewire\on;

uses(TestCase::class);

it('measures a single history request at a known scroll depth', function (int $pages) {
    PerformanceFixtures::guard();
    Queue::fake();
    fake()->seed(108);
    $this->travelTo('2026-06-30 12:00:00');
    $this->actingAs($viewer = User::factory()->create());
    $room = $viewer->createGroup('History');
    $peer = $room->addParticipant(User::factory()->create());
    $total = 10010;
    PerformanceFixtures::messages($peer, $total);
    $mount = fn () => Livewire::test(Chat::class, ['conversation' => $room->id]);

    // Warm Blade. Walk the actual cursors without intermediate renders,
    // then measure the final request including its Livewire hydration.
    $off = on('dehydrate', static function ($component) use ($pages, $total) {
        if (! $component instanceof Chat) {
            return;
        }
        for ($i = 1; $i < $pages; $i++) {
            $component->loadOlder();
            $first = $total - ($i + 1) * 10 + 1;
            expect($component->loadedMessages->collapse()->pluck('id')->all())
                ->toBe(range($first, min($first + 49, $total)));
        }
    });
    try {
        $chat = $mount()->assertOk();
    } finally {
        $off();
    }
    $chat->assertSet('chunk', 10)->assertSet('olderId', $total - max(1, $pages) * 10 + 1);

    $renders = [];
    $off = on('render', static function ($component) use (&$renders) {
        if ($component instanceof Chat) {
            $start = hrtime(true);

            return static function () use (&$renders, $start) {
                $renders[] = round((hrtime(true) - $start) / 1e6, 3);
            };
        }
    });
    $responses = [];
    Event::listen(RequestHandled::class, static function (RequestHandled $event) use (&$responses, &$start, &$before) {
        $responses[] = [
            'server_ms' => round((hrtime(true) - $start) / 1e6, 3),
            'peak_bytes' => memory_get_peak_usage() - $before,
            'response_bytes' => strlen($event->response->getContent()),
        ];
    });

    gc_collect_cycles();
    memory_reset_peak_usage();
    $before = memory_get_usage();
    $start = hrtime(true);
    try {
        $chat = $pages === 0 ? $mount() : $chat->call('loadOlder');
    } finally {
        $off();
    }
    $first = $total - ($pages + 1) * 10 + 1;
    $ids = $chat->get('loadedMessages')->collapse()->pluck('id')->all();
    $last = min($first + 49, $total);
    $chat->assertOk()->assertHasNoErrors()->assertSet('chunk', 10)
        ->assertSet('olderId', $first)->assertSet('canLoadOlder', $first > 1)
        ->assertSet('newerId', $last)->assertSet('canLoadNewer', $last < $total);
    $rows = substr_count($chat->html(), 'data-message-id="');
    expect($ids)->toBe(range($first, $last))
        ->and($rows)->toBe(count($ids))
        ->and($renders)->toHaveCount(1)
        ->and($responses)->toHaveCount(1)
        ->and($responses[0]['server_ms'])->toBeGreaterThanOrEqual($renders[0])
        ->and($responses[0]['peak_bytes'])->toBeGreaterThan(0);

    if ($out = getenv('WIRECHAT_SCROLL_OUT')) {
        $row = ['pages' => $pages, 'rows' => $rows, 'first' => $first, 'last' => end($ids), 'render_ms' => $renders[0]] + $responses[0];
        file_put_contents($out, json_encode($row, JSON_THROW_ON_ERROR)."\n", FILE_APPEND | LOCK_EX);
    }
})->with(fn () => getenv('WIRECHAT_SCROLL_OUT') ? [0, 5, 10, 50, 100, 500, 1000] : [0, 5]);
