<?php

namespace Wirechat\Wirechat\Http\Controllers\Ui;

use Closure;
use Illuminate\Http\Request;
use Wirechat\Wirechat\Actions\Chats\ArchiveChat;
use Wirechat\Wirechat\Actions\Chats\LockChat;
use Wirechat\Wirechat\Actions\Chats\MarkChat;
use Wirechat\Wirechat\Actions\Chats\MuteChat;
use Wirechat\Wirechat\Actions\Chats\RemoveChat;
use Wirechat\Wirechat\Actions\Chats\ToggleChatList;
use Wirechat\Wirechat\Actions\Groups\LeaveGroup;
use Wirechat\Wirechat\Facades\Wirechat;
use Wirechat\Wirechat\Http\Controllers\Ui\Concerns\ReadsWriteInput;
use Wirechat\Wirechat\Livewire\Concerns\ResolvesOwner;
use Wirechat\Wirechat\Models\Conversation;
use Wirechat\Wirechat\Panel;
use Wirechat\Wirechat\Services\ChatRowMenu;
use Wirechat\Wirechat\Services\OpenChat;
use Wirechat\Wirechat\Ui\Presenters\ChatListChipsPresenter;
use Wirechat\Wirechat\Ui\UiResponse;

/**
 * What the menu of a listed chat does. Every write finds the chat again and asks
 * for its entry, as the Livewire list does; the action behind it is the same. A
 * chat behind a PIN keeps the entries that neither read nor destroy it.
 */
class ChatRowController
{
    use ReadsWriteInput;
    use ResolvesOwner;

    public function read(string $conversation): UiResponse
    {
        return $this->row($conversation, function (Closure $offered): UiResponse {
            $chat = app(MarkChat::class)->read($offered);

            return $this->changed($chat)->toast((string) __('wirechat::toasts.chat_read'), key: 'chat-read');
        });
    }

    public function unread(string $conversation): UiResponse
    {
        return $this->row($conversation, function (Closure $offered): UiResponse {
            $chat = app(MarkChat::class)->unread($this->settingsOwner(), $offered);

            // The open chat would read itself again with the next message.
            return $this->closed($chat)->toast((string) __('wirechat::toasts.chat_unread'), key: 'chat-read');
        });
    }

    public function dismissReply(string $conversation): UiResponse
    {
        return $this->row($conversation, function (Closure $offered): UiResponse {
            $chat = app(MarkChat::class)->dismissReply($this->settingsOwner(), $offered);

            return $this->changed($chat)->toast((string) __('wirechat::toasts.reply_dismissed'));
        });
    }

    public function mute(Request $request, string $conversation): UiResponse
    {
        return $this->row($conversation, function (Closure $offered) use ($request): UiResponse {
            $chat = app(MuteChat::class)->muteListed($this->settingsOwner(), $request->input('duration'), $offered);

            return $this->changed($chat)->toast((string) __('wirechat::toasts.chat_muted'), key: 'chat-mute');
        });
    }

    public function unmute(string $conversation): UiResponse
    {
        return $this->row($conversation, function (Closure $offered): UiResponse {
            $chat = app(MuteChat::class)->unmuteListed($this->settingsOwner(), $offered);

            return $this->changed($chat)->toast((string) __('wirechat::toasts.chat_unmuted'), key: 'chat-mute');
        });
    }

    public function archive(string $conversation): UiResponse
    {
        return $this->row($conversation, function (Closure $offered): UiResponse {
            $chat = app(ArchiveChat::class)->handle($this->settingsOwner(), true, $offered);

            return $this->changed($chat)->toast((string) __('wirechat::toasts.chat_archived'), key: 'chat-archive');
        });
    }

    public function unarchive(string $conversation): UiResponse
    {
        return $this->row($conversation, function (Closure $offered): UiResponse {
            $chat = app(ArchiveChat::class)->handle($this->settingsOwner(), false, $offered);

            return $this->changed($chat)->toast((string) __('wirechat::toasts.chat_unarchived'), key: 'chat-archive');
        });
    }

    /** Whether one of the viewer's lists holds the chat: `in` is the wanted state. */
    public function lists(Request $request, string $conversation): UiResponse
    {
        return $this->row($conversation, function (Closure $offered) use ($request): UiResponse {
            $chat = app(ToggleChatList::class)->handle(
                $this->settingsOwner(), $request->input('list'), $offered, $this->wanted($request, 'in'),
            );

            return $this->changed($chat)->event('wirechat-lists-changed')
                ->toast((string) __('wirechat::toasts.chat_listed'));
        });
    }

    public function clear(string $conversation): UiResponse
    {
        return $this->row($conversation, function (Closure $offered, Panel $panel): UiResponse {
            $chat = $offered('clear');
            app(RemoveChat::class)->clear($panel, $this->settingsOwner(), $chat, $chat->participant($this->settingsOwner()));

            return $this->closed($chat)->toast((string) __('wirechat::toasts.chat_cleared'));
        });
    }

    public function delete(string $conversation): UiResponse
    {
        return $this->row($conversation, function (Closure $offered, Panel $panel): UiResponse {
            $chat = $offered('delete');
            app(RemoveChat::class)->delete($panel, $this->settingsOwner(), $chat, $chat->participant($this->settingsOwner()));

            return $this->closed($chat)->event('chat-deleted', ['conversationId' => $chat->getKey()])
                ->toast((string) __('wirechat::toasts.chat_deleted'));
        });
    }

    public function leave(string $conversation): UiResponse
    {
        return $this->row($conversation, function (Closure $offered): UiResponse {
            $chat = $offered('leave');
            app(LeaveGroup::class)->handle($this->settingsOwner(), $chat);

            return $this->closed($chat)->event('chat-deleted', ['conversationId' => $chat->getKey()])
                ->toast((string) __('wirechat::toasts.chat_left'));
        });
    }

    public function lock(string $conversation): UiResponse
    {
        return $this->row($conversation, function (Closure $offered): UiResponse {
            $chat = $offered('lock');
            abort_unless(app(LockChat::class)->handle($this->settingsOwner(), $chat->getKey()), 404);

            return $this->closed($chat);
        });
    }

    /**
     * Runs a write of a row's menu. The write is handed the chat of the row for the
     * entry it asks for, refused where the menu does not offer that entry.
     *
     * @param  Closure(Closure(string): Conversation, Panel): UiResponse  $write
     */
    private function row(string $conversation, Closure $write): UiResponse
    {
        $panel = Wirechat::currentPanel() ?? abort(404);
        $viewer = $this->settingsOwner();
        $menu = app(ChatRowMenu::class);
        $chat = $menu->chat($panel, auth()->user(), $conversation);

        if ($chat !== null) {
            app(OpenChat::class)->mustBeListed($panel, $viewer, $chat);
        }

        return $write(static fn (string $entry): Conversation => $menu->entry(
            $chat,
            $entry,
            static fn (Conversation $found): array => $menu->actions(
                $panel, $viewer, $found, static fn () => app(ChatListChipsPresenter::class)->lists($panel, $viewer),
            ),
        ), $panel);
    }

    /** The list reads its rows again. */
    private function changed(Conversation $chat): UiResponse
    {
        return UiResponse::make(['id' => $chat->getKey()])->event('refresh-chats');
    }

    /** As changed(), and the screen closes the chat if it is the open one. */
    private function closed(Conversation $chat): UiResponse
    {
        return $this->changed($chat)->event('close-chat', ['conversation' => $chat->getKey()]);
    }
}
