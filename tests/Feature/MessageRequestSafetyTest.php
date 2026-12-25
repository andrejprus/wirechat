<?php

use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Queue;
use Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException;
use Livewire\Livewire;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Wirechat\Wirechat\Events\NotifyParticipant;
use Wirechat\Wirechat\Facades\Wirechat;
use Wirechat\Wirechat\Jobs\NotifyParticipants;
use Wirechat\Wirechat\Livewire\Chat\Chat;
use Wirechat\Wirechat\Livewire\Chat\Group\Links\Send;
use Wirechat\Wirechat\Models\Conversation;
use Wirechat\Wirechat\Models\Invite;
use Workbench\App\Models\User;

beforeEach(function () {
    testPanelProvider()->registerRoutes(true);
    testPanelProvider()->groupInvitations(true);
    testPanelProvider()->messageRequests(true)->heart();
});

function sendInviteLinkViaChat(User $sender, User $recipient): void
{
    $group = $sender->createGroup('Safety');
    $invite = $group->group->inviteLinks()->create([
        'panel_id' => testPanelProvider()->getId(),
        'created_by_id' => $sender->getKey(),
        'created_by_type' => $sender->getMorphClass(),
        'token' => Invite::generateToken(),
        'is_primary' => true,
    ]);

    Livewire::actingAs($sender)
        ->test(Send::class, ['conversation' => $group, 'invite' => $invite, 'panel' => testPanelProvider()->getId()])
        ->set('search', $recipient->name)
        ->call('toggleMember', $recipient->getKey(), $recipient->getMorphClass())
        ->call('save')
        ->assertDispatched('refresh-chats');
}

function privateConversations()
{
    return Wirechat::conversationModelClass()::withoutGlobalScopes()->where('type', 'private')->get();
}

test('an invite link sent to a stranger arrives as a message request', function () {
    Event::fake([NotifyParticipant::class]);
    Queue::fake();
    $sender = User::factory()->create();
    $stranger = User::factory()->create(['name' => 'Invite Stranger']);

    sendInviteLinkViaChat($sender, $stranger);

    $conversation = privateConversations()->sole();

    expect($conversation->hasPendingMessageRequestFor($stranger))->toBeTrue()
        ->and($stranger->belongsToConversation($conversation))->toBeFalse()
        ->and($conversation->messages()->withoutGlobalScopes()->count())->toBe(1);

    Event::assertDispatched(NotifyParticipant::class, fn ($event) => (string) $event->participantId === (string) $stranger->getKey());
    Queue::assertNotPushed(NotifyParticipants::class);
});

test('an invite link sent to an existing contact reuses the chat without a request', function () {
    Queue::fake();
    $sender = User::factory()->create();
    $friend = User::factory()->create(['name' => 'Invite Friend']);
    $existing = $sender->createConversationWith($friend);

    sendInviteLinkViaChat($sender, $friend);

    expect(privateConversations()->sole()->getKey())->toBe($existing->getKey())
        ->and($existing->messageRequests()->count())->toBe(0)
        ->and($existing->messages()->count())->toBe(1);

    Queue::assertPushed(NotifyParticipants::class);
});

test('an invite link opens a direct chat when message requests are disabled', function () {
    Queue::fake();
    testPanelProvider()->messageRequests(false);
    $sender = User::factory()->create();
    $stranger = User::factory()->create(['name' => 'Invite Direct']);

    sendInviteLinkViaChat($sender, $stranger);

    $conversation = privateConversations()->sole();

    expect($stranger->belongsToConversation($conversation))->toBeTrue()
        ->and($conversation->messageRequests()->count())->toBe(0);
});

test('a blocked sender cannot send a like by calling the action directly', function () {
    $sender = User::factory()->create();
    $recipient = User::factory()->create();
    $conversation = $sender->createConversationWith($recipient);

    User::$wirechatMessageDenyList[(string) $sender->getKey()] = [(string) $recipient->getKey()];

    Livewire::actingAs($sender)->test(Chat::class, ['conversation' => $conversation->id])
        ->call('sendLike')
        ->assertStatus(403);

    expect($conversation->messages()->count())->toBe(0);
});

test('a pending recipient cannot reply or mark the thread before accepting', function (string $action) {
    $sender = User::factory()->create();
    $recipient = User::factory()->create();
    $conversation = $sender->sendMessageRequestTo($recipient);
    $sender->sendMessageTo($conversation, 'Hello');

    Livewire::actingAs($recipient)->test(Chat::class, ['conversation' => $conversation->id])
        ->set('body', 'Reply')
        ->call($action)
        ->assertStatus(403);

    expect($conversation->messages()->withoutGlobalScopes()->count())->toBe(1)
        ->and($conversation->participants()->count())->toBe(1);
})->with(['sendMessage', 'sendLike']);

test('a sender cannot accept their own request', function () {
    $sender = User::factory()->create();
    $recipient = User::factory()->create();
    $conversation = $sender->sendMessageRequestTo($recipient);

    Livewire::actingAs($sender)->test(Chat::class, ['conversation' => $conversation->id])
        ->tap(fn ($chat) => expect(fn () => $chat->set('canRespondToMessageRequest', true))
            ->toThrow(CannotUpdateLockedPropertyException::class))
        ->call('acceptMessageRequest')
        ->assertStatus(403);

    $conversation = Conversation::findOrFail($conversation->getKey());

    // The model refuses too, whatever the component believes.
    expect(fn () => $conversation->acceptMessageRequestFor($sender))->toThrow(HttpException::class);

    expect($conversation->participants()->count())->toBe(1)
        ->and($conversation->hasPendingMessageRequestFor($recipient))->toBeTrue();
});
