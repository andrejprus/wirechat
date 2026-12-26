<?php

use App\Models\User;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Wirechat\Wirechat\Facades\Wirechat;
use Wirechat\Wirechat\Livewire\Chat\Chat;
use Wirechat\Wirechat\Livewire\Chat\Group\Info;
use Wirechat\Wirechat\Livewire\Chat\Group\Members\Members;
use Wirechat\Wirechat\Livewire\Chats\Chats;
use Wirechat\Wirechat\Livewire\Chats\Settings\Index;
use Wirechat\Wirechat\Livewire\Widgets\Wirechat as Widget;
use Wirechat\Wirechat\Tests\Support\PerformanceFixtures;
use Wirechat\Wirechat\Tests\Support\QueryProbe;
use Wirechat\Wirechat\Tests\TestCase;

use function Livewire\on;

uses(TestCase::class);

// Each sample is one Testbench mount or update. Do not retain any content,
// identities, bindings, request payloads or component snapshots in the output.
it('measures a sequence of livewire interactions', function (int $dialogs, int $history, int $members) {
    PerformanceFixtures::guard();
    expect(config('session.driver'))->toBe('array');
    Queue::fake();
    Storage::fake(Wirechat::storage()->disk());
    testPanelProvider()->broadcasting()->liveUpdates()->editMessageAction()->messageReactions()
        ->deleteMessageActions()->maxGroupMembers(500);

    $this->travelTo('2026-06-30 12:00:00');
    fake()->seed(808);
    $me = User::factory()->create();
    $this->actingAs($me);
    PerformanceFixtures::dialogs($me, $dialogs);
    $group = $me->createGroup('History');
    PerformanceFixtures::members($group, $members);
    $author = $group->participants()->where('participantable_id', '!=', $me->getKey())->firstOrFail();
    $peer = $author->participantable;
    $probe = app(QueryProbe::class);
    $results = $seen = [];
    $measuring = false;
    DB::listen(static function (QueryExecuted $query) use (&$measuring, &$seen) {
        if ($measuring) {
            $seen[serialize([$query->connectionName, $query->sql, $query->connection->prepareBindings($query->bindings)])] = true;
        }
    });
    $sample = function (string $name, Closure $request) use (&$results, &$seen, &$measuring, $probe): Testable {
        $mounts = $renders = 0;
        $offMount = on('mount', static function () use (&$mounts) {
            $mounts++;
        });
        $offRender = on('render', static function () use (&$renders) {
            $renders++;
        });
        $seen = [];
        $measuring = true;
        try {
            [$result, $metrics] = $probe->measure($request);
        } finally {
            $measuring = false;
            $offMount();
            $offRender();
        }

        $result->assertStatus(200)->assertHasNoErrors();
        $state = (fn () => $this->lastState)->call($result);
        $response = $state->getResponse();
        $update = str_contains((string) $response->headers->get('content-type'), 'json');
        $effects = $state->getEffects();
        $snapshot = $state->getSnapshot();
        $sizes = array_map(fn ($value) => strlen(json_encode($value, JSON_THROW_ON_ERROR)), $snapshot['data']);
        arsort($sizes);
        $results[$name] = $metrics + [
            'duplicate_queries' => $metrics['queries'] - count($seen),
            'mounts' => $mounts,
            'renders' => $renders,
            'dispatches' => count($effects['dispatches'] ?? []),
            'html' => strlen($update ? ($effects['html'] ?? '') : $result->html(false)),
            'response' => strlen($update ? $response->getContent() : $result->html(false)),
            'snapshot' => strlen(json_encode($snapshot, JSON_THROW_ON_ERROR)),
            'public_state' => strlen(json_encode($snapshot['data'], JSON_THROW_ON_ERROR)),
            'largest_fields' => array_slice($sizes, 0, 3, true),
        ];

        return $result;
    };

    $mount = fn () => Livewire::test(Chat::class, ['conversation' => $group->getKey()]);
    $sample('empty', $mount);
    PerformanceFixtures::messages($author, $history);
    $group->touch();
    $list = $sample('list', fn () => Livewire::test(Chats::class));
    $sample('more', fn () => $list->call('loadMore'));
    $sample('search', fn () => $list->set('search', 'Peer 1'));
    $sample('clear search', fn () => $list->set('search', ''));
    $chat = $sample('open', $mount);
    $sample('older', fn () => $chat->call('loadOlder'));
    $first = $group->messages()->oldest('id')->value('id');
    $sample('jump', fn () => $chat->call('jumpToMessage', $first))->assertSet('canLoadNewer', true);
    $sample('newer', fn () => $chat->call('loadNewer'));
    $chat = $mount();
    $sample('send', fn () => $chat->update([['method' => 'sendMessage', 'params' => []]], ['body' => 'Synthetic send']));
    $message = $group->messages()->where('body', 'Synthetic send')->firstOrFail();
    $id = encrypt($message->getKey());
    $chat->call('startEditingMessage', $id);
    $sample('edit', fn () => $chat->update([['method' => 'updateMessage', 'params' => []]], ['editBody' => 'Edited']));
    expect($message->fresh()->body)->toBe('Edited');
    $sample('reaction', fn () => $chat->call('reactToMessage', $id, testPanelProvider()->getReactionEmojis()[0]));
    $sample('delete', fn () => $chat->call('deleteForEveryone', $id));
    $sample('info', fn () => Livewire::test(Info::class, ['conversation' => $group]));
    $sample('members', fn () => Livewire::test(Members::class, ['conversation' => $group]));
    $sample('settings', fn () => Livewire::test(Index::class));
    $widget = $sample('widget', fn () => Livewire::test(Widget::class));
    $sample('widget open', fn () => $widget->call('openChatWidget', $group->id));
    $sample('widget close', fn () => $widget->call('closeChatWidget'));
    $chat = $mount();
    $this->travel(2)->seconds();
    $incoming = $peer->sendMessageTo($group, 'Synthetic arrival');
    $event = ['message' => ['id' => $incoming->id, 'conversation_id' => $group->id]];
    $sample('incoming', fn () => $chat->call('appendNewMessage', $event))->assertSee('Synthetic arrival');
    $sample('duplicate', fn () => $chat->call('appendNewMessage', $event));
    $foreign = ['message' => ['id' => $incoming->id, 'conversation_id' => $group->id + 1]];
    $sample('foreign update', fn () => $chat->call('refreshChangedMessage', $foreign));
    $sample('foreign delete', fn () => $chat->call('removeDeletedMessage', $foreign));
    $sample('unchanged', fn () => $chat->call('syncLiveState', ['info']));
    $this->travel(2)->seconds();
    $peer->sendMessageTo($group, 'Synthetic catch-up');
    $sample('resync', fn () => $chat->call('resyncConversation'));
    expect($group->fresh()->getUnreadCountFor($me))->toBe(0)
        ->and($results['open']['mounts'])->toBeGreaterThan(0)
        ->and($results['open']['renders'])->toBeGreaterThan(0)
        ->and($results['unchanged']['renders'])->toBe(0);

    if ($out = getenv('WIRECHAT_INTERACTIONS_OUT')) {
        $row = ['dialogs' => $dialogs, 'history' => $history, 'members' => $members, 'results' => $results];
        file_put_contents($out, json_encode($row, JSON_THROW_ON_ERROR)."\n", FILE_APPEND | LOCK_EX);
    }
})->with([[10, 50, 5], [100, 500, 50], [1000, 5000, 200]]);
