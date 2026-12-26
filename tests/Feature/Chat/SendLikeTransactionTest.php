<?php

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Queue;
use Livewire\Livewire;
use Wirechat\Wirechat\Events\MessageCreated;
use Wirechat\Wirechat\Facades\Wirechat;
use Wirechat\Wirechat\Jobs\NotifyParticipants;
use Wirechat\Wirechat\Livewire\Chat\Chat;

function likeChat(): array
{
    testPanelProvider()->heart();
    [$user, $peer] = User::factory()->count(2)->create();
    $conversation = $user->createConversationWith($peer);
    $chat = Livewire::actingAs($user)->test(Chat::class, ['conversation' => $conversation->getKey()]);
    Event::fake([MessageCreated::class]);
    Queue::fake();

    return [$chat, $conversation];
}

test('a like that cannot update the conversation leaves no message behind', function () {
    [$chat, $conversation] = likeChat();
    Event::listen('eloquent.saving: '.Wirechat::conversationModelClass(), fn () => throw new RuntimeException('disk full'));

    expect(fn () => $chat->call('sendLike'))->toThrow(Exception::class);

    expect($conversation->messages()->count())->toBe(0);
    Event::assertNotDispatched(MessageCreated::class);
    Queue::assertNotPushed(NotifyParticipants::class);
});

test('a like inside a transaction that rolls back is never broadcast', function () {
    [$chat, $conversation] = likeChat();

    DB::beginTransaction();
    $chat->call('sendLike');
    expect($conversation->messages()->count())->toBe(1);
    DB::rollBack();

    expect($conversation->messages()->count())->toBe(0);
    Event::assertNotDispatched(MessageCreated::class);
    Queue::assertNotPushed(NotifyParticipants::class);
});
