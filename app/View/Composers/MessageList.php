<?php

namespace Wirechat\Wirechat\View\Composers;

use Livewire\Component;
use Wirechat\Wirechat\Facades\Wirechat;
use Wirechat\Wirechat\Livewire\Chat\Chat;
use Wirechat\Wirechat\Models\Message;
use Wirechat\Wirechat\Ui\Presenters\ChatMessagesPresenter;

/**
 * livewire.chat.partials.body: the rows of the loaded messages, and which of them
 * the browser may keep from the page it has.
 */
class MessageList extends Composer
{
    #[\Override]
    protected function data(array $data, ?Component $component): array
    {
        $component = $this->renderedBy($component, Chat::class);
        $panel = $component->panel();
        $conversation = $data['conversation'];
        $authParticipant = $data['authParticipant'] ?? null;
        $auth = $component->auth;
        $days = $data['loadedMessages'] ?? [];
        $canPost = $component->postingAllowed;
        // Decided here, not from a public property the browser could change.
        $hidesAttachments = $conversation === $component->conversation
            ? $component->attachmentsHidden
            : $conversation->hidesAttachmentsFrom($auth, $panel);
        $options = $component->messageOptions;
        $isGroup = $data['isGroup'] ?? $conversation->isGroup();
        $isPrivate = $data['isPrivate'] ?? $conversation->isPrivate();

        $known = $data['historyRowVersions'] ?? null;
        // A host template can own interactive state that cannot be rebuilt from
        // the shipped row markup. Keep those rows under Livewire's control.
        $usesHistoryViewport = $component::class === Chat::class && ChatFooter::canKeepWindow()
            && self::shippedViews(
                'components.avatar', 'components.dropdown', 'components.dropdown-item', 'components.icon',
                'components.actions.copy', 'components.attachment-bubble', 'components.video', 'components.recording-player',
                'components.receipt', 'components.audio-player', 'components.player-icons',
                'components.button', 'components.glyph', 'components.unread-divider', 'livewire.chat.partials.message-actions',
                'livewire.chat.partials.message-menu-reactions', 'livewire.chat.partials.message-menu-entries',
                'components.link', 'components.wallpaper-chip', 'components.textarea', 'components.field-error',
                'livewire.chat.partials.read-info', 'livewire.chat.partials.mention-list', 'livewire.chat.partials.reply',
                'livewire.chat.partials.edit-form', 'livewire.chat.partials.reactions',
            );
        $scope = $known !== null && $usesHistoryViewport ? [
            $component->getId(), $conversation->getKey(), $authParticipant?->getKey(), $panel->getId(),
            app()->getLocale(), $options['hasSolidColorTone'], $options['reactionEmojis'],
            'group' => $isGroup,
            'private' => $isPrivate,
        ] : null;

        $presenter = app(ChatMessagesPresenter::class);
        $list = $presenter->present(
            $panel,
            $auth,
            $conversation,
            $authParticipant,
            $days,
            $options,
            $canPost,
            $hidesAttachments,
            $isGroup,
            $isPrivate,
            static fn (): array => $component->deletedQuoteIds,
            static fn (): array => $component->pinState,
            static fn (): array => $component->replyMarkedIds,
            $conversation === $component->conversation ? $component->receiver : null,
            $presenter->firstUnread($component->unreadSpan, $component->firstUnreadId, $component->canLoadOlder, $days),
            $scope === null ? null : function (int|string $date, array $row) use ($scope, $known): array {
                $revision = $this->revision($scope, $date, $row);

                return ['revision' => $revision, 'reuse' => $revision !== null && ($known[$row['message']->id] ?? null) === $revision];
            },
        );

        if ($usesHistoryViewport) {
            $title = $isGroup ? $conversation->group?->name : $component->receiver?->wirechat_name;
            $list['historyLabel'] = filled($title) ? $title : __('wirechat::chats.labels.heading');
        }

        return $list + ['usesHistoryViewport' => $usesHistoryViewport];
    }

    /**
     * Only the shipped plain-text row has a known set of presentation inputs.
     * Compute this after the current participant's action flags, on every page.
     * Rich content, extensions and active editors always receive fresh Blade.
     */
    private function revision(array $scope, int|string $date, array $row): ?string
    {
        $message = $row['message'];
        if ($message::class !== Message::class || $row['parent'] || $row['attachment'] || $row['forwardedFrom'] || $row['service']
            || $row['reactionGroups'] || $message->isAttachment()
            // A relative invitation route can resolve to a changing preview.
            || str_contains((string) $message->body, '/') || Wirechat::containsLink((string) $message->body)) {
            return null;
        }

        $same = fn ($other): bool => $other && $message->sendable?->is($other->sendable);

        return hash('xxh128', serialize([
            $scope, $date, $row['key'] === 0, $message->id, $message->body,
            $message->created_at?->toIso8601String(), $message->isEdited(), $message->meta['mentions'] ?? null,
            ChatMessagesPresenter::senderKey($message),
            ! $row['belongsToAuth'] && $scope['group'] ? $message->sendable?->wirechat_name : null,
            ! $row['belongsToAuth'] && ! $scope['private'] ? $message->sendable?->wirechat_avatar_url : null,
            $same($row['previousMessage']), $same($row['nextMessage']), $row['receipt'],
            // Includes sender runs, ownership and every current action permission.
            array_filter($row, is_bool(...)),
        ]));
    }
}
