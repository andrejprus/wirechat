<?php

namespace Wirechat\Wirechat\Ui\Presenters;

use Wirechat\Wirechat\Panel;

/**
 * What the chat list shows besides its header, chips and rows.
 */
class ChatListPresenter
{
    /**
     * Where the search of all chats asks, and where its results lead.
     *
     * @return array{searchUrl: string, chatUrl: string, isWidget: bool}
     */
    public function messageSearch(Panel $panel, bool $widget): array
    {
        return [
            'searchUrl' => route('wirechat.search.'.$panel->getId(), [], false),
            'chatUrl' => $panel->chatUrl('__chat__', false),
            'isWidget' => $widget,
        ];
    }

    /**
     * Why a list without chats has none.
     *
     * @return array{icon: 'search'|'chat', title: string, hint: ?string}
     */
    public function emptyState(bool $searching, bool $archive, bool $filtered): array
    {
        return [
            'icon' => $searching ? 'search' : 'chat',
            'title' => (string) __(match (true) {
                $searching => 'wirechat::chats.labels.no_conversations_found',
                $archive => 'wirechat::lists.empty_archive',
                $filtered => 'wirechat::lists.empty_filter',
                default => 'wirechat::chats.labels.no_conversations_yet',
            }),
            'hint' => $searching ? (string) __('wirechat::search.chats_hint') : null,
        ];
    }
}
