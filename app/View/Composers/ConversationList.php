<?php

namespace Wirechat\Wirechat\View\Composers;

use Illuminate\View\View;
use Livewire\Component;
use Wirechat\Wirechat\Livewire\Chats\Chats;
use Wirechat\Wirechat\Models\Conversation;
use Wirechat\Wirechat\Services\ChatLocks;
use Wirechat\Wirechat\Support\Mute;
use Wirechat\Wirechat\Ui\Presenters\ChatListRowsPresenter;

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
                $group ? $message?->sendable?->wirechat_name : null, $message ? ChatListRowsPresenter::previewTime($message->created_at) : null,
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
        return app(ChatListRowsPresenter::class)->statuses($component->panel(), $component->auth, $conversations);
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

        $list = app(ChatListRowsPresenter::class)->present(
            $component->panel(),
            $component->auth,
            $data['conversations'],
            $data['selectedConversationId'] ?? null,
            (bool) ($data['widget'] ?? false),
            $data['wirechatRecordingLabels'] ?? null,
            $data['wirechatStatuses'] ?? null,
        );

        return [
            'unreadIndicatorType' => $list['unreadIndicatorType'],
            'conversationRows' => $list['rows'],
            'inheritRowContext' => ! self::usesPackageViews(),
        ];
    }
}
