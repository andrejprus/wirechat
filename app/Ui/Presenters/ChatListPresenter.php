<?php

namespace Wirechat\Wirechat\Ui\Presenters;

use Wirechat\Wirechat\Events\MessageDeleted;
use Wirechat\Wirechat\Events\MessageRequestUpdated;
use Wirechat\Wirechat\Events\NotifyParticipant;
use Wirechat\Wirechat\Panel;

/**
 * What the chat list shows besides its header, chips and rows.
 */
class ChatListPresenter
{
    /**
     * What of the list another action can change. The last two are the viewer's own doing in
     * another tab or on another device.
     *
     * @var array{participant: list<string>}
     */
    public const array LIVE_SCOPES = ['participant' => ['membership', 'join-request', 'details', 'own-message', 'own-hidden']];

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
     * The participant events after which the list is read again, on a panel that broadcasts.
     *
     * @return list<class-string>
     */
    public function notificationEvents(Panel $panel): array
    {
        return array_values(array_filter([
            NotifyParticipant::class,
            $panel->hasDeleteAnyMessageInPrivateChats() ? MessageDeleted::class : null,
            $panel->hasMessageRequests() ? MessageRequestUpdated::class : null,
        ]));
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
