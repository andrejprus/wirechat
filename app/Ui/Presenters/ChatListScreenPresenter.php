<?php

namespace Wirechat\Wirechat\Ui\Presenters;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;
use Wirechat\Wirechat\Panel;
use Wirechat\Wirechat\Services\ChatHandoffs;
use Wirechat\Wirechat\Support\Glyphs;
use Wirechat\Wirechat\Support\ParticipantChannel;
use Wirechat\Wirechat\Ui\State\ChatListState;

/**
 * What the Vue list starts from on its page: where it reads and writes, its words and
 * pictures, what it listens to, and the first rows. The page prints it into the mount
 * point, which the screen reads once.
 */
class ChatListScreenPresenter
{
    /** The pictures the screen draws by name. */
    private const array GLYPHS = ['archive', 'chat', 'inbox', 'list', 'lock', 'next', 'search'];

    public function __construct(
        private readonly ChatListState $state,
        private readonly ChatListPresenter $list,
        private readonly LiveUpdatesPresenter $live,
        private readonly ChatHandoffs $handoffs,
    ) {}

    /**
     * @param  string  $viewerKey  as the panel names the signed-in account
     * @param  bool  $drawsChat  whether an open chat is a Vue screen too: the list then opens it without a page load
     * @param  string|null  $selected  the chat that is open beside the list
     * @return array{scope: string, state: string, messageSearch: array{searchUrl: string, chatUrl: ?string, isWidget: bool}|null}
     */
    public function present(Panel $panel, Model $viewer, string $componentId, string $viewerKey, bool $drawsChat, ?string $selected = null): array
    {
        $id = $panel->getId();
        // Where the browser keeps the drafts of this account.
        $scope = $id.':'.$viewerKey;

        $state = [
            'id' => $componentId,
            'panel' => $id,
            'viewer' => $viewerKey,
            'base' => Str::beforeLast(route("wirechat.ui.{$id}.chats", [], false), '/chats'),
            'scope' => $scope,
            'strings' => $this->strings(),
            // What stays with the mount point, for a page brought back by Back.
            'config' => [
                'glyphs' => $this->glyphs(),
                'live' => $this->live->present($panel, $viewer, ChatListPresenter::LIVE_SCOPES, reconnect: false),
                'notifications' => $panel->hasBroadcasting() ? [
                    'channel' => ParticipantChannel::for($id, $viewer),
                    'events' => array_map(static fn (string $event): string => '.'.$event, $this->list->notificationEvents($panel)),
                ] : null,
                'listPath' => $panel->chatsUrl(false),
                'chatPath' => $panel->chatRouteIfRegistered('__chat__', false),
                'drawsChat' => $drawsChat,
                'selected' => $selected,
                'handoffs' => $this->handoffs->waiting(),
            ],
            ...$this->state->embedded($panel, $viewer, $selected),
        ];

        return [
            'scope' => $scope,
            'state' => json_encode($state, JSON_THROW_ON_ERROR),
            'messageSearch' => $panel->hasMessageSearch() ? $this->list->messageSearch($panel, false) : null,
        ];
    }

    /** @return array<string, array{name: string, path: string}> */
    private function glyphs(): array
    {
        $glyphs = [];

        foreach (self::GLYPHS as $name) {
            $glyphs[$name] = ['name' => $name, 'path' => Glyphs::path($name)];
        }

        return $glyphs;
    }

    /** @return array<string, string> */
    private function strings(): array
    {
        return array_map(static fn (string $key): string => (string) __("wirechat::{$key}"), [
            'all' => 'lists.all',
            'archive' => 'lists.archive',
            'disappearing' => 'chat.accessibility.disappearing',
            'draft' => 'chats.labels.draft',
            'failed' => 'shared.failed',
            'home' => 'chat.accessibility.home',
            'lists' => 'lists.title',
            'loading' => 'chat.accessibility.loading',
            'locked' => 'chat_lock.locked',
            'more_options' => 'chat.accessibility.more_options',
            'muted' => 'chat.mute.muted',
            'new_chat' => 'chat.accessibility.new_chat',
            'new_group' => 'chats.actions.new_group.label',
            'owes_reply' => 'chats.reply_marks.owed',
            'receipt_delivered' => 'presence.receipts.delivered',
            'receipt_read' => 'presence.receipts.read',
            'receipt_sent' => 'presence.receipts.sent',
            'requests' => 'chats.requests.heading',
            'requests_open' => 'chats.requests.actions.open.label',
            'retry' => 'shared.retry',
            'search_all' => 'chat.search.title',
            'search_conversations' => 'chat.accessibility.search_conversations',
            'search_in_messages' => 'search.in_messages',
            'search_placeholder' => 'chats.inputs.search.placeholder',
            'secret' => 'secret.title',
            'settings' => 'chats.settings.actions.open.label',
            'unread_count' => 'chat.accessibility.unread_count',
            'unread_dot' => 'chat.accessibility.unread_dot',
            'waiting' => 'chats.waiting.marker',
            'you' => 'chats.labels.you',
        ]);
    }
}
