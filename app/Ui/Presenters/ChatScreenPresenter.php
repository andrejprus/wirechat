<?php

namespace Wirechat\Wirechat\Ui\Presenters;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;
use Wirechat\Wirechat\Panel;
use Wirechat\Wirechat\Support\Glyphs;
use Wirechat\Wirechat\Support\Mute;
use Wirechat\Wirechat\Ui\State\ChatState;

/**
 * What the Vue chat starts from on its page: where it reads and writes, its words and
 * pictures, and, where the address names a chat, what was read of it. The page prints
 * it into the mount point, which the screen reads once.
 */
class ChatScreenPresenter
{
    /** The pictures the screen draws by name. */
    private const array GLYPHS = [
        'bell', 'bell-off', 'broom', 'chat', 'check', 'forward', 'info', 'lock', 'logout',
        'megaphone', 'pin', 'quote', 'shield', 'star', 'trash', 'users', 'x',
    ];

    public function __construct(private readonly ChatState $state) {}

    /**
     * @param  string  $viewerKey  as the panel names the signed-in account
     * @param  string|null  $chat  the chat of the address
     * @return array{scope: string, state: string}
     */
    public function present(Panel $panel, Model $viewer, string $componentId, string $viewerKey, ?string $chat = null): array
    {
        $id = $panel->getId();
        $scope = $id.':'.$viewerKey;

        $state = [
            'id' => $componentId,
            'panel' => $id,
            'viewer' => $viewerKey,
            'base' => Str::beforeLast(route("wirechat.ui.{$id}.chats", [], false), '/chats'),
            'scope' => $scope,
            'strings' => $this->strings(),
            'config' => [
                'glyphs' => $this->glyphs(),
                'listPath' => $panel->chatsUrl(false),
                'chatPath' => $panel->chatRouteIfRegistered('__chat__', false),
                'chat' => $chat,
            ],
            ...($chat === null ? [] : $this->state->embedded($panel, $viewer, $chat)),
        ];

        return ['scope' => $scope, 'state' => json_encode($state, JSON_THROW_ON_ERROR)];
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
        $keys = [
            'announcement' => 'chat.group.announcement',
            'attachment' => 'chat.labels.attachment',
            'attachment_hidden' => 'chat.message_request.labels.attachment_hidden',
            'audio_unsupported' => 'chat.recording.audio_unsupported',
            'back' => 'chat.accessibility.back',
            'chat_info' => 'chat.actions.open_chat_info.label',
            'chat_options' => 'chat.accessibility.chat_options',
            'clear_chat' => 'chat.actions.clear_chat.label',
            'clear_chat_confirm' => 'chat.actions.clear_chat.confirmation_message',
            'close_chat' => 'chat.actions.close_chat.label',
            'deleted_quote' => 'chat.actions.delete_message.deleted_quote',
            'delete_chat' => 'chat.actions.delete_chat.label',
            'delete_chat_confirm' => 'chat.actions.delete_chat.confirmation_message',
            'disappearing' => 'chat.accessibility.disappearing',
            'dismiss_banner' => 'chat.group.join.requests.actions.dismiss_banner.label',
            'download' => 'chat.accessibility.download',
            'download_attachment' => 'chat.actions.download_attachment.label',
            'edited' => 'chat.labels.edited',
            'emoji' => 'chat.accessibility.emoji',
            'exit_group' => 'chat.actions.exit_group.label',
            'exit_group_confirm' => 'chat.actions.exit_group.confirmation_message',
            'failed' => 'shared.failed',
            'first_unread' => 'chat.history.first_unread',
            'forwarded_from' => 'chat.actions.forward.from',
            'group_info' => 'chat.actions.open_group_info.label',
            'important' => 'chat.important.badge',
            'incoming' => 'chats.settings.notifications.preview_disabled.private_title',
            'invite_type' => 'chat.group.invite_message.labels.type',
            'latest' => 'chat.history.latest',
            'latest_new' => 'chat.history.latest_new',
            'loading' => 'chat.accessibility.loading',
            'lock_now' => 'chat_lock.lock_now',
            'mute' => 'chat.accessibility.mute',
            'mute_chat' => 'chat.mute.mute',
            'mute_mentions' => 'chat.mute.mentions',
            'muted' => 'chat.mute.muted',
            'needs_reply' => 'chats.reply_marks.badge',
            'only_admins' => 'chat.labels.only_admins_can_send',
            'open_photo' => 'media.open_photo',
            'open_video' => 'media.open_video',
            'pause' => 'chat.accessibility.pause',
            'pinned_by' => 'chat.pins.pinned_by',
            'play' => 'chat.accessibility.play',
            'quote_jump' => 'chat.actions.quote.jump',
            'receipt_delivered' => 'presence.receipts.delivered',
            'receipt_read' => 'presence.receipts.read',
            'receipt_sent' => 'presence.receipts.sent',
            'replies_unavailable' => 'chat.messages.replies_unavailable',
            'request_accept' => 'chat.message_request.actions.accept.label',
            'request_description' => 'chat.message_request.labels.description',
            'request_dismiss' => 'chat.message_request.actions.dismiss.label',
            'request_heading' => 'chat.message_request.labels.heading',
            'request_pending' => 'chat.message_request.labels.outgoing_notice',
            'retry' => 'shared.retry',
            'review_requests' => 'chat.group.join.requests.labels.review',
            'secret' => 'secret.title',
            'seek' => 'chat.recording.seek',
            'self_read_only' => 'chat.labels.self_read_only',
            'show_less' => 'splitting.show_less',
            'show_more' => 'splitting.show_more',
            'show_original' => 'media.show_original',
            'speed' => 'media.speed',
            'split_part' => 'splitting.part',
            'split_part_title' => 'splitting.part_title',
            'tagged' => 'media.editor.tagged',
            'today' => 'chat.message_groups.today',
            'unmute' => 'chat.mute.unmute',
            'unread' => 'chat.history.unread',
            'verified' => 'chat.group.verified',
            'video_unsupported' => 'chat.labels.video_unsupported',
            'view_group' => 'chat.group.invite_message.actions.view_group.label',
            'writing_unavailable' => 'chat.labels.writing_unavailable',
            'yesterday' => 'chat.message_groups.yesterday',
            'you' => 'chat.labels.you',
            'you_pinned' => 'chat.pins.you_pinned',
            'user' => 'chat.labels.user',
        ];

        foreach (Mute::DURATIONS as $duration) {
            $keys["mute_{$duration}"] = "chat.mute.{$duration}";
        }

        return array_map(static fn (string $key): string => (string) __("wirechat::{$key}"), $keys);
    }
}
