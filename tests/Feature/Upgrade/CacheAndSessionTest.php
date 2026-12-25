<?php

use App\Models\User;
use Illuminate\Cache\Events\KeyWritten;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Event;
use Livewire\Livewire;
use Wirechat\Wirechat\Livewire\Chat\Chat;
use Wirechat\Wirechat\Livewire\Chats\Chats;
use Wirechat\Wirechat\Models\Invite;
use Wirechat\Wirechat\Models\Message;

// Cache `serializable_classes` and session `serialization` (Laravel 13 guide).

beforeEach(fn () => testPanelProvider()->groupInvitations());

test('sending a message caches no objects', function () {
    config(['cache.default' => 'file', 'cache.serializable_classes' => false]);
    Cache::purge('file');
    $written = [];
    Event::listen(KeyWritten::class, function (KeyWritten $event) use (&$written) {
        $written[] = $event->value;
    });

    $sender = User::factory()->create();
    $conversation = $sender->createConversationWith(User::factory()->create());

    Livewire::actingAs($sender)->test(Chat::class, ['conversation' => $conversation->id])
        ->set('body', 'hello')
        ->call('sendMessage')
        ->assertHasNoErrors();

    expect(Message::count())->toBe(1)
        ->and($written)->not->toBeEmpty()
        ->and(array_filter($written, fn ($value) => ! is_scalar($value)))->toBe([]);
});

function primaryInviteFor(User $owner): Invite
{
    return $owner->createGroup('Group')->group->inviteLinks()->create([
        'panel_id' => testPanelProvider()->getId(),
        'created_by_id' => $owner->getKey(),
        'created_by_type' => $owner->getMorphClass(),
        'token' => Invite::generateToken(),
        'is_primary' => true,
    ]);
}

/** Writes the session out and reads it back, so that values really pass through the serializer. */
function reloadSession(): void
{
    session()->save();
    session()->flush();
    session()->start();
}

test('the serialization under test is JSON', function () {
    config(['session.serialization' => 'json']);
    app('session')->forgetDrivers();
    app()->forgetInstance('session.store');

    session()->start();
    session()->put('probe', (object) ['a' => 1]);
    reloadSession();

    expect(session()->get('probe'))->toBe(['a' => 1]);
});

test('a pending conversation survives a JSON serialized session', function () {
    config(['session.serialization' => 'json']);
    testPanelProvider()->registerRoutes(false)->mountUrl('/app');

    $owner = User::factory()->create();
    $invite = primaryInviteFor($owner);
    $conversation = $invite->inviteable->conversation;

    $this->actingAs($owner)->get(testPanelProvider()->inviteRoute($invite->token))->assertRedirect();
    reloadSession();

    Livewire::test(Chats::class)
        ->assertSet('pendingConversationId', $conversation->id)
        ->assertSet('pendingConversationPanel', testPanelProvider()->getId());
});

test('a pending invite survives a JSON serialized session', function () {
    config(['session.serialization' => 'json']);

    $owner = User::factory()->create();
    $invite = primaryInviteFor($owner);
    $this->actingAs(User::factory()->create());

    $this->post(testPanelProvider()->inviteJoinRoute($invite->token))->assertRedirect();
    reloadSession();

    expect(session()->get('wirechat_pending_invite_token'))->toBe($invite->token);

    Livewire::test(Chats::class)
        ->assertSet('pendingInviteToken', $invite->token)
        ->assertSet('pendingInvitePanel', testPanelProvider()->getId());
});
