<?php

use App\Models\User;
use Illuminate\Support\Facades\Queue;
use Livewire\Livewire;
use Wirechat\Wirechat\Livewire\Chats\Chats;
use Wirechat\Wirechat\Tests\Support\LivewireProbe;
use Wirechat\Wirechat\Tests\Support\PerformanceFixtures as Fixtures;
use Wirechat\Wirechat\Tests\TestCase;

uses(TestCase::class);

it('measures debounced commits, pagination and request notifications in the same list', function (int $size) {
    Fixtures::guard();
    Queue::fake();
    fake()->seed(108);
    $this->travelTo('2026-06-30 12:00:00');
    testPanelProvider()->createChatAction()->createGroupAction()->chatsSearch()->messageRequests();
    $this->actingAs($me = User::factory()->create());
    Fixtures::dialogs($me, $size);
    $probe = app(LivewireProbe::class);
    $results = [];
    $measure = function (string $operation, Closure $request) use (&$results, $probe) {
        [$result, $metrics] = $probe->measure($request);
        $result->assertStatus(200)->assertHasNoErrors();
        expect($metrics['remounts'])->toBe(0);
        $results[$operation] = $metrics;

        return $result;
    };
    $list = $measure('open', fn () => Livewire::test(Chats::class));
    $commit = fn ($term) => $list->update([['method' => '$commit', 'params' => [], 'metadata' => ['type' => 'model.live']]], ['search' => $term]);
    $measure('page', fn () => $list->call('loadMore'));
    $measure('search', fn () => $commit('Peer 1'));
    $measure('search page', fn () => $list->call('loadMore'));
    $measure('replace', fn () => $commit('Peer 2'));
    $measure('empty', fn () => $commit('unmatched text'))->assertSet('conversationIds', []);
    $measure('clear', fn () => $commit(''))->assertCount('conversationIds', 10);
    $measure('reorder', fn () => $list->call('refreshComponent', ['is_request' => false]));
    User::factory()->create()->sendMessageRequestTo($me);
    $measure('request', fn () => $list->call('refreshComponent', ['is_request' => true]));
    $measure('accept or dismiss event', fn () => $list->dispatch('refresh'));
    $measure('delete', fn () => $list->dispatch('chat-deleted', conversationId: $size));

    if ($out = getenv('WIRECHAT_LIST_OUT')) {
        file_put_contents($out, json_encode(['dialogs' => $size, 'results' => $results], JSON_THROW_ON_ERROR)."\n", FILE_APPEND | LOCK_EX);
    }
})->with([10, 100, 1000]);
