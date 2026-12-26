<?php

use App\Models\Admin;
use App\Models\User;
use Illuminate\Support\Facades\Queue;
use Livewire\Livewire;
use Wirechat\Wirechat\Livewire\Chat\Chat;
use Wirechat\Wirechat\Livewire\Chats\Chats;
use Wirechat\Wirechat\Models\Conversation;
use Wirechat\Wirechat\Models\Participant;
use Wirechat\Wirechat\Tests\Support\OwnLastMessageConversation;
use Wirechat\Wirechat\Tests\Support\PerformanceFixtures;
use Wirechat\Wirechat\Tests\Support\QueryProbe;

it('resolves private senders once while keeping the sender, account, actions and group state complete', function () {
    Queue::fake();
    $me = User::factory()->create();
    $peer = Admin::factory()->create(['id' => $me->id]);
    $private = $me->createConversationWith($peer);
    PerformanceFixtures::messages($private->participant($peer), 2);
    $mine = $me->createConversationWith($me);
    PerformanceFixtures::messages($mine->participant($me), 1);
    $group = $me->createGroup('Several authors');
    PerformanceFixtures::messages($group->addParticipant($peer), 1);
    $group->addParticipant(User::factory()->create());
    $this->actingAs($me);

    $list = new Chats;
    $list->initializePanel(testPanelProvider()->getId());
    [$rows, $trace] = app(QueryProbe::class)->measure(fn () => $list->conversations()->keyBy('id'), profile: true);
    expect($rows)->toHaveCount(3)
        ->and($rows[$group->id]->relationLoaded('participants'))->toBeFalse()
        ->and($rows[$group->id]->lastMessage->sendable->is($peer))->toBeTrue()
        ->and($rows[$mine->id]->lastMessage->sendable->is($me))->toBeTrue()
        ->and($rows[$private->id]->peer_participant->participantable->is($peer))->toBeTrue()
        ->and($rows[$private->id]->auth_participant->participantable->is($me))->toBeTrue()
        ->and($rows[$private->id]->lastMessage->participant->getAttributes())->toHaveKeys(['role', 'last_active_at', 'exited_at'])
        ->and($rows[$private->id]->participants->every(fn ($p) => $p->relationLoaded('actions')))->toBeTrue();
    foreach ([Conversation::class, Participant::class, Admin::class, User::class] as $class) {
        expect($trace['hydration'][$class]['repeated'])->toBe(0, $class);
    }
});

it('preserves host last message rules when preparing a page', function () {
    config(['wirechat.models.conversation' => OwnLastMessageConversation::class]);
    [$me, $peer] = User::factory(2)->create()->all();
    $chat = $me->createConversationWith($peer, 'By date');
    $new = $chat->messages()->forceCreate([
        'participant_id' => $chat->participant($peer)->id, 'body' => 'By id', 'created_at' => now()->subYear(),
    ]);
    expect($new->id)->toBe(2);
    Livewire::actingAs($me)->test(Chats::class)->assertSee('By id')->assertDontSee('By date');
});

it('reuses the two complete private participants for messages and replies on initial load only', function () {
    Queue::fake();
    $me = User::factory()->create();
    $peer = Admin::factory()->create(['id' => $me->id]);
    $conversation = $me->createConversationWith($peer);
    $this->actingAs($me);
    $parent = $me->sendMessageTo($conversation, 'Earlier');
    $reply = $peer->sendMessageTo($conversation, 'Reply');
    $reply->update(['reply_id' => $parent->id]);
    [$dialog, $profile] = app(QueryProbe::class)->measure(fn () => Livewire::test(
        Chat::class, ['conversation' => $conversation->id]
    ), profile: true);
    $message = $dialog->get('loadedMessages')->collapse()->last();
    expect($message->participant->participantable->is($peer))->toBeTrue()
        ->and($message->parent->participant->participantable->is($me))->toBeTrue()
        ->and($profile['hydration'][Participant::class]['count'])->toBe(2)
        ->and($profile['hydration'][Admin::class]['count'])->toBe(1)
        ->and($profile['hydration'][User::class]['count'])->toBe(1);
    $peer->update(['name' => 'Changed']);
    $dialog->call('$refresh');
    expect($dialog->get('loadedMessages')->collapse()->last()->participant->participantable->name)->toBe('Changed');
});
