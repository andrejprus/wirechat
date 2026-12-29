<?php

namespace Wirechat\Wirechat\Livewire\Concerns;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Wirechat\Wirechat\Models\Conversation;
use Wirechat\Wirechat\Services\AwaitingReply;
use Wirechat\Wirechat\Services\ChatArchive;
use Wirechat\Wirechat\Services\ChatLocks;
use Wirechat\Wirechat\Services\ChatRowMenu;
use Wirechat\Wirechat\Services\ContactLists;
use Wirechat\Wirechat\Support\Access;
use Wirechat\Wirechat\Support\Mute;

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
        $chat = $this->chatFor($id, 'lists');
        $lists = app(ContactLists::class);
        $lists->toggleChat($this->viewer(), $lists->find($this->viewer(), $list), $chat);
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
        $this->chatFor($id, 'read')->markAsRead();
        $this->refreshLoadedChats();
        $this->notifyDone(__('wirechat::toasts.chat_read'), key: 'chat-read');
    }

    public function markChatUnread(mixed $id): mixed
    {
        $chat = $this->chatFor($id, 'unread');
        $chat->markAsUnread($this->auth);
        $this->refreshLoadedChats();

        // The open chat would read itself again with the next message.
        $this->notifyDone(__('wirechat::toasts.chat_unread'), key: 'chat-read');

        return $this->leaveOpenChat($chat);
    }

    public function muteChat(mixed $id, mixed $duration): void
    {
        abort_unless(in_array($duration, Mute::DURATIONS, true), 422);

        $this->setMute($this->chatFor($id, 'mute'), $duration);
        $this->notifyDone(__('wirechat::toasts.chat_muted'), key: 'chat-mute');
    }

    public function unmuteChat(mixed $id): void
    {
        $this->setMute($this->chatFor($id, 'unmute'), null);
        $this->notifyDone(__('wirechat::toasts.chat_unmuted'), key: 'chat-mute');
    }

    private function setMute(Conversation $chat, ?string $duration): void
    {
        $participant = $chat->participant($this->auth);
        abort_if($participant === null, 403);

        Mute::set($participant, $duration);
        $this->refreshLoadedChats();
    }

    public function archiveChat(mixed $id): void
    {
        $this->setArchived($this->chatFor($id, 'archive'), true);
        $this->notifyDone(__('wirechat::toasts.chat_archived'), key: 'chat-archive');
    }

    public function unarchiveChat(mixed $id): void
    {
        $this->setArchived($this->chatFor($id, 'unarchive'), false);
        $this->notifyDone(__('wirechat::toasts.chat_unarchived'), key: 'chat-archive');
    }

    private function setArchived(Conversation $chat, bool $archived): void
    {
        $participant = $chat->participant($this->auth);
        abort_if($participant === null, 403);

        app(ChatArchive::class)->set($participant, $archived);
        $this->refreshLoadedChats();
    }

    /** The chat leaves the top of the list and stays out until something new arrives. */
    public function dismissChatReply(mixed $id): void
    {
        $participant = $this->chatFor($id, 'noreply')->participant($this->auth);
        abort_if($participant === null, 403);

        app(AwaitingReply::class)->dismiss($participant);
        $this->refreshLoadedChats();
        $this->notifyDone(__('wirechat::toasts.reply_dismissed'));
    }

    public function clearChat(mixed $id): mixed
    {
        $chat = $this->chatFor($id, 'clear');
        $chat->clearFor($this->auth);
        $this->refreshLoadedChats();

        $this->notifyDone(__('wirechat::toasts.chat_cleared'));

        return $this->leaveOpenChat($chat);
    }

    public function deleteChat(mixed $id): mixed
    {
        $chat = $this->chatFor($id, 'delete');
        $chat->deleteFor($this->auth);
        $this->chatDeleted($chat->getKey());

        $this->notifyDone(__('wirechat::toasts.chat_deleted'));

        return $this->leaveOpenChat($chat);
    }

    public function leaveChat(mixed $id): mixed
    {
        $chat = $this->chatFor($id, 'leave');
        $this->auth->exitConversation($chat);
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
        abort_unless(auth()->check(), 401);
        abort_unless(Access::panel($this->auth, $this->panel()), 403);

        return app(ChatRowMenu::class)->find($this->viewer(), $id);
    }

    /** @return list<string> */
    protected function chatMenuActions(Conversation $chat): array
    {
        return app(ChatRowMenu::class)->actions($this->panel(), $this->viewer(), $chat, fn (): Collection => $this->contactLists);
    }

    private function chatFor(mixed $id, string $action): Conversation
    {
        $chat = $this->menuChat($id);
        abort_unless($chat && in_array($action, $this->chatMenuActions($chat), true), 403);

        return $chat;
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
