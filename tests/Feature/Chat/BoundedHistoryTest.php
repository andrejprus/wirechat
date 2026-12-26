<?php

use App\Models\User;
use Illuminate\Support\Facades\Queue;
use Livewire\Livewire;
use Wirechat\Wirechat\Livewire\Chat\Chat;
use Wirechat\Wirechat\Tests\Support\PerformanceFixtures;
use Wirechat\Wirechat\Tests\Support\QueryProbe;

beforeEach(function () {
    PerformanceFixtures::guard();
    Queue::fake();
    $this->travelTo('2026-06-30 12:00:00');
    [$this->viewer, $this->peer] = User::factory()->count(2)->create();
    $this->actingAs($this->viewer);
    $this->room = $this->viewer->createGroup('History');
    $this->author = $this->room->addParticipant($this->peer);
});

function assertHistoryRange($chat, int $first, int $last, int $total): void
{
    $chat->assertOk()->assertSet('olderId', $first)->assertSet('newerId', $last)
        ->assertSet('canLoadOlder', $first > 1)->assertSet('canLoadMore', $first > 1)
        ->assertSet('canLoadNewer', $last < $total);
    $ids = $chat->get('loadedMessages')->collapse()->pluck('id')->all();
    expect($ids)->toBe(range($first, $last))
        ->and(substr_count($chat->html(), 'data-message-id="'))->toBe(count($ids));
}

it('pages through tied timestamps in both directions including partial edge pages', function () {
    PerformanceFixtures::messages($this->author, 83);
    $this->room->messages()->update(['created_at' => now()->subMinute()]);
    $chat = Livewire::test(Chat::class, ['conversation' => $this->room->id])->set('body', 'Draft');
    foreach ([64, 54, 44, 34, 24, 14, 4, 1] as $first) {
        $chat->call('loadMore')->assertDispatched('older-loaded');
        assertHistoryRange($chat, $first, min(83, $first + 49), 83);
    }
    foreach ([60, 70, 80, 83] as $last) {
        assertHistoryRange($chat->call('loadNewer'), $last - 49, $last, 83);
    }
    $chat->assertSet('anchorId', null)->assertSet('body', 'Draft');
    assertHistoryRange($chat->call('loadMessages'), 74, 83, 83);
});

it('keeps an evicted page accessible without moving the reader on delivery or reconnect', function () {
    PerformanceFixtures::messages($this->author, 70);
    $chat = Livewire::test(Chat::class, ['conversation' => $this->room->id, 'widget' => true])
        ->call('setReply', encrypt(70));
    for ($i = 0; $i < 5; $i++) {
        $chat->call('loadOlder');
    }
    $this->travel(2)->seconds();
    $message = $this->peer->sendMessageTo($this->room, 'New while scrolling');
    $signal = ['message' => ['conversation_id' => $this->room->id, 'id' => $message->id]];
    $this->travel(2)->seconds();
    $chat->call('appendNewMessage', $signal)->assertNotDispatched('scroll-bottom')
        ->call('resyncConversation')->assertSet('replyMessage.id', 70);
    assertHistoryRange($chat, 11, 60, 71);
    expect($this->room->fresh()->getUnreadCountFor($this->viewer))->toBe(1);
    assertHistoryRange($chat->call('loadNewer'), 21, 70, 71);
    assertHistoryRange($chat->call('loadNewer'), 22, 71, 71);
    expect($this->room->fresh()->getUnreadCountFor($this->viewer))->toBe(0);
});

it('slides a full tail through missing pages, incoming messages and local sends', function () {
    PerformanceFixtures::messages($this->author, 60);
    $chat = Livewire::test(Chat::class, ['conversation' => $this->room->id]);
    for ($i = 0; $i < 4; $i++) {
        $chat->call('loadOlder');
    }
    PerformanceFixtures::messages($this->author, 13, offset: 60);
    assertHistoryRange($chat->call('resyncConversation'), 21, 70, 73);
    assertHistoryRange($chat->call('resyncConversation'), 24, 73, 73);
    $message = $this->peer->sendMessageTo($this->room, 'Incoming');
    $chat->call('appendNewMessage', ['message' => ['conversation_id' => $this->room->id, 'id' => $message->id]]);
    assertHistoryRange($chat, 25, 74, 74);
    assertHistoryRange($chat->set('body', 'Outgoing')->call('sendMessage'), 26, 75, 75);
    expect($this->room->messages()->count())->toBe(75);
});

it('fits a host-sized jump and keeps an anchor in the window when the target scrolls out', function () {
    PerformanceFixtures::messages($this->author, 160);
    $chat = Livewire::test(Chat::class, ['conversation' => $this->room->id, 'chunk' => 25])
        ->call('jumpToMessage', 80)->assertDispatched('scroll-to-message', id: 80);
    assertHistoryRange($chat, 55, 105, 160);
    $chat->call('loadOlder')->call('loadOlder')->call('resyncConversation');
    assertHistoryRange($chat, 5, 55, 160);
    expect($chat->get('anchorId'))->toBeIn(range(5, 55));
    assertHistoryRange($chat->call('jumpToMessage', 80), 55, 105, 160);
});

it('bounds restoration of a previous oversized window before retrieving models', function () {
    PerformanceFixtures::messages($this->author, 200, days: 4);
    $chat = Livewire::test(Chat::class, ['conversation' => $this->room->id, 'chunk' => 200]);
    $instance = $chat->instance();
    $instance->chunk = 10;
    $ids = $instance->loadedMessages->collapse()->pluck('id')->all();
    $instance->anchorId = $ids[80];
    [, $stats] = app(QueryProbe::class)->measure(fn () => $instance->hydrateLoadedMessages());
    $kept = $instance->loadedMessages->collapse()->pluck('id')->all();
    expect($stats['models'])->toBeLessThan(60)
        ->and($kept)->toHaveCount(50)->toContain($ids[80])
        ->and($kept)->toBe(array_slice($ids, array_search($kept[0], $ids, true), 50))
        ->and($instance->canLoadOlder)->toBeTrue()
        ->and($instance->canLoadNewer)->toBeTrue();
});
