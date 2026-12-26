<?php

use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException;
use Livewire\Livewire;
use Wirechat\Wirechat\Events\MessageDeleted;
use Wirechat\Wirechat\Facades\Wirechat;
use Wirechat\Wirechat\Livewire\Chat\Chat;
use Wirechat\Wirechat\Tests\Support\PerformanceFixtures;
use Wirechat\Wirechat\Tests\Support\QueryProbe;

beforeEach(function () {
    Queue::fake();
    testPanelProvider()->deleteMessageActions()->editMessageAction()->attachments();
    [$this->viewer, $this->peer] = User::factory()->count(2)->create();
    $this->room = $this->viewer->createGroup('History');
    $this->other = $this->room->addParticipant($this->peer);
    $this->actingAs($this->viewer);
});

function phaseEightWindow($test)
{
    return Livewire::test(Chat::class, ['conversation' => $test->room->getKey()]);
}

function visibleWindowKeys($chat): array
{
    return $chat->get('loadedMessages')->collapse()->pluck('id')->all();
}

it('restores only visible messages and drops a hidden reply on a later interaction', function (string $change) {
    $message = $this->peer->sendMessageTo($this->room, 'Removed in another session');
    $chat = phaseEightWindow($this)->call('setReply', encrypt($message->id))->set('body', 'Still typing');
    match ($change) {
        'hide' => $message->deleteFor($this->viewer),
        'soft' => $message->delete(),
        'clear' => $this->room->clearFor($this->viewer),
        'hard' => $message->forceDelete(),
    };
    $chat->call('$refresh')->assertOk()->assertDontSee('Removed in another session')
        ->assertSet('replyMessage', null)->assertSet('body', 'Still typing')
        ->assertSet('olderId', null)->assertSet('newerId', null);
    expect(visibleWindowKeys($chat))->toBe([]);
})->with(['hide', 'soft', 'hard', 'clear']);

it('still resolves a visible reply outside the window after a jump', function () {
    PerformanceFixtures::messages($this->other, 45);
    $chat = phaseEightWindow($this)->call('setReply', encrypt(45))->call('jumpToMessage', 12);
    expect(visibleWindowKeys($chat))->not->toContain(45);
    $chat->set('body', 'Reply from the archive')->call('sendMessage')->assertHasNoErrors();
    expect($this->room->messages()->where('body', 'Reply from the archive')->sole()->reply_id)->toBe(45);
});

it('refreshes day labels at midnight and removes a message from its new bucket', function () {
    $this->travelTo(now()->startOfDay()->addHours(23));
    $first = $this->viewer->sendMessageTo($this->room, 'Before midnight');
    $chat = phaseEightWindow($this);
    $this->travel(2)->hours();
    $chat->set('body', 'After midnight')->call('sendMessage');
    expect($chat->get('loadedMessages')->keys()->all())->toBe([
        __('wirechat::chat.message_groups.yesterday'), __('wirechat::chat.message_groups.today'),
    ]);
    $chat->call('deleteForMe', encrypt($first->id))->assertDontSee('Before midnight')->assertSee('After midnight');
});

it('keeps a contiguous ordered window when a local send overtakes a delayed peer event', function () {
    $this->freezeSecond();
    $this->peer->sendMessageTo($this->room, 'First');
    $chat = phaseEightWindow($this)->set('body', 'Local');
    $delayed = $this->peer->sendMessageTo($this->room, 'Delayed');
    $chat->call('sendMessage')->assertHasNoErrors();
    $signal = ['message' => ['conversation_id' => $this->room->id, 'id' => $delayed->id]];
    $chat->call('appendNewMessage', $signal)->call('appendNewMessage', $signal);
    expect(visibleWindowKeys($chat))->toBe([1, 2, 3]);
    $chat->call('loadNewer')->assertSet('newerId', 3)->assertSet('canLoadNewer', false);
    expect(visibleWindowKeys($chat))->toBe([1, 2, 3]);
});

it('does not drop loaded pages when sending a batch of files and text', function () {
    Storage::fake(Wirechat::storage()->disk());
    PerformanceFixtures::messages($this->other, 25);
    $chat = phaseEightWindow($this)->call('loadOlder')->set('files', [
        UploadedFile::fake()->create('one.pdf', 2, 'application/pdf'),
        UploadedFile::fake()->create('two.pdf', 2, 'application/pdf'),
    ])->set('body', 'Caption')->call('sendMessage')->assertHasNoErrors();
    expect(visibleWindowKeys($chat))->toBe(range(6, 28));
    $chat->assertSet('files', [])->assertSet('body', null);
});

it('recomputes the boundaries after deleting a visible edge', function (string $method, int $id) {
    PerformanceFixtures::messages($this->room->participant($this->viewer), 4);
    $chat = phaseEightWindow($this)->call($method, encrypt($id))->assertOk();
    $chat->assertSet('canLoadOlder', false)->assertSet('canLoadNewer', false)
        ->assertSet('olderId', $id === 1 ? 2 : 1)->assertSet('newerId', $id === 4 ? 3 : 4);
})->with(['deleteForMe', 'deleteForEveryone'])->with([1, 4]);

it('resumes catch-up when a jump reaches the latest page', function () {
    PerformanceFixtures::messages($this->other, 28);
    $chat = phaseEightWindow($this)->call('jumpToMessage', 10)
        ->call('loadNewer')->assertSet('canLoadNewer', false);
    $this->peer->sendMessageTo($this->room, 'After reaching the tail');
    $chat->call('resyncConversation')->assertSee('After reaching the tail')->assertSet('anchorId', null);
});

it('reconciles an administrator deletion of the current authors message', function () {
    $message = $this->peer->sendMessageTo($this->room, 'No longer here');
    $this->actingAs($this->peer);
    $chat = phaseEightWindow($this)->set('body', 'Keep draft');
    $event = (new MessageDeleted($message, 'test'))->broadcastWith();
    $message->forceDelete();
    $chat->call('removeDeletedMessage', $event)->assertDontSee('No longer here')->assertSet('body', 'Keep draft');
    expect($chat->effects)->toHaveKey('html');
    $chat->call('appendNewMessage', $event);
    expect(visibleWindowKeys($chat))->toBe([]);
});

it('ignores a deletion signal when the row is still visible', function () {
    $message = $this->peer->sendMessageTo($this->room, 'Still here');
    $chat = phaseEightWindow($this)->call('removeDeletedMessage', (new MessageDeleted($message, 'test'))->broadcastWith());
    expect(visibleWindowKeys($chat))->toBe([$message->id]);
    expect($chat->effects)->not->toHaveKey('html');
});

it('does not publish deletion until the caller transaction commits', function (bool $commit) {
    $message = $this->viewer->sendMessageTo($this->room, 'Own message');
    $chat = phaseEightWindow($this);
    Event::fake([MessageDeleted::class]);
    DB::beginTransaction();
    try {
        $chat->call('deleteForEveryone', encrypt($message->id))->assertOk();
        Event::assertNotDispatched(MessageDeleted::class);
    } finally {
        $commit ? DB::commit() : DB::rollBack();
    }
    Event::assertDispatchedTimes(MessageDeleted::class, $commit ? 1 : 0);
    expect($this->room->messages()->count())->toBe($commit ? 0 : 1);
})->with([false, true]);

it('skips foreign and malformed broadcasts without dropping a bundled render', function (string $method) {
    $message = $this->peer->sendMessageTo($this->room, 'Original');
    $chat = phaseEightWindow($this);
    foreach ([
        ['message' => ['id' => $message->id, 'conversation_id' => 999]],
        ['message' => ['id' => $message->id, 'conversation_id' => $this->room->id], 'panel' => 'other'],
        ['message' => ['id' => [], 'conversation_id' => $this->room->id]],
        [],
    ] as $event) {
        $chat->call($method, $event)->assertOk();
        expect($chat->effects)->not->toHaveKey('html');
        $chat->assertNotDispatched('refresh');
    }
    $chat->update([
        ['method' => $method, 'params' => [[]], 'path' => ''],
        ['method' => 'setReply', 'params' => [encrypt($message->id)], 'path' => ''],
    ])->assertSet('replyMessage.id', $message->id);
    expect($chat->effects)->toHaveKey('html');
})->with(['removeDeletedMessage', 'appendNewMessage', 'refreshChangedMessage']);

it('protects the server selected window and request status', function (string $key) {
    PerformanceFixtures::messages($this->other, 4);
    phaseEightWindow($this)->set($key, 1);
})->with(['anchorId', 'olderId', 'olderCreatedAt', 'canLoadOlder', 'newerId', 'newerCreatedAt', 'canLoadNewer', 'hasPendingOutgoingMessageRequest'])
    ->throws(CannotUpdateLockedPropertyException::class);

it('rechecks the host view policy before executing an active or bundled write', function (string $operation) {
    $message = $this->viewer->sendMessageTo($this->room, 'Original');
    $chat = phaseEightWindow($this)->set('body', 'Stale write');
    $this->travel(2)->minutes();
    $participant = $this->room->participant($this->viewer);
    $before = $participant->last_active_at;
    Gate::before(static fn ($actor, $ability) => $ability === 'viewChat' ? false : null);

    $calls = match ($operation) {
        'send' => [['method' => 'sendMessage', 'params' => [], 'path' => '']],
        'read' => [['method' => 'finalizeConversationState', 'params' => [], 'path' => '']],
        'mixed' => [
            ['method' => 'syncLiveState', 'params' => [['members']], 'path' => ''],
            ['method' => 'deleteForEveryone', 'params' => [encrypt($message->id)], 'path' => ''],
        ],
    };
    $chat->update($calls)->assertForbidden();
    expect($this->room->messages()->sole()->body)->toBe('Original')
        ->and($participant->refresh()->last_active_at)->toEqual($before);
})->with(['send', 'read', 'mixed']);

it('restores a multi-day window in one scoped message query without serializing message content', function () {
    PerformanceFixtures::messages($this->other, 10, days: 10);
    $chat = phaseEightWindow($this);
    [, $statements] = app(QueryProbe::class)->captureSelects(
        fn () => $chat->call('$refresh')->assertOk(),
        'from "'.Wirechat::messageModelTable().'"',
        15
    );
    expect($statements)->toHaveCount(1)
        ->and($chat->get('loadedMessages'))->toHaveCount(10)
        ->and(json_encode($chat->snapshot))->not->toContain('Sample ');
});

it('keeps a removed or deleted chat from taking down a passive update', function (string $action) {
    $this->peer->sendMessageTo($this->room, 'Archived');
    $chat = Livewire::test(Chat::class, ['conversation' => $this->room->id, 'widget' => true]);
    $this->room->delete();
    $chat->call($action, ...($action === 'syncLiveState' ? [['members']] : []))
        ->assertOk()->assertDispatched('close-chat');
    expect(collect($chat->effects['dispatches'])->where('name', 'close-chat'))->toHaveCount(1)
        ->and($chat->effects)->not->toHaveKey('html');
})->with(['syncLiveState', 'resyncConversation', '$refresh']);

it('renders a changed window even if an unrelated signal arrived with the new date', function () {
    $this->travelTo(now()->startOfDay()->addHours(23));
    $this->peer->sendMessageTo($this->room, 'Before midnight');
    $chat = phaseEightWindow($this);
    $this->travel(2)->hours();
    $chat->call('appendNewMessage', [])->assertOk();
    expect($chat->effects)->toHaveKey('html')
        ->and($chat->get('loadedMessages')->keys()->all())->toBe([__('wirechat::chat.message_groups.yesterday')]);
});

it('preserves the render that drops a removed reply outside the window', function () {
    PerformanceFixtures::messages($this->other, 45);
    $chat = phaseEightWindow($this)->call('setReply', encrypt(45))->call('jumpToMessage', 12);
    $this->room->messages()->findOrFail(45)->forceDelete();
    $chat->call('appendNewMessage', [])->assertSet('replyMessage', null);
    expect($chat->effects)->toHaveKey('html');
});

it('forgets the entire cleared conversation window inside an embedded chat', function () {
    testPanelProvider()->clearChatAction();
    $room = $this->viewer->createConversationWith($this->peer);
    $message = $this->viewer->sendMessageTo($room, 'Clear all state');
    $chat = Livewire::test(Chat::class, ['conversation' => $room->getKey(), 'widget' => true])
        ->call('startEditingMessage', encrypt($message->id))
        ->call('setReply', encrypt($message->id))->set('body', 'old')
        ->call('clearConversation')->assertOk()->assertDispatched('close-chat')
        ->assertSet('editingMessageId', null)->assertSet('editBody', '')
        ->assertSet('replyMessage', null)->assertSet('body', null)
        ->assertSet('newerId', null)->assertSet('olderId', null)
        ->assertSet('canLoadOlder', false)->assertSet('canLoadNewer', false)
        ->assertSet('totalMessageCount', 0);
    $chat->call('$refresh')->assertDontSee('Clear all state');
});

it('rechecks the ability to quote at the time of sending', function (string $change) {
    $message = $this->peer->sendMessageTo($this->room, 'Original');
    $chat = phaseEightWindow($this)->call('setReply', encrypt($message->id))->set('body', 'Follow up');
    if ($change === 'panel') {
        testPanelProvider()->messageReplyAction(false);
    } else {
        Gate::before(static fn ($actor, $ability) => $ability === 'reply' ? false : null);
    }
    $chat->call('sendMessage')->assertForbidden();
    expect($this->room->messages()->count())->toBe(1);
})->with(['policy', 'panel']);

it('evaluates the conversation policy once for an isolated read', function (string $operation) {
    PerformanceFixtures::messages($this->other, 30);
    $chat = $operation === 'mount' ? null : phaseEightWindow($this);
    $checks = 0;
    Gate::before(static function ($user, $ability) use (&$checks) {
        if ($ability === 'viewChat') {
            $checks++;
        }
    });
    if ($operation === 'mount') {
        phaseEightWindow($this)->assertOk();
    } else {
        $chat->call($operation, ...($operation === 'syncLiveState' ? [['members']] : []))->assertOk();
    }
    expect($checks)->toBe(1);
})->with(['mount', 'loadOlder', 'loadNewer', 'loadLatestWindow', 'resyncConversation', 'syncLiveState']);

it('checks again when an action shares a component update with resynchronization', function () {
    $chat = phaseEightWindow($this);
    $checks = 0;
    Gate::before(static function ($user, $ability) use (&$checks) {
        if ($ability === 'viewChat' && ++$checks > 1) {
            return false;
        }
    });
    $chat->update([
        ['method' => 'removeReply', 'params' => [], 'path' => ''],
        ['method' => 'resyncConversation', 'params' => [], 'path' => ''],
    ])->assertRedirect(testPanelProvider()->chatsUrl());
});

it('keeps the approved conversation and draft after a stale dismissal signal', function (bool $widget) {
    testPanelProvider()->messageRequests();
    $recipient = User::factory()->create();
    $conversation = $this->viewer->sendMessageRequestTo($recipient);
    $chat = Livewire::test(Chat::class, ['conversation' => $conversation->id, 'widget' => $widget]);
    $conversation->acceptMessageRequestFor($recipient, $recipient);

    $chat->set('body', 'Accepted elsewhere')
        ->call('handleMessageRequestUpdated', ['conversation_id' => $conversation->id, 'status' => 'dismissed'])
        ->assertOk()->assertNoRedirect()->assertNotDispatched('close-chat')
        ->assertSet('body', 'Accepted elsewhere');
})->with([false, true]);

it('closes the sender widget when a dismissal actually removes access', function () {
    testPanelProvider()->messageRequests();
    $recipient = User::factory()->create();
    $conversation = $this->viewer->sendMessageRequestTo($recipient);
    $chat = Livewire::test(Chat::class, ['conversation' => $conversation->id, 'widget' => true]);
    $conversation->dismissMessageRequestFor($recipient, $recipient);

    $chat->call('handleMessageRequestUpdated', ['conversation_id' => $conversation->id, 'status' => 'dismissed'])
        ->assertOk()->assertDispatched('close-chat')->assertDispatched('refresh')->assertNoRedirect();
});
