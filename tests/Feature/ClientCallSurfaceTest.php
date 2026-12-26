<?php

use App\Models\User;
use Livewire\Features\SupportComputed\CannotCallComputedDirectlyException;
use Livewire\Features\SupportLifecycleHooks\DirectlyCallingLifecycleHooksNotAllowedException;
use Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException;
use Livewire\Livewire;
use Wirechat\Wirechat\Livewire\Chat\Chat;
use Wirechat\Wirechat\Livewire\Chat\Group\Info;
use Wirechat\Wirechat\Livewire\Chats\Chats;

beforeEach(function () {
    $this->owner = User::factory()->create();
    $this->group = $this->owner->createGroup('My Group');
});

test('the browser cannot call the termination helper', function (string $method) {
    Livewire::actingAs($this->owner)->test(Chat::class, ['conversation' => $this->group->id])
        ->call($method, 'https://example.com')
        ->assertForbidden()
        ->assertNoRedirect();
})->with(['handleComponentTermination', 'HANDLECOMPONENTTERMINATION']);

test('the component still ends a chat through it', function () {
    testPanelProvider()->deleteChatAction();
    $chat = $this->owner->createConversationWith(User::factory()->create());

    Livewire::actingAs($this->owner)->test(Chat::class, ['conversation' => $chat->id])
        ->call('deleteConversation')
        ->assertRedirect(testPanelProvider()->chatsUrl());
});

test('the member count is not writable from the browser', function () {
    Livewire::actingAs($this->owner)->test(Info::class, ['conversation' => $this->group])
        ->set('totalParticipants', 99);
})->throws(CannotUpdateLockedPropertyException::class);

test('panel and history hooks cannot be replayed as client actions', function (string $method) {
    Livewire::actingAs($this->owner)->test(Chat::class, ['conversation' => $this->group->id])
        ->call($method);
})->with(['bootHasPanel', 'mountHasPanel', 'hydrateLoadedMessages', 'dehydrateHasPanel'])
    ->throws(DirectlyCallingLifecycleHooksNotAllowedException::class);

test('computed identities and lists cannot be returned as action results', function (string $method) {
    Livewire::actingAs($this->owner)->test(Chats::class)->call($method);
})->with(['auth', 'panel', 'conversations'])->throws(CannotCallComputedDirectlyException::class);
