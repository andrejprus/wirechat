<?php

use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\View;
use Livewire\Livewire;
use Wirechat\Wirechat\Livewire\Chat\Chat;
use Wirechat\Wirechat\Livewire\Chats\Chats;
use Wirechat\Wirechat\Queries\MessageHistory;
use Wirechat\Wirechat\Tests\Support\IslandRequest;
use Wirechat\Wirechat\Tests\Support\LivewireProbe;
use Wirechat\Wirechat\Tests\Support\PerformanceFixtures as Fixtures;
use Wirechat\Wirechat\Tests\TestCase;

uses(TestCase::class);

// These synthetic host layouts deliberately force requests that would be unsafe in
// the product. They measure independent includes and expose missing sibling effects.
it('prices chat and list boundaries in an isolated host override', function () {
    Fixtures::guard();
    Queue::fake();
    $this->travelTo('2026-06-30 12:00:00');
    fake()->seed(108);
    testPanelProvider()->messageReactions()->attachments()->chatsSearch()->messageRequests()->editMessageAction();
    $this->actingAs($me = User::factory()->create());
    Fixtures::dialogs($me, 100);
    $group = $me->createGroup('History');
    Fixtures::members($group, 50);
    Fixtures::messages($group->participant($me), 500);
    $id = encrypt($group->messages()->latest('id')->value('id'));
    $probe = app(LivewireProbe::class);
    $samples = [];
    $measure = function (string $name, Closure $request, ?string $target = null) use ($probe, &$samples) {
        [$result, $metrics] = $probe->measure($request);
        $result->assertStatus(200)->assertHasNoErrors();
        expect($metrics['root_renders'])->toBe($target ? 0 : 1)
            ->and($metrics['fragment_count'])->toBe($target ? 1 : 0)
            ->and($metrics['remounts'])->toBe(0);
        if ($target) {
            expect($result->effects['islandFragments'][0])->toContain("name=$target|");
        }
        $samples[$name] = $metrics;

        return $result;
    };
    $chat = fn () => Livewire::test(Chat::class, ['conversation' => $group->id]);
    $list = fn () => Livewire::test(Chats::class);
    $measure('original chat mount', $chat);
    $measure('original list mount', $list);

    View::prependNamespace('wirechat', dirname(__DIR__).'/Fixtures/Rendering');
    View::getFinder()->flush();
    // A standalone body cannot depend on the root's ComponentViewData composer.
    $prepare = function ($view) {
        $messages = new Collection($view->getData()['loadedMessages']->collapse()->all());
        MessageHistory::loadMissing($messages, MessageHistory::relations(true));
    };
    $component = $measure('chat mount', $chat);
    $measure('chat root', fn () => $component->call('$refresh'));
    $measure('header', fn () => IslandRequest::call($component, 'chat-header'), 'chat-header');
    $measure('footer reply', fn () => IslandRequest::call($component, 'message-composer', 'setReply', [$id]), 'message-composer');
    $measure('footer cancel', fn () => IslandRequest::call($component, 'message-composer', 'removeReply'), 'message-composer');
    $measure('history without batch', fn () => IslandRequest::call($component, 'message-history'), 'message-history');
    // View creators run before MessageList reads the relations.
    View::creator('wirechat::livewire.chat.partials.body', $prepare);
    $measure('history with batch', fn () => IslandRequest::call($component, 'message-history'), 'message-history');
    $measure('history reaction', fn () => IslandRequest::call($component, 'message-history', 'reactToMessage', [$id, '👍']), 'message-history');
    $measure('history edit', fn () => IslandRequest::call($component, 'message-history', 'startEditingMessage', [$id]), 'message-history');
    $measure('history cancel', fn () => IslandRequest::call($component, 'message-history', 'cancelEditingMessage'), 'message-history');
    $measure('history older', fn () => IslandRequest::call($component, 'message-history', 'loadOlder'), 'message-history');
    $measure('history reply', fn () => IslandRequest::call($component, 'message-history', 'setReply', [$id]), 'message-history');
    expect($component->get('replyMessage'))->not->toBeNull()
        ->and($samples['history reply']['views'])->not->toHaveKey('livewire.chat.partials.footer');
    $measure('footer send', fn () => IslandRequest::call($component, 'message-composer', 'sendMessage', updates: ['body' => 'Sent via probe']), 'message-composer');
    expect($group->messages()->where('body', 'Sent via probe')->count())->toBe(1)
        ->and($samples['footer send']['views'])->not->toHaveKey('livewire.chat.partials.body');

    $dialogs = $measure('list mount', $list);
    $measure('list root', fn () => $dialogs->call('$refresh'));
    $measure('list header', fn () => IslandRequest::call($dialogs, 'list-header'), 'list-header');
    $measure('count zero', fn () => IslandRequest::call($dialogs, 'pending-count'), 'pending-count');
    User::factory()->create()->sendMessageRequestTo($me);
    $measure('first request', fn () => IslandRequest::call($dialogs, 'pending-count'), 'pending-count');
    expect($dialogs->effects['islandFragments'][0])->toContain('<span>1</span>');
    $measure('page', fn () => IslandRequest::call($dialogs, 'conversation-results', 'loadMore'), 'conversation-results');
    $measure('search', fn () => IslandRequest::call($dialogs, 'conversation-results', '$commit', updates: ['search' => 'Peer 1']), 'conversation-results');
    $measure('empty results', fn () => IslandRequest::call($dialogs, 'conversation-results', '$commit', updates: ['search' => 'not-a-match']), 'conversation-results');
    expect($dialogs->get('conversationIds'))->toBeEmpty();

    if ($out = getenv('WIRECHAT_CANDIDATES_OUT')) {
        file_put_contents($out, json_encode($samples, JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR)."\n", LOCK_EX);
    }
});
