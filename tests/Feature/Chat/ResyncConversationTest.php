<?php

use App\Models\User;
use Livewire\Livewire;
use Wirechat\Wirechat\Livewire\Chat\Chat;

test('an open chat can catch up after a disconnect without losing its draft or duplicating messages', function () {
    $user = User::factory()->create();
    $peer = User::factory()->create();
    $conversation = $user->createConversationWith($peer);

    $chat = Livewire::actingAs($user)
        ->test(Chat::class, ['conversation' => $conversation->getKey()])
        ->set('body', 'Unsent draft')
        ->assertSet('canLoadNewer', false);

    $missed = $peer->sendMessageTo($conversation, 'Missed message');

    $chat->call('resyncConversation')
        ->assertSee('Missed message')
        ->assertSet('body', 'Unsent draft')
        ->call('resyncConversation')
        ->call('appendNewMessage', ['message' => [
            'conversation_id' => $conversation->getKey(),
            'id' => $missed->getKey(),
        ]]);

    expect($chat->get('loadedMessages')->flatten(1)->pluck('id')->all())->toBe([$missed->getKey()]);
});

test('resync keeps history loaded by scrolling while catching up on new messages', function () {
    $user = User::factory()->create();
    $peer = User::factory()->create();
    $conversation = $user->createConversationWith($peer);

    foreach (range(1, 25) as $index) {
        $peer->sendMessageTo($conversation, "History message {$index}");
    }

    $chat = Livewire::actingAs($user)
        ->test(Chat::class, ['conversation' => $conversation->getKey()])
        ->call('loadOlder')
        ->assertSet('anchorId', null);

    $loaded = $chat->get('loadedMessages')->flatten(1)->pluck('id')->all();
    expect($loaded)->toHaveCount(20);

    $chat->call('resyncConversation');
    expect($chat->get('loadedMessages')->flatten(1)->pluck('id')->all())->toBe($loaded);

    $missed = $peer->sendMessageTo($conversation, 'Missed while viewing history');
    $chat->call('resyncConversation')->call('resyncConversation');

    expect($chat->get('loadedMessages')->flatten(1)->pluck('id')->all())
        ->toBe([...$loaded, $missed->getKey()]);
});

test('a broadcast during reconnect catch-up does not skip earlier missed messages', function () {
    $user = User::factory()->create();
    $peer = User::factory()->create();
    $conversation = $user->createConversationWith($peer);
    $first = $peer->sendMessageTo($conversation, 'Already loaded');

    $chat = Livewire::actingAs($user)->test(Chat::class, ['conversation' => $conversation->getKey()]);
    $missedIds = [];
    foreach (range(1, 12) as $index) {
        $missedIds[] = $peer->sendMessageTo($conversation, "Missed message {$index}")->getKey();
    }

    $chat->call('resyncConversation')->assertSet('canLoadNewer', true);
    $chat->call('appendNewMessage', ['message' => [
        'conversation_id' => $conversation->getKey(),
        'id' => end($missedIds),
    ]])->assertSet('canLoadNewer', false);

    expect($chat->get('loadedMessages')->flatten(1)->pluck('id')->all())
        ->toBe([$first->getKey(), ...$missedIds]);
});

test('resync preserves a chat that is anchored to older history', function () {
    $user = User::factory()->create();
    $peer = User::factory()->create();
    $conversation = $user->createConversationWith($peer);
    $anchor = $peer->sendMessageTo($conversation, 'Earlier message');

    $chat = Livewire::actingAs($user)
        ->test(Chat::class, ['conversation' => $conversation->getKey()])
        ->call('jumpToMessage', $anchor->getKey());

    $peer->sendMessageTo($conversation, 'Missed message');

    $chat->call('resyncConversation')
        ->assertSet('anchorId', $anchor->getKey())
        ->assertSet('canLoadNewer', true)
        ->assertDontSee('Missed message')
        ->call('loadNewer')
        ->assertSee('Missed message');
});

test('resync closes a conversation when the signed-in user loses access', function () {
    $owner = User::factory()->create();
    $member = User::factory()->create();
    $conversation = $owner->createGroup('Test group');
    $participant = $conversation->addParticipant($member);

    $chat = Livewire::actingAs($member)
        ->test(Chat::class, ['conversation' => $conversation->getKey(), 'widget' => true]);

    $participant->update(['exited_at' => now()]);

    $chat->call('resyncConversation')->assertDispatched('close-chat');
});

/** A chat open on one read message, then `$missed` messages that no event delivered. */
function chatWithMissedMessages(int $missed): array
{
    $user = User::factory()->create();
    $peer = User::factory()->create();
    $conversation = $user->createConversationWith($peer);
    $peer->sendMessageTo($conversation, 'Already loaded');

    test()->travel(1)->seconds();
    $chat = Livewire::actingAs($user)->test(Chat::class, ['conversation' => $conversation->getKey()]);

    test()->travel(1)->seconds();
    $ids = collect(range(1, $missed))->map(fn (int $i) => $peer->sendMessageTo($conversation, "Missed {$i}")->getKey())->all();
    test()->travel(1)->seconds();

    $unread = fn (): int => $conversation->fresh()->getUnreadCountFor($user);
    $receive = fn (int $id) => $chat->call('appendNewMessage', ['message' => ['conversation_id' => $conversation->getKey(), 'id' => $id]]);
    $loaded = fn (): array => $chat->get('loadedMessages')->flatten(1)->pluck('id')->all();

    return [$chat, $ids, $unread, $receive, $loaded];
}

test('resync leaves the messages it did not fetch unread until they are loaded', function () {
    [$chat, , $unread] = chatWithMissedMessages(12);

    $chat->call('resyncConversation')->assertSet('canLoadNewer', true);
    expect($unread())->toBe(12);

    $chat->call('loadNewer')->assertSet('canLoadNewer', false);
    expect($unread())->toBe(0);
});

test('resync marks the conversation read when it fetched everything', function () {
    [$chat, , $unread] = chatWithMissedMessages(10);

    $chat->call('resyncConversation')->assertSet('canLoadNewer', false);
    expect($unread())->toBe(0);
});

test('a broadcast after lost events fetches the gap before anything is marked read', function () {
    [$chat, $ids, $unread, $receive, $loaded] = chatWithMissedMessages(3);

    $receive(end($ids))->assertDispatched('scroll-bottom');

    expect($loaded())->toContain(...$ids)
        ->and($unread())->toBe(0);
});

test('a broadcast after more lost events than a page leaves them unread', function () {
    [$chat, $ids, $unread, $receive, $loaded] = chatWithMissedMessages(15);

    $receive(end($ids))->assertSet('canLoadNewer', true);

    expect($loaded())->not->toContain(end($ids))
        ->and($unread())->toBe(15);
});

test('a broadcast does not mark a later message read before it is on screen', function () {
    [$chat, $ids, $unread, $receive, $loaded] = chatWithMissedMessages(2);

    $receive($ids[0]);

    expect($loaded())->toContain(...$ids)
        ->and($unread())->toBe(0);
});
