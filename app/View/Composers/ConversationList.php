<?php

namespace Wirechat\Wirechat\View\Composers;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\View\View;
use Livewire\Component;
use Wirechat\Wirechat\Livewire\Chats\Chats;
use Wirechat\Wirechat\Models\Conversation;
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
 * One row per conversation for the rows fragment and published lists.
 */
class ConversationList extends Composer
{
    private const string DIRECTORY = __DIR__.'/../../../resources/views/livewire/chats/';

    public static function usesPackageButton(): bool
    {
        return self::shippedViews('livewire.chats.partials.load-more-button');
    }

    /** A published template may add dependencies or omit a paging boundary. */
    public static function usesPackageViews(): bool
    {
        return self::usesPackageButton() && self::shippedViews(
            'livewire.chats.chats', 'livewire.chats.partials.results', 'livewire.chats.partials.list',
            'livewire.chats.partials.page', 'livewire.chats.partials.rows', 'livewire.chats.partials.row',
            'livewire.chats.partials.message-body', 'livewire.chats.partials.load-newer-button', 'components.avatar',
        );
    }

    /**
     * Compare visible inputs in display order. Extend the previous digest with
     * the new page only after its prefix was checked against authorized models.
     *
     * @param  iterable<Conversation>  $conversations
     * @param  array<int|string, string>  $labels
     * @param  array<int|string, array{text: string, emoji: ?string, ends: ?int}>|null  $statuses  those of these conversations, when already read
     */
    public static function signature(Chats $component, iterable $conversations, array $labels, ?string $previous = null, ?array $statuses = null): string
    {
        $panel = $component->panel();
        $conversations = collect($conversations);
        $statuses ??= self::statuses($component, $conversations);
        $signature = $previous ?? hash('xxh128', serialize([
            $panel->hasUnreadIndicator(), $panel->getUnreadIndicatorType(), $component->selectedConversationId,
        ]));
        foreach ($conversations as $chat) {
            $message = $chat->lastMessage;
            $group = $chat->isGroup() ? $chat->group : null;
            $receiver = $chat->isPrivate() ? $chat->peer_participant?->participantable : $component->auth;
            $signature = hash('xxh128', $signature.serialize([
                $chat->getKey(), $chat->type, $chat->getRawOriginal('updated_at'), $chat->hasDisappearingTurnedOn(),
                $chat->unread_messages_count ?? null, $chat->has_unread_messages ?? null,
                $group ? $group->name : $receiver?->wirechat_name,
                $group ? $group->coverImageUrl('small', $panel) : $receiver?->wirechat_avatar_url,
                Mute::active($chat->getAttribute('viewer_muted_until')),
                $chat->getAttribute('viewer_marked_unread_at') !== null,
                isset($chat->getAttributes()['viewer_owes_reply']),
                isset($chat->getAttributes()['viewer_waiting']),
                app(ChatLocks::class)->has($chat->getKey(), $component->auth),
                $message?->getKey(), $message?->body, $message?->isAttachment(), $message?->belongsToAuth(),
                $labels[$chat->getKey()] ?? null,
                $statuses[$chat->getKey()] ?? null,
                $group ? $message?->sendable?->wirechat_name : null, $message ? self::previewTime($message->created_at) : null,
            ]));
        }

        return $signature;
    }

    /**
     * The other people's statuses of the private chats, read together.
     *
     * @param  iterable<Conversation>  $conversations
     * @return array<int|string, array{text: string, emoji: ?string, ends: ?int}> by conversation
     */
    public static function statuses(Chats $component, iterable $conversations): array
    {
        if (! $component->panel()->hasStatuses() || ! $component->auth instanceof Model) {
            return [];
        }

        $peers = [];
        foreach ($conversations as $chat) {
            $peer = $chat->isPrivate() ? $chat->peer_participant?->participantable : null;
            if ($peer instanceof Model) {
                $peers[$chat->getKey()] = $peer;
            }
        }

        $found = app(Statuses::class)->forPeople($component->auth, $peers);

        return array_filter(array_map(static fn (Model $peer): ?array => $found[PresenceAudience::key($peer)] ?? null, $peers));
    }

    public static function previewTime(?CarbonInterface $createdAt): string
    {
        if ($createdAt === null) {
            return '';
        }

        return $createdAt->diffInMinutes(now()) < 1 ? __('wirechat::chats.labels.now') : $createdAt->shortAbsoluteDiffForHumans();
    }

    /** The shipped list only frames its rows island, which renders the rows itself. */
    #[\Override]
    public function compose(View $view): void
    {
        $shipped = realpath(self::DIRECTORY.'partials/list.blade.php');

        if (realpath($view->getPath()) !== $shipped) {
            parent::compose($view);
        }
    }

    #[\Override]
    protected function data(array $data, ?Component $component): array
    {
        $component = $this->renderedBy($component, Chats::class);
        $panel = $component->panel();
        $enabled = $panel->hasUnreadIndicator();
        $type = $panel->getUnreadIndicatorType();
        $presence = $panel->hasPresence();
        $typing = $presence && $panel->hasBroadcasting();
        $rows = [];

        $labels = $data['wirechatRecordingLabels'] ?? RecordingPreviews::labels($data['conversations'], $component->auth, $panel);

        $own = $peers = [];
        foreach ($data['conversations'] as $conversation) {
            if ($conversation->lastMessage?->belongsToAuth() && ! $conversation->isSelfConversation()) {
                $own[] = $conversation->getKey();
                $peers[$conversation->getKey()] = $conversation->isPrivate() ? $conversation->peer_participant?->participantable : null;
            }
        }
        $marks = app(MessageReceipts::class)->watermarks($component->auth, $own, $peers);
        $statuses = $data['wirechatStatuses'] ?? self::statuses($component, $data['conversations']);

        foreach ($data['conversations'] as $key => $conversation) {
            $isGroup = $conversation->isGroup();
            $lastMessage = $conversation->lastMessage;

            $count = $enabled && $type === UnreadIndicatorType::Count ? (int) $conversation->getAttribute('unread_messages_count') : null;
            $marked = $enabled && $conversation->getAttribute('viewer_marked_unread_at') !== null;
            $hasUnread = $marked || ($count !== null ? $count > 0 : $enabled && (bool) $conversation->getAttribute('has_unread_messages'));
            $chatRoute = $panel->chatRouteIfRegistered($conversation->id);
            // The row of a chat with a PIN says nothing of what is in it, open or not.
            $locked = app(ChatLocks::class)->has($conversation->getKey(), $component->auth);

            $rows[] = [
                'key' => $key,
                'conversation' => $conversation,
                'status' => $statuses[$conversation->getKey()] ?? null,
                'secret' => app(SecretChats::class)->isSecret($conversation->getKey()),
                'group' => $isGroup ? $conversation->group : null,
                'receiver' => match (true) {
                    $isGroup => null,
                    $conversation->isPrivate() => $conversation->peer_participant?->participantable,
                    default => $component->auth,
                },
                'lastMessage' => $lastMessage,
                'membershipLine' => $lastMessage ? app(MembershipMessages::class)->describe($lastMessage, $component->auth) : null,
                'muted' => Mute::active($conversation->getAttribute('viewer_muted_until')),
                // Selected only where the panel has reply marks.
                'owesReply' => isset($conversation->getAttributes()['viewer_owes_reply']),
                'waiting' => isset($conversation->getAttributes()['viewer_waiting']),
                'showOnline' => $presence && $conversation->isPrivate(),
                'showTyping' => $typing && ! $locked && ! $conversation->isSelfConversation(),
                'locked' => $locked,
                'attachmentLabel' => $locked ? null : $labels[$conversation->getKey()] ?? null,
                'belongsToAuth' => $lastMessage?->belongsToAuth(),
                'receipt' => in_array($conversation->getKey(), $own, true)
                    ? MessageReceipts::state($marks[(string) $conversation->getKey()] ?? null, $lastMessage->created_at)
                    : null,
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
                    && ($data['selectedConversationId'] ?? null) != $conversation->id,
                'chatRoute' => $chatRoute,
                'useInternalChatNavigation' => ($data['widget'] ?? false) || $chatRoute === null,
            ];
        }

        return [
            'unreadIndicatorType' => $type,
            'conversationRows' => $rows,
            'inheritRowContext' => ! self::usesPackageViews(),
        ];
    }
}
