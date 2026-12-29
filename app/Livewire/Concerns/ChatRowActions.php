<?php

namespace Wirechat\Wirechat\Livewire\Concerns;

use Closure;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Wirechat\Wirechat\Actions\Chats\ArchiveChat;
use Wirechat\Wirechat\Actions\Chats\MarkChat;
use Wirechat\Wirechat\Actions\Chats\MuteChat;
use Wirechat\Wirechat\Actions\Chats\RemoveChat;
use Wirechat\Wirechat\Actions\Chats\ToggleChatList;
use Wirechat\Wirechat\Actions\Groups\LeaveGroup;
use Wirechat\Wirechat\Models\Conversation;
use Wirechat\Wirechat\Services\ChatLocks;
use Wirechat\Wirechat\Services\ChatRowMenu;

/**
 * What the menu of a listed chat offers and does. Ids come from the browser, so
 * every action finds the chat again and checks what this user may do with it.
 */
trait ChatRowActions
{
    use SendsToasts;

    /** @return array{actions: list<string>, lists: list<array{id: int, icon: string, name: string, depth: int, in: bool}>}|null */
    public function chatMenu(mixed $id): ?array
    {
        $chat = $this->menuChat($id);

        if (! $chat) {
            return null;
        }

        $actions = $this->chatMenuActions($chat);

        return ['actions' => $actions, 'lists' => in_array('lists', $actions, true) ? $this->chatMenuLists($chat) : []];
    }

    /** Puts the chat into one of the viewer's lists, or takes it out. */
    public function toggleChatList(mixed $id, mixed $list): void
    {
        app(ToggleChatList::class)->handle($this->viewer(), $list, $this->offeredChat($id));
        $this->contactListsChanged();
        $this->notifyDone(__('wirechat::toasts.chat_listed'));
    }

    private function viewer(): Model
    {
        $viewer = auth()->user();
        abort_unless($viewer instanceof Model, 401);

        return $viewer;
    }

    /** @return list<array{id: int, icon: string, name: string, depth: int, in: bool}> */
    private function chatMenuLists(Conversation $chat): array
    {
        return app(ChatRowMenu::class)->lists($this->viewer(), $this->contactLists, $chat);
    }

    public function markChatRead(mixed $id): void
    {
        app(MarkChat::class)->read($this->offeredChat($id));
        $this->refreshLoadedChats();
        $this->notifyDone(__('wirechat::toasts.chat_read'), key: 'chat-read');
    }

    public function markChatUnread(mixed $id): mixed
    {
        $chat = app(MarkChat::class)->unread($this->auth, $this->offeredChat($id));
        $this->refreshLoadedChats();

        // The open chat would read itself again with the next message.
        $this->notifyDone(__('wirechat::toasts.chat_unread'), key: 'chat-read');

        return $this->leaveOpenChat($chat);
    }

    public function muteChat(mixed $id, mixed $duration): void
    {
        app(MuteChat::class)->muteListed($this->auth, $duration, $this->offeredChat($id));
        $this->refreshLoadedChats();
        $this->notifyDone(__('wirechat::toasts.chat_muted'), key: 'chat-mute');
    }

    public function unmuteChat(mixed $id): void
    {
        app(MuteChat::class)->unmuteListed($this->auth, $this->offeredChat($id));
        $this->refreshLoadedChats();
        $this->notifyDone(__('wirechat::toasts.chat_unmuted'), key: 'chat-mute');
    }

    public function archiveChat(mixed $id): void
    {
        app(ArchiveChat::class)->handle($this->auth, true, $this->offeredChat($id));
        $this->refreshLoadedChats();
        $this->notifyDone(__('wirechat::toasts.chat_archived'), key: 'chat-archive');
    }

    public function unarchiveChat(mixed $id): void
    {
        app(ArchiveChat::class)->handle($this->auth, false, $this->offeredChat($id));
        $this->refreshLoadedChats();
        $this->notifyDone(__('wirechat::toasts.chat_unarchived'), key: 'chat-archive');
    }

    /** The chat leaves the top of the list and stays out until something new arrives. */
    public function dismissChatReply(mixed $id): void
    {
        app(MarkChat::class)->dismissReply($this->auth, $this->offeredChat($id));
        $this->refreshLoadedChats();
        $this->notifyDone(__('wirechat::toasts.reply_dismissed'));
    }

    public function clearChat(mixed $id): mixed
    {
        $chat = $this->chatFor($id, 'clear');
        app(RemoveChat::class)->clear($this->panel(), $this->auth, $chat, $chat->participant($this->auth));
        $this->refreshLoadedChats();

        $this->notifyDone(__('wirechat::toasts.chat_cleared'));

        return $this->leaveOpenChat($chat);
    }

    public function deleteChat(mixed $id): mixed
    {
        $chat = $this->chatFor($id, 'delete');
        app(RemoveChat::class)->delete($this->panel(), $this->auth, $chat, $chat->participant($this->auth));
        $this->chatDeleted($chat->getKey());

        $this->notifyDone(__('wirechat::toasts.chat_deleted'));

        return $this->leaveOpenChat($chat);
    }

    public function leaveChat(mixed $id): mixed
    {
        $chat = $this->chatFor($id, 'leave');
        app(LeaveGroup::class)->handle($this->auth, $chat);
        $this->chatDeleted($chat->getKey());

        $this->notifyDone(__('wirechat::toasts.chat_left'));

        return $this->leaveOpenChat($chat);
    }

    public function lockChat(mixed $id): mixed
    {
        $chat = $this->chatFor($id, 'lock');
        $locks = app(ChatLocks::class);
        $lock = $locks->find($chat->getKey(), $this->auth) ?? abort(404);
        $locks->lock($lock);

        return $this->leaveOpenChat($chat);
    }

    protected function menuChat(mixed $id): ?Conversation
    {
        return app(ChatRowMenu::class)->chat($this->panel(), auth()->user(), $id);
    }

    /** @return list<string> */
    protected function chatMenuActions(Conversation $chat): array
    {
        return app(ChatRowMenu::class)->actions($this->panel(), $this->viewer(), $chat, fn (): Collection => $this->contactLists);
    }

    private function chatFor(mixed $id, string $action): Conversation
    {
        return app(ChatRowMenu::class)->entry($this->menuChat($id), $action, $this->chatMenuActions(...));
    }

    /** @return Closure(string): Conversation the chat of this row, for the entry an action asks for */
    private function offeredChat(mixed $id): Closure
    {
        return fn (string $entry): Conversation => $this->chatFor($id, $entry);
    }

    /** The chat on screen cannot stay once it was cleared, deleted, left or set to unread. */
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
