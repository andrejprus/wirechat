<?php

namespace Wirechat\Wirechat\Ui\Presenters;

use Carbon\CarbonInterface;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Model;
use Wirechat\Wirechat\Models\Conversation;
use Wirechat\Wirechat\Models\Message;
use Wirechat\Wirechat\Panel;
use Wirechat\Wirechat\Queries\PresenceAudience;
use Wirechat\Wirechat\Queries\RecordingPreviews;
use Wirechat\Wirechat\Services\ChatLocks;
use Wirechat\Wirechat\Services\MembershipMessages;
use Wirechat\Wirechat\Services\MessageReceipts;
use Wirechat\Wirechat\Services\SecretChats;
use Wirechat\Wirechat\Services\Statuses;
use Wirechat\Wirechat\Support\Enums\UnreadIndicatorType;
use Wirechat\Wirechat\Support\Mute;

/**
 * What each row of the chat list shows. The rows carry models, and the last message
 * of a chat with a PIN is among them: a row is never sent to a browser as it is.
 *
 * The chats are given as the list loads them: with their last message, the viewer's
 * unread count or mark, mute and reply state, and the participants of a private chat.
 *
 * `title`, `avatarUrl` and `preview` are what a row says. `prefix` names the writer of
 * the preview: 'you', 'sender' (then `senderName`), 'none' where the line speaks for
 * itself (a chat with a PIN, a membership line), or null for the other person of a
 * private chat. A chat without a message still has its title and avatar; `prefix`,
 * `senderName` and `preview` are null then, and `showsReceipt` is false.
 */
class ChatListRowsPresenter
{
    /**
     * @param  iterable<Conversation>  $conversations
     * @param  mixed  $selected  the id of the open chat
     * @param  array<int|string, string>|null  $labels  what a last message without text is called, when already read
     * @param  array<int|string, array{text: string, emoji: ?string, ends: ?int}>|null  $statuses  those of these chats, when already read
     * @return array{unreadIndicatorType: UnreadIndicatorType, rows: list<array<string, mixed>>}
     */
    public function present(
        Panel $panel,
        Model|Authenticatable|null $viewer,
        iterable $conversations,
        mixed $selected = null,
        bool $widget = false,
        ?array $labels = null,
        ?array $statuses = null,
    ): array {
        $enabled = $panel->hasUnreadIndicator();
        $type = $panel->getUnreadIndicatorType();
        $presence = $panel->hasPresence();
        $typing = $presence && $panel->hasBroadcasting();
        $rows = [];

        $labels ??= RecordingPreviews::labels($conversations, $viewer, $panel);

        $own = $peers = [];
        foreach ($conversations as $conversation) {
            if ($conversation->lastMessage?->belongsToAuth() && ! $conversation->isSelfConversation()) {
                $own[] = $conversation->getKey();
                $peers[$conversation->getKey()] = $conversation->isPrivate() ? $conversation->peer_participant?->participantable : null;
            }
        }
        $marks = app(MessageReceipts::class)->watermarks($viewer, $own, $peers);
        $statuses ??= $this->statuses($panel, $viewer, $conversations);

        foreach ($conversations as $key => $conversation) {
            $isGroup = $conversation->isGroup();
            $lastMessage = $conversation->lastMessage;

            $count = $enabled && $type === UnreadIndicatorType::Count ? (int) $conversation->getAttribute('unread_messages_count') : null;
            $marked = $enabled && $conversation->getAttribute('viewer_marked_unread_at') !== null;
            $hasUnread = $marked || ($count !== null ? $count > 0 : $enabled && (bool) $conversation->getAttribute('has_unread_messages'));
            $chatRoute = $panel->chatRouteIfRegistered($conversation->id);
            // The row of a chat with a PIN says nothing of what is in it, open or not.
            $locked = app(ChatLocks::class)->has($conversation->getKey(), $viewer);
            $group = $isGroup ? $conversation->group : null;
            $receiver = match (true) {
                $isGroup => null,
                $conversation->isPrivate() => $conversation->peer_participant?->participantable,
                default => $viewer,
            };
            $membershipLine = $lastMessage ? app(MembershipMessages::class)->describe($lastMessage, $viewer) : null;
            $label = $locked ? null : $labels[$conversation->getKey()] ?? null;
            $receipt = in_array($conversation->getKey(), $own, true)
                ? MessageReceipts::state($marks[(string) $conversation->getKey()] ?? null, $lastMessage->created_at)
                : null;

            $rows[] = [
                'key' => $key,
                'conversation' => $conversation,
                'status' => $statuses[$conversation->getKey()] ?? null,
                'secret' => app(SecretChats::class)->isSecret($conversation->getKey()),
                'group' => $group,
                'receiver' => $receiver,
                'title' => $group ? $group->name : $receiver?->wirechat_name,
                'avatarUrl' => $group ? $group->coverImageUrl('small', $panel) : $receiver->wirechat_avatar_url ?? null,
                'lastMessage' => $lastMessage,
                'membershipLine' => $membershipLine,
                'muted' => Mute::active($conversation->getAttribute('viewer_muted_until')),
                // Selected only where the panel has reply marks.
                'owesReply' => isset($conversation->getAttributes()['viewer_owes_reply']),
                'waiting' => isset($conversation->getAttributes()['viewer_waiting']),
                'showOnline' => $presence && $conversation->isPrivate(),
                'showTyping' => $typing && ! $locked && ! $conversation->isSelfConversation(),
                'locked' => $locked,
                'attachmentLabel' => $label,
                'belongsToAuth' => $lastMessage?->belongsToAuth(),
                'receipt' => $receipt,
                ...($lastMessage
                    ? $this->lastLine($lastMessage, $locked, $group !== null, $label, $membershipLine, $receipt)
                    : ['prefix' => null, 'senderName' => null, 'preview' => null, 'showsReceipt' => false]),
                'unreadIndicatorType' => $type,
                // A marked chat with nothing new has no number to show, only the dot.
                'showsUnreadCount' => $type === UnreadIndicatorType::Count && ! ($marked && $count === 0),
                'previewTime' => self::previewTime($lastMessage?->created_at),
                'unreadIndicatorCount' => $count,
                'hasUnreadMessages' => $hasUnread,
                'unreadIndicatorKey' => $count ?: (int) $hasUnread,
                'showUnreadStatus' => $enabled
                    && ($lastMessage != null || $marked)
                    && $hasUnread
                    && $selected != $conversation->id,
                'chatRoute' => $chatRoute,
                'useInternalChatNavigation' => $widget || $chatRoute === null,
            ];
        }

        return ['unreadIndicatorType' => $type, 'rows' => $rows];
    }

    /**
     * The other people's statuses of the private chats, read together.
     *
     * @param  iterable<Conversation>  $conversations
     * @return array<int|string, array{text: string, emoji: ?string, ends: ?int}> by conversation
     */
    public function statuses(Panel $panel, Model|Authenticatable|null $viewer, iterable $conversations): array
    {
        if (! $panel->hasStatuses() || ! $viewer instanceof Model) {
            return [];
        }

        $peers = [];
        foreach ($conversations as $chat) {
            $peer = $chat->isPrivate() ? $chat->peer_participant?->participantable : null;
            if ($peer instanceof Model) {
                $peers[$chat->getKey()] = $peer;
            }
        }

        $found = app(Statuses::class)->forPeople($viewer, $peers);

        return array_filter(array_map(static fn (Model $peer): ?array => $found[PresenceAudience::key($peer)] ?? null, $peers));
    }

    /**
     * What the line under a title says of the last message. That of a chat with a
     * PIN says nothing of it.
     *
     * @return array{prefix: 'you'|'sender'|'none'|null, senderName: ?string, preview: string, showsReceipt: bool}
     */
    public function lastLine(Message $message, bool $locked, bool $inGroup, ?string $label, ?string $membershipLine, ?string $receipt): array
    {
        $prefix = match (true) {
            $locked || $message->isMembershipMessage() => 'none',
            (bool) $message->belongsToAuth() => 'you',
            $inGroup => 'sender',
            default => null,
        };

        return [
            'prefix' => $prefix,
            'senderName' => $prefix === 'sender' ? $message->sendable?->wirechat_name : null,
            'preview' => (string) match (true) {
                $locked => __('wirechat::chat_lock.locked'),
                $message->body != '' => $message->body,
                $message->isAttachment() => $label ?: '📎 '.__('wirechat::chats.labels.attachment'),
                $message->isMembershipMessage() => $membershipLine,
                isset($message->meta['service']) => '📌 '.__('wirechat::chat.pins.line'),
                default => '',
            },
            // A membership line has no ticks.
            'showsReceipt' => $receipt !== null && ! $message->isMembershipMessage(),
        ];
    }

    /** When the last message was written, as short as the row has room for. */
    public static function previewTime(?CarbonInterface $createdAt): string
    {
        if ($createdAt === null) {
            return '';
        }

        return $createdAt->diffInMinutes(now()) < 1 ? __('wirechat::chats.labels.now') : $createdAt->shortAbsoluteDiffForHumans();
    }
}
