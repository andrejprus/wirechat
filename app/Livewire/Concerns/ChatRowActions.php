<?php

namespace Wirechat\Wirechat\Livewire\Concerns;

use Wirechat\Wirechat\Facades\Wirechat;
use Wirechat\Wirechat\Models\Conversation;
use Wirechat\Wirechat\Support\Access;

/**
 * What the menu of a listed chat offers and does. Ids come from the browser, so
 * every action finds the chat again and checks what this user may do with it.
 */
trait ChatRowActions
{
    /** @return array{actions: list<string>}|null */
    public function chatMenu(mixed $id): ?array
    {
        $chat = $this->menuChat($id);

        return $chat ? ['actions' => $this->chatMenuActions($chat)] : null;
    }

    public function markChatRead(mixed $id): void
    {
        $this->chatFor($id, 'read')->markAsRead();
        $this->refreshLoadedChats();
    }

    public function clearChat(mixed $id): mixed
    {
        $chat = $this->chatFor($id, 'clear');
        $chat->clearFor($this->auth);
        $this->refreshLoadedChats();

        return $this->leaveOpenChat($chat);
    }

    public function deleteChat(mixed $id): mixed
    {
        $chat = $this->chatFor($id, 'delete');
        $chat->deleteFor($this->auth);
        $this->chatDeleted($chat->getKey());

        return $this->leaveOpenChat($chat);
    }

    public function leaveChat(mixed $id): mixed
    {
        $chat = $this->chatFor($id, 'leave');
        $this->auth->exitConversation($chat);
        $this->chatDeleted($chat->getKey());

        return $this->leaveOpenChat($chat);
    }

    protected function menuChat(mixed $id): ?Conversation
    {
        abort_unless(auth()->check(), 401);
        abort_unless($this->auth->canAccessWirechatPanel($this->panel()), 403);

        if (! is_int($id) && ! is_string($id)) {
            return null;
        }

        $chat = Wirechat::conversationModelClass()::query()->find($id);

        return $chat && $this->auth->belongsToConversation($chat) && Access::conversation($this->auth, 'viewChat', $chat) ? $chat : null;
    }

    /** @return list<string> */
    protected function chatMenuActions(Conversation $chat): array
    {
        $panel = $this->panel();
        // A request that waits for an answer is neither cleared nor deleted.
        $own = ! $chat->isGroup() && ! $chat->hasActiveMessageRequest();

        return array_keys(array_filter([
            'open' => true,
            'read' => $panel->hasUnreadIndicator() && $this->auth->getUnreadCount($chat) > 0,
            'search' => $panel->hasMessageSearch(),
            'info' => $chat->isGroup() || ! $chat->hasActiveMessageRequest(),
            'clear' => $own && $panel->hasClearChatAction(),
            'delete' => $own && $panel->hasDeleteChatAction(),
            'leave' => $chat->isGroup() && ! $this->auth->isOwnerOf($chat),
        ]));
    }

    private function chatFor(mixed $id, string $action): Conversation
    {
        $chat = $this->menuChat($id);
        abort_unless($chat && in_array($action, $this->chatMenuActions($chat), true), 403);

        return $chat;
    }

    /** The chat on screen cannot stay once it was cleared, deleted or left. */
    private function leaveOpenChat(Conversation $chat): mixed
    {
        if ((string) $this->selectedConversationId !== (string) $chat->getKey()) {
            return null;
        }

        $this->selectedConversationId = null;

        return $this->handleComponentTermination(
            redirectRoute: $this->panel()->chatsUrl(),
            events: [['close-chat', ['conversation' => $chat->getKey()]]],
        );
    }
}
