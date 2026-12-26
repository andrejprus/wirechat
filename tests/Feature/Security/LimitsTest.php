<?php

use App\Models\User;
use Dom\HTMLDocument;
use Illuminate\Support\Facades\Blade;
use Livewire\Livewire;
use Wirechat\Wirechat\Livewire\Chat\Chat;
use Wirechat\Wirechat\Livewire\Chat\Group\Join\Lobby;
use Wirechat\Wirechat\Livewire\Chat\Group\Join\Requests;
use Wirechat\Wirechat\Livewire\Chat\Group\Links\Links;
use Wirechat\Wirechat\Livewire\Chat\Group\Links\Send;
use Wirechat\Wirechat\Livewire\Chat\Group\Members\AddMembers;
use Wirechat\Wirechat\Livewire\New\Chat as NewChat;
use Wirechat\Wirechat\Livewire\New\Group as NewGroup;
use Wirechat\Wirechat\Models\Conversation;
use Wirechat\Wirechat\Models\JoinRequest;
use Wirechat\Wirechat\Models\Message;

beforeEach(function () {
    // The dialogs answer 403 while the panel has their action off.
    testPanelProvider()->createChatAction()->createGroupAction();
    testPanelProvider()->groupInvitations(true)->registerRoutes(true);
});

afterEach(function () {
    testPanelProvider()->maxGroupMembers(1000);
});

/** A group with a pending join request made through its primary link. */
function securityJoinRequest(): array
{
    $owner = User::factory()->create();
    $guest = User::factory()->create();
    $conversation = $owner->createGroup('g');
    $conversation->group->forceFill(['admins_must_approve_new_members' => true])->save();
    Livewire::actingAs($owner)->test(Links::class, ['conversation' => $conversation]);
    $invite = $conversation->group->inviteLinks()->firstOrFail();
    $request = $conversation->group->requestToJoin($guest, $invite);

    return [$owner, $guest, $conversation->fresh(), $invite, $request];
}

it('counts the owner when a new group is filled', function () {
    testPanelProvider()->maxGroupMembers(2);
    $owner = User::factory()->create();
    $others = collect(['zed one', 'zed two', 'zed three'])->map(fn ($name) => User::factory()->create(['name' => $name]));
    $others->each(fn ($other) => $owner->createConversationWith($other));

    $component = Livewire::actingAs($owner)->test(NewGroup::class)->set('name', 'g')->set('search', 'zed');
    $others->each(fn ($other) => $component->call('addMember', $other->id, $other->getMorphClass()));
    $component->call('create');

    expect(Conversation::query()->where('type', 'group')->firstOrFail()->participants()->count())->toBe(2);
});

it('does not trust a member count sent by the browser', function () {
    testPanelProvider()->maxGroupMembers(2);
    $owner = User::factory()->create();
    $x = User::factory()->create(['name' => 'zed one']);
    $y = User::factory()->create(['name' => 'zed two']);
    $owner->createConversationWith($x);
    $owner->createConversationWith($y);
    $conversation = $owner->createGroup('g');
    $component = Livewire::actingAs($owner)->test(AddMembers::class, ['conversation' => $conversation]);

    expect(fn () => $component->set('exitingMembersCount', -100))->toThrow(Exception::class);
    $component->set('search', 'zed')
        ->call('toggleMember', $x->id, $x->getMorphClass())
        ->call('toggleMember', $y->id, $y->getMorphClass())
        ->call('save');

    expect($conversation->participants()->count())->toBe(2);
});

it('applies the member limit to joining through a link', function () {
    testPanelProvider()->maxGroupMembers(1);
    $owner = User::factory()->create();
    $conversation = $owner->createGroup('g');
    Livewire::actingAs($owner)->test(Links::class, ['conversation' => $conversation]);
    $invite = $conversation->group->inviteLinks()->firstOrFail();

    Livewire::actingAs(User::factory()->create())->test(Lobby::class, ['token' => $invite->token])->call('proceed');

    expect($conversation->participants()->count())->toBe(1)
        ->and($invite->fresh()->usages)->toBe(0);
});

it('applies the member limit to approving join requests', function (string $method) {
    [$owner, , $conversation, , $request] = securityJoinRequest();
    testPanelProvider()->maxGroupMembers(1);

    $component = Livewire::actingAs($owner)->test(Requests::class, ['conversation' => $conversation]);
    $method === 'approve' ? $component->call('approve', $request->id) : $component->call('approveAll');

    expect($conversation->participants()->count())->toBe(1)
        ->and($request->fresh()->status->value)->toBe('pending');
})->with(['approve', 'approveAll']);

it('refuses to approve a request whose link no longer works', function (array $change, string $method) {
    [$owner, $guest, $conversation, $invite, $request] = securityJoinRequest();
    $invite->forceFill($change)->save();

    $component = Livewire::actingAs($owner)->test(Requests::class, ['conversation' => $conversation]);
    $method === 'approve' ? $component->call('approve', $request->id) : $component->call('approveAll');

    expect($guest->belongsToConversation($conversation->fresh()))->toBeFalse()
        ->and($request->fresh()->status->value)->toBe('pending');
})->with([
    'revoked' => [['revoked_at' => '2000-01-01 00:00:00']],
    'expired' => [['expires_at' => '2000-01-01 00:00:00']],
    'used up' => [['limit' => 1, 'usages' => 1]],
])->with(['approve', 'approveAll']);

it('still approves a request whose link works', function () {
    [$owner, $guest, $conversation, $invite, $request] = securityJoinRequest();

    Livewire::actingAs($owner)->test(Requests::class, ['conversation' => $conversation])->call('approve', $request->id);

    expect($guest->belongsToConversation($conversation->fresh()))->toBeTrue()
        ->and($invite->fresh()->usages)->toBe(1);
});

it('does not use a link past its limit from a lobby that was already open', function () {
    $owner = User::factory()->create();
    $conversation = $owner->createGroup('g');
    Livewire::actingAs($owner)->test(Links::class, ['conversation' => $conversation]);
    $invite = $conversation->group->inviteLinks()->firstOrFail();
    $invite->forceFill(['limit' => 1])->save();
    $second = Livewire::actingAs(User::factory()->create())->test(Lobby::class, ['token' => $invite->token]);
    $invite->markUsed();

    $second->call('proceed');

    expect($conversation->participants()->count())->toBe(1)
        ->and($invite->fresh()->usages)->toBe(1);
});

it('keeps the avatar URL in one escaped image attribute and out of scripts', function () {
    $src = "x');window.PWNED=1;('".'" & <quoted>';
    $html = Blade::render('<x-wirechat::avatar :src="$src" />', ['src' => $src]);
    $document = HTMLDocument::createFromString($html, LIBXML_NOERROR, 'UTF-8');

    expect($document->querySelectorAll('img')->length)->toBe(1)
        ->and($document->querySelector('img')->getAttribute('src'))->toBe($src)
        ->and($html)->toContain('src="'.e($src).'"')
        ->and(substr_count($html, 'window.PWNED'))->toBe(1);
});

it('limits the length of a new message', function () {
    $a = User::factory()->create();
    $conversation = $a->createConversationWith(User::factory()->create());
    testPanelProvider()->maxMessageLength(10);
    $component = Livewire::actingAs($a)->test(Chat::class, ['conversation' => $conversation->id]);

    $component->set('body', str_repeat('a', 11))->call('sendMessage')->assertHasErrors('body');
    expect(Message::count())->toBe(0);

    $component->set('body', str_repeat('ü', 10))->call('sendMessage')->assertHasNoErrors();
    expect(Message::count())->toBe(1);
    testPanelProvider()->maxMessageLength(1700);
});

it('limits the length of an edited message', function () {
    testPanelProvider()->editMessageAction()->maxMessageLength(10);
    $a = User::factory()->create();
    $conversation = $a->createConversationWith(User::factory()->create());
    $message = $a->sendMessageTo($conversation, 'short');

    Livewire::actingAs($a)->test(Chat::class, ['conversation' => $conversation->id])
        ->call('startEditingMessage', encrypt($message->id))
        ->set('editBody', str_repeat('a', 11))->call('updateMessage')
        ->assertHasErrors('editBody');

    expect($message->fresh()->body)->toBe('short');
    testPanelProvider()->editMessageAction(false);
    testPanelProvider()->maxMessageLength(1700);
});

it('rate limits new chats', function () {
    config(['wirechat.rate_limits.chats' => 1]);
    $user = User::factory()->create();
    $one = User::factory()->create(['name' => 'zed one']);
    $two = User::factory()->create(['name' => 'zed two']);

    foreach ([$one, $two] as $peer) {
        Livewire::actingAs($user)->test(NewChat::class)->set('search', 'zed')
            ->call('createConversation', $peer->id, $peer->getMorphClass());
    }

    expect(Conversation::count())->toBe(1);
});

it('rate limits new groups', function () {
    config(['wirechat.rate_limits.groups' => 1]);
    $user = User::factory()->create();

    foreach (['one', 'two'] as $name) {
        Livewire::actingAs($user)->test(NewGroup::class)->set('name', $name)->call('create');
    }

    expect(Conversation::count())->toBe(1);
});

it('rate limits join requests', function () {
    config(['wirechat.rate_limits.join_requests' => 1]);
    $owner = User::factory()->create();
    $guest = User::factory()->create();
    $tokens = collect(['one', 'two'])->map(function ($name) use ($owner) {
        $conversation = $owner->createGroup($name);
        $conversation->group->forceFill(['admins_must_approve_new_members' => true])->save();
        Livewire::actingAs($owner)->test(Links::class, ['conversation' => $conversation]);

        return $conversation->group->inviteLinks()->firstOrFail()->token;
    });

    $tokens->each(fn ($token) => Livewire::actingAs($guest)->test(Lobby::class, ['token' => $token])->call('proceed'));

    expect(JoinRequest::count())->toBe(1);
});

it('stops sending invite links at the rate limit and reports the rest', function () {
    config(['wirechat.rate_limits.invites' => 1]);
    $owner = User::factory()->create();
    $peers = collect(['zed one', 'zed two'])->map(fn ($name) => User::factory()->create(['name' => $name]));
    $conversation = $owner->createGroup('g');
    Livewire::actingAs($owner)->test(Links::class, ['conversation' => $conversation]);
    $invite = $conversation->group->inviteLinks()->firstOrFail();

    $component = Livewire::actingAs($owner)
        ->test(Send::class, ['conversation' => $conversation, 'invite' => $invite])
        ->set('search', 'zed');
    $peers->each(fn ($peer) => $component->call('toggleMember', $peer->id, $peer->getMorphClass()));
    $component->call('save')->assertDispatched('wirechat-toast', type: 'warning');

    expect(Message::count())->toBe(1);
});
