<?php

use App\Models\User;
use Livewire\Livewire;
use Wirechat\Wirechat\Events\MessageCreated;
use Wirechat\Wirechat\Events\MessageDeleted;
use Wirechat\Wirechat\Livewire\Chat\Chat;
use Wirechat\Wirechat\Livewire\Chat\Group\Info;
use Wirechat\Wirechat\Livewire\Chat\Group\Join\Requests;
use Wirechat\Wirechat\Livewire\Chat\Group\Links\Create;
use Wirechat\Wirechat\Livewire\Chat\Group\Members\Members;

/** A broadcast event as the browser delivers it to the component. */
function echoCall(int $conversationId, string $event, array $payload): array
{
    return [
        'method' => '__dispatch',
        'params' => ["echo-private:test.conversation.{$conversationId},.".$event, [$payload]],
        'path' => '',
    ];
}

beforeEach(function () {
    $this->auth = User::factory()->create();
    $this->friend = User::factory()->create(['name' => 'Friend']);
    $this->conversation = $this->auth->createConversationWith($this->friend);
    $this->own = $this->auth->sendMessageTo($this->friend, 'mine');

    $this->chat = Livewire::actingAs($this->auth)->test(Chat::class, ['conversation' => $this->conversation->id]);
});

test('a broadcast event that changes nothing does not render the chat again', function (string $event, Closure $payload) {
    $this->chat->update([echoCall($this->conversation->id, $event, $payload($this))]);

    expect($this->chat->effects)->not->toHaveKey('html');
})->with([
    'a message already shown' => [MessageCreated::class, fn ($test) => [
        'message' => ['id' => $test->own->id, 'conversation_id' => $test->conversation->id],
    ]],
    'another conversation' => [MessageCreated::class, fn ($test) => ['message' => ['id' => 1, 'conversation_id' => 999]]],
    'the deletion of an own message' => [MessageDeleted::class, fn ($test) => [
        'message' => ['id' => $test->own->id, 'conversation_id' => $test->conversation->id, 'participant_id' => $test->own->participant_id],
    ]],
]);

test('an ignored event does not drop the render another call of the request needs', function () {
    $this->chat->update([
        echoCall($this->conversation->id, MessageCreated::class, ['message' => ['id' => 1, 'conversation_id' => 999]]),
        ['method' => '$refresh', 'params' => [], 'path' => ''],
    ]);

    expect($this->chat->effects)->toHaveKey('html');
});

test('an ignored event sent with a changed property still renders', function () {
    $this->chat->update(
        [echoCall($this->conversation->id, MessageCreated::class, ['message' => ['id' => 1, 'conversation_id' => 999]])],
        ['canLoadMore' => true],
    );

    expect($this->chat->effects)->toHaveKey('html');
});

test('a new group name or removed photo refreshes only the chat and the chat list', function (string $action) {
    $group = $this->auth->createGroup('My Group');

    $dialog = Livewire::actingAs($this->auth)->test(Info::class, ['conversation' => $group])
        ->set('groupName', 'New name')
        ->call($action);

    expect(collect($dialog->effects['dispatches'])->map(fn (array $event) => ['name' => $event['name'], 'to' => $event['component'] ?? null])->all())->toBe([
        ['name' => 'refresh', 'to' => 'wirechat.chats'],
        ['name' => 'refresh', 'to' => 'wirechat.chat'],
    ]);
})->with(['updateGroupName', 'deletePhoto']);

test('blocking a member updates the list without a second request', function () {
    $group = $this->auth->createGroup('My Group');
    $participant = $group->addParticipant($this->friend);

    Livewire::actingAs($this->auth)->test(Members::class, ['conversation' => $group])
        ->assertSee('Friend')
        ->call('blockMember', $participant->id)
        ->assertNotDispatched('refresh')
        ->assertDispatched('participantsCountUpdated')
        ->assertDontSee('Friend');
});

test('reviewing all join requests refreshes the group info once', function (string $action) {
    $group = $this->auth->createGroup('My Group');
    testPanelProvider()->groupInvitations();
    $group->group->requestToJoin($this->friend);

    $dialog = Livewire::actingAs($this->auth)->test(Requests::class, ['conversation' => $group])->call($action);

    expect(collect($dialog->effects['dispatches'])->where('name', 'refreshGroupInfo'))->toHaveCount(1);
})->with(['approveAll', 'dismissAll']);

test('typing an invite link name sends no request of its own', function () {
    testPanelProvider()->groupInvitations();
    $group = $this->auth->createGroup('My Group');

    Livewire::actingAs($this->auth)->test(Create::class, ['conversation' => $group])
        ->assertSeeHtml('wire:model="name"')
        ->assertDontSeeHtml('wire:model.live="name"');
});

test('each message id is encrypted once and shared by its actions', function () {
    testPanelProvider()->messageReactions()->editMessageAction()->deleteMessageActions();

    $html = Livewire::actingAs($this->auth)->test(Chat::class, ['conversation' => $this->conversation->id])->html();

    // Reply, edit, delete and the reaction buttons of the one message.
    preg_match_all('/data-message-token="([^"]+)"/', $html, $tokens);
    preg_match_all('/wire:click="(?:setReply|reactToMessage|startEditingMessage|deleteForEveryone|deleteForMe)\(([^,"]+?\))[,)]/', $html, $calls);

    expect($tokens[1])->toHaveCount(1)
        ->and(decrypt($tokens[1][0]))->toBe($this->own->id)
        ->and(substr_count($html, $tokens[1][0]))->toBe(1)
        ->and(count($calls[1]))->toBeGreaterThan(3)
        ->and(array_unique($calls[1]))->toBe(['messageToken($event)']);
});
