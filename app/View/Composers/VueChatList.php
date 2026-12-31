<?php

namespace Wirechat\Wirechat\View\Composers;

use Livewire\Component;
use Wirechat\Wirechat\Facades\Wirechat;
use Wirechat\Wirechat\Ui\Presenters\ChatListScreenPresenter;
use Wirechat\Wirechat\Ui\Screen;
use Wirechat\Wirechat\Ui\Screens;

/**
 * pages.chats, pages.chat and their component twins: what the Vue chat list starts
 * from. Null where the page draws the Livewire list.
 */
class VueChatList extends Composer
{
    #[\Override]
    protected function data(array $data, ?Component $component): array
    {
        $screens = app(Screens::class);
        $chat = request()->route('conversation');
        $drawsChat = $screens->draws(Screen::Chat);

        // Beside an open chat the list is Vue only with the chat: the two are one app.
        if (! $screens->draws(Screen::ChatList) || ($chat !== null && ! $drawsChat)) {
            return ['vueList' => null];
        }

        $panel = $component !== null && method_exists($component, 'panel') ? $component->panel() : Wirechat::currentPanel();
        $viewer = auth()->user();
        $selected = is_object($chat) ? $chat->getKey() : $chat;

        return ['vueList' => ['panel' => $panel] + app(ChatListScreenPresenter::class)->present(
            $panel,
            $viewer,
            (string) $component?->getId(),
            (string) $panel->authenticatedViewerKey(),
            $drawsChat,
            $selected === null ? null : (string) $selected,
        )];
    }
}
