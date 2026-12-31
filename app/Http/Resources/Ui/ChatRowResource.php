<?php

namespace Wirechat\Wirechat\Http\Resources\Ui;

use Wirechat\Wirechat\Models\Conversation;
use Wirechat\Wirechat\Models\Message;
use Wirechat\Wirechat\Services\Statuses;

/**
 * A row of the chat list for its Vue screen: these fields of the presenter's row and
 * no others. No model leaves, and of the last message only the line the row shows.
 */
final class ChatRowResource
{
    /**
     * @param  array<string, mixed>  $row  as ChatListRowsPresenter gives it
     * @return array<string, mixed>
     */
    public static function from(array $row): array
    {
        /** @var Conversation $chat */
        $chat = $row['conversation'];
        /** @var Message|null $last */
        $last = $row['lastMessage'];

        // By the server's clock; a status that ran out since it was read is not sent.
        $left = Statuses::millisecondsLeft($row['status']['ends'] ?? null);

        return [
            'id' => $chat->getKey(),
            'url' => $row['useInternalChatNavigation'] ? null : $row['chatRoute'],
            'title' => $row['title'],
            'avatarUrl' => $row['avatarUrl'],
            'group' => $row['group'] !== null,
            'self' => $chat->isSelfConversation(),
            'disappearing' => $chat->hasDisappearingTurnedOn(),
            'secret' => $row['secret'],
            'locked' => $row['locked'],
            'muted' => $row['muted'],
            'owesReply' => $row['owesReply'],
            'waiting' => $row['waiting'],
            'online' => $row['showOnline'],
            'typing' => $row['showTyping'],
            'status' => $row['status'] === null || $left === 0 ? null : [
                'text' => $row['status']['text'],
                'emoji' => $row['status']['emoji'],
                'left' => $left,
            ],
            'line' => $last === null ? null : [
                'prefix' => $row['prefix'],
                'sender' => $row['senderName'],
                'text' => $row['preview'],
                'receipt' => $row['showsReceipt'] ? $row['receipt'] : null,
                // The exact time goes only with the ticks, which alone carry it on the page.
                'sentAt' => $row['showsReceipt'] ? $last->created_at?->getTimestamp() : null,
                'time' => $row['previewTime'],
            ],
            'unread' => $row['showUnreadStatus'] ? [
                'count' => $row['showsUnreadCount'] ? $row['unreadIndicatorCount'] : null,
                'mine' => (bool) $row['belongsToAuth'],
            ] : null,
        ];
    }
}
