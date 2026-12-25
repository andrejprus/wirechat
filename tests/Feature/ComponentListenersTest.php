<?php

use Livewire\Features\SupportEvents\SupportEvents;
use Livewire\Livewire;
use Workbench\App\Models\User;

function listenersOf(User $user, string $component, array $arguments = []): array
{
    return SupportEvents::getListenerEventNames(Livewire::actingAs($user)->test($component, $arguments)->instance());
}

test('the dialog hosts and the widget keep the public events other code dispatches', function (string $component, array $events) {
    expect(listenersOf(User::factory()->create(), $component))->toContain(...$events);
})->with([
    ['wirechat.modal', ['openWirechatModal', 'destroyWirechatModal']],
    ['wirechat.chat.drawer', ['openChatDrawer', 'destroyChatDrawer']],
    ['wirechat.chats.drawer', ['openChatListDrawer', 'destroyChatListDrawer']],
    ['wirechat', ['openChatWidget', 'open-chat', 'destroyChatWidget', 'closeChatWidget']],
    ['wirechat.chats', ['refresh', 'hardRefresh', 'refresh-chats', 'chat-deleted', 'chat-exited']],
]);

test('the chat keeps its events and resolves its broadcast channel', function () {
    $user = User::factory()->create();
    $conversation = $user->createConversationWith(User::factory()->create());
    $channel = "echo-private:test.conversation.{$conversation->id},.Wirechat\\Wirechat\\Events\\";

    expect(listenersOf($user, 'wirechat.chat', ['conversation' => $conversation->id]))
        ->toContain('refresh', 'open-attachment', $channel.'MessageCreated', $channel.'MessageDeleted');
});
