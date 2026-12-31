<?php

namespace Wirechat\Wirechat\View\Composers;

use Livewire\Component;
use Wirechat\Wirechat\Facades\Wirechat;
use Wirechat\Wirechat\Ui\Presenters\ChatListScreenPresenter;
use Wirechat\Wirechat\Ui\Presenters\ChatScreenPresenter;
use Wirechat\Wirechat\Ui\Screen;
use Wirechat\Wirechat\Ui\Screens;

/**
 * pages.chats, pages.chat and their component twins: what the Vue chat list and the
 * Vue chat start from. Null where the page draws the Livewire screen.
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
            return ['vueList' => null, 'vueChat' => null];
        }

        $panel = $component !== null && method_exists($component, 'panel') ? $component->panel() : Wirechat::currentPanel();
        $viewer = auth()->user();
        $selected = is_object($chat) ? $chat->getKey() : $chat;
        $selected = $selected === null ? null : (string) $selected;
        $viewerKey = (string) $panel->authenticatedViewerKey();
        $componentId = (string) $component?->getId();
        // The page of a chat closed behind its PIN keeps the Livewire lock screen, and the
        // list beside it then opens every chat by a page load.
        $drawsChat = $drawsChat && ! ($data['chatLocked'] ?? false);

        return [
            'vueList' => ['panel' => $panel] + app(ChatListScreenPresenter::class)->present(
                $panel, $viewer, $componentId, $viewerKey, $drawsChat, $selected,
            ),
            'vueChat' => $drawsChat
                ? ['panel' => $panel, 'open' => $selected !== null] + app(ChatScreenPresenter::class)->present(
                    $panel, $viewer, $componentId, $viewerKey, $selected,
                )
                : null,
        ];
    }
}
