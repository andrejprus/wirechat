<?php

namespace Wirechat\Wirechat\View\Composers;

use Livewire\Component;
use Wirechat\Wirechat\Facades\Wirechat;
use Wirechat\Wirechat\Livewire\Chat\Chat;
use Wirechat\Wirechat\Models\Attachment;
use Wirechat\Wirechat\Models\Message;
use Wirechat\Wirechat\Services\ImportantMessages;
use Wirechat\Wirechat\Services\MembershipMessages;
use Wirechat\Wirechat\Services\MessageReceipts;
use Wirechat\Wirechat\Services\ReplyMarks;
use Wirechat\Wirechat\Support\MediaFrame;
use Wirechat\Wirechat\Ui\Presenters\ReplyPreviewPresenter;

/**
 * livewire.chat.partials.body: what the signed-in user may see and do with each loaded message.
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

        $list = [
            'previousMessage' => null,
            'authIsAdmin' => $authParticipant?->isAdmin() ?? false,
            'canPostMessages' => $component->postingAllowed,
            // Decided here, not from a public property the browser could change.
            'hidesAttachments' => $conversation === $component->conversation
                ? $component->attachmentsHidden
                : $conversation->hidesAttachmentsFrom($auth, $panel),
        ] + $component->messageOptions;

        $context = $list + [
            'auth' => $auth,
            'conversation' => $conversation,
            'authParticipant' => $authParticipant,
            'isGroup' => $data['isGroup'] ?? $conversation->isGroup(),
        ];
        $context['deletedQuotes'] = $component->deletedQuoteIds;
        // Decided once for the whole list; the delete actions ask again.
        $context['deletesBoth'] = $list['deleteForBothEnabled'] && ($data['isPrivate'] ?? $conversation->isPrivate());
        $context['deletesPeer'] = $context['deletesBoth'] && $conversation->allowsDeletingPeerMessages($auth);
        $context['pins'] = $component->pinState;
        $context['replyMarks'] = $component->replyMarkedIds;
        $context['mayAskForReply'] = $context['replyMarksEnabled'] && $context['canPostMessages']
            && app(ReplyMarks::class)->answerable($auth, $conversation, $authParticipant);
        // The viewer's own marks on the loaded window, read in one query.
        $context['important'] = $context['importantEnabled'] && $authParticipant
            ? app(ImportantMessages::class)->among($authParticipant, collect($data['loadedMessages'] ?? [])->flatten(1)->map(static fn (Message $message): int => (int) $message->getKey())->values()->all())
            : [];
        // Storage nobody writes in: nothing to reply with there.
        $context['readOnlyStorage'] = $conversation->isSelf() && ! $panel->hasSelfMessaging();

        $rows = [];
        $links = [];
        $parents = [];
        $known = $data['historyRowVersions'] ?? null;
        $scope = null;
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
        if ($usesHistoryViewport) {
            $title = $context['isGroup'] ? $conversation->group?->name : $component->receiver?->wirechat_name;
            $list['historyLabel'] = filled($title) ? $title : __('wirechat::chats.labels.heading');
        }
        if ($known !== null && $usesHistoryViewport) {
            $scope = [
                $component->getId(), $conversation->getKey(), $authParticipant?->getKey(), $panel->getId(),
                app()->getLocale(), $list['hasSolidColorTone'], $list['reactionEmojis'],
                'group' => $context['isGroup'],
                'private' => $data['isPrivate'] ?? $conversation->isPrivate(),
            ];
        }

        // Read once, and only when the list shows a message of the viewer.
        $mark = false;
        $receipts = ! $conversation->isSelfConversation();
        $peers = [$conversation->getKey() => $conversation === $component->conversation ? $component->receiver : null];
        $receipt = function (Message $message) use (&$mark, $conversation, $auth, $peers): string {
            $mark = $mark === false
                ? app(MessageReceipts::class)->watermarks($auth, [$conversation->getKey()], $peers)[(string) $conversation->getKey()] ?? null
                : $mark;

            return MessageReceipts::state($mark, $message->created_at);
        };

        $firstUnread = $this->firstUnread($component, $data['loadedMessages'] ?? []);

        foreach ($data['loadedMessages'] ?? [] as $date => $messageGroup) {
            $rows[$date] = [];

            // A run is what one sender wrote without anybody in between. Only neighbours
            // count, so A, A, B, A is three runs, and a new day always starts one.
            foreach ($messageGroup->chunkBy($this->senderKey(...)) as $run) {
                $first = $run->keys()->first();

                foreach ($run as $key => $message) {
                    $row = $this->row($key, $message, $messageGroup, $context);
                    if ($row['parent'] && ! $row['quotesDeleted'] && ! $list['hidesAttachments']) {
                        $parents[$row['parent']->id] = $row['parent'];
                    }
                    $row['startsRun'] = $key === $first;
                    $row['startsUnread'] = $message->getKey() === $firstUnread;
                    $row['receipt'] = $receipts && $row['belongsToAuth'] ? $receipt($message) : null;
                    $revision = $scope === null ? null : $this->revision($scope, $date, $row);
                    $rows[$date][] = $row + [
                        'revision' => $revision,
                        'reuse' => $revision !== null && ($known[$message->id] ?? null) === $revision,
                    ];
                    if (! $row['isEmoji'] && str_contains((string) $message->body, '/')) {
                        $links[] = $message;
                    }
                }
            }
        }

        foreach ($rows as $date => $dayRows) {
            $rows[$date] = $this->arrangeAlbums($this->headAlbumsOnce($dayRows), (bool) $list['hidesAttachments']);
        }

        if (count($links) > 1) {
            Message::preloadGroupInvitePreviews($links, $panel);
        }

        return $list + [
            // Called only for a quote without a photo, so that reused rows load nothing.
            'quoteText' => static fn (Message $parent): string => filled($parent->body)
                ? $parent->body
                : Attachment::previewLabel($parent->isAttachment() ? $parent->attachment : null, $list['hidesAttachments']),
            'messageRows' => $rows,
            // The row offers the first six; the rest are in the picker outside the rows.
            'hasMoreReactions' => count($list['reactionEmojis']) > 6,
            'reactionOptions' => $rows && $list['canPostMessages']
                ? array_map(static fn ($emoji) => [
                    'emoji' => $emoji,
                    'label' => __('wirechat::chat.actions.react.label', ['emoji' => $emoji]),
                ], array_slice($list['reactionEmojis'], 0, 6))
                : [],
            'usesHistoryViewport' => $usesHistoryViewport,
            'searchesMessages' => $panel->hasMessageSearch(),
            'replyPhotos' => app(ReplyPreviewPresenter::class)->images($parents, $conversation, $panel),
        ];
    }

    /**
     * What an album replies to and whom it was forwarded from is said once: above
     * its first photo, not again above the others or above its caption.
     *
     * @param  list<array<string, mixed>>  $rows
     * @return list<array<string, mixed>>
     */
    private function headAlbumsOnce(array $rows): array
    {
        $header = static fn (array $row): array => [$row['parent']?->getKey(), $row['message']->meta['forwarded'] ?? null];
        // The first row of the album each photo belongs to, by the photo's id.
        $heads = [];
        $last = null;

        foreach ($rows as $index => $row) {
            $message = $row['message'];
            $album = $message->meta['album'] ?? null;
            $key = is_string($album) ? $album.'|'.$this->senderKey($message) : null;

            if ($key !== null) {
                $head = $key === $last ? $heads[$rows[$index - 1]['message']->getKey()] : $index;
                $heads[$message->getKey()] = $head;
            } else {
                $named = array_intersect_key($heads, array_flip((array) ($message->meta['caption_of'] ?? [])));
                $head = $named === [] ? $index : reset($named);
            }
            $last = $key;

            if ($head === $index || $header($row) !== $header($rows[$head])) {
                continue;
            }

            // A caption sent before every photo kept the quote may be the only one with it.
            if ($row['quote'] !== null && $rows[$head]['quote'] === null) {
                $rows[$head]['quote'] = $row['quote'];
                $rows[$head]['quotesDeleted'] = $row['quotesDeleted'];
            }
            $rows[$index]['parent'] = $rows[$index]['forwardedFrom'] = null;
        }

        return $rows;
    }

    /**
     * Places the photos and videos sent together: two beside each other, paired
     * from the newest so that older pages move as few as possible. Every message
     * keeps its own row; the second of a pair is pulled up beside the first.
     *
     * @param  list<array<string, mixed>>  $rows
     * @return list<array<string, mixed>>
     */
    private function arrangeAlbums(array $rows, bool $hidden): array
    {
        $runs = [];
        $run = 0;
        $last = null;

        foreach ($rows as $index => $row) {
            $rows[$index]['album'] = null;
            $message = $row['message'];
            $attachment = $row['attachment'];
            $album = $message->meta['album'] ?? null;

            // Anything that adds height of its own keeps a message out of the grid, but
            // for the reply or forward header above the first photo.
            $tile = is_string($album) && ! $hidden && $attachment && blank($message->body) && ! $row['needsReply']
                && ! $attachment->isVideoMessage() && ! $attachment->isVoiceMessage()
                && ($attachment->isImage() || $attachment->isVideo());
            $key = $tile ? $album.'|'.$this->senderKey($message) : null;
            if ($key === $last && ($row['parent'] || $row['forwardedFrom'])) {
                $key = null;
            }

            if ($key !== null) {
                $runs[$key === $last ? $run : ++$run][] = $index;
            }
            $last = $key;
        }

        foreach ($runs as $members) {
            for ($i = count($members) - 1; $i >= 0; $i -= 2) {
                $right = $members[$i];
                // The divider would sit between the two.
                if ($i === 0 || $rows[$right]['startsUnread']) {
                    $rows[$right]['album'] = 'solo';
                    $i++;

                    continue;
                }
                $rows[$right]['album'] = 'right';
                $rows[$members[$i - 1]]['album'] = 'left';
            }
        }

        return $rows;
    }

    /**
     * The first message of the loaded window that was unread on opening. None while
     * an older, not yet loaded one could also have been unread. Asks no query.
     */
    private function firstUnread(Chat $component, iterable $days): int|string|null
    {
        if ($component->unreadSpan === null) {
            return null;
        }

        // Looked up when the reader asked for it: no need to judge from the window.
        if ($component->firstUnreadId !== null) {
            return $component->firstUnreadId;
        }

        [$since, $until] = $component->unreadSpan;
        $oldest = true;

        foreach ($days as $messages) {
            foreach ($messages as $message) {
                $sent = (string) $message->created_at?->format('Y-m-d H:i:s.u');

                if ($oldest && $component->canLoadOlder && ($since === '' || $sent > $since)) {
                    return null;
                }
                $oldest = false;

                if ($sent > $since && $sent <= $until && ! $message->belongsToAuth() && ! $message->isMembershipMessage()) {
                    return $message->getKey();
                }
            }
        }

        return null;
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
            $this->senderKey($message),
            ! $row['belongsToAuth'] && $scope['group'] ? $message->sendable?->wirechat_name : null,
            ! $row['belongsToAuth'] && ! $scope['private'] ? $message->sendable?->wirechat_avatar_url : null,
            $same($row['previousMessage']), $same($row['nextMessage']), $row['receipt'],
            // Includes sender runs, ownership and every current action permission.
            array_filter($row, is_bool(...)),
        ]));
    }

    /**
     * A string, so that the loose comparison of chunkBy() cannot mistake two senders.
     * A message without a sender is a run of its own.
     */
    private function senderKey($message): string
    {
        $sender = $message->sendable;

        // A service message ends a run, though it belongs to somebody.
        return $sender && ! isset($message->meta['service'])
            ? $sender->getMorphClass().':'.$sender->getKey()
            : 'message:'.$message->getKey();
    }

    /** The message beside this one, unless it is a service message. */
    private function neighbour($message): mixed
    {
        return isset($message?->meta['service']) ? null : $message;
    }

    private function row(int|string $key, $message, $messageGroup, array $context): array
    {
        ['auth' => $auth, 'isGroup' => $isGroup, 'authIsAdmin' => $authIsAdmin] = $context;

        $belongsToAuth = $message->belongsToAuth();
        $parent = $message->parent ?? null;
        // The parent relation retains deleted quotes. A stale reply reference
        // must never render a different chat's sender, caption or file label.
        if ($parent && (string) $parent->conversation_id !== (string) $context['conversation']->getKey()) {
            $parent = null;
        }
        // What fails its signature is shown as a notice and can only be removed: no file either.
        $tampered = $message->isTampered();
        $attachment = $tampered ? null : ($message->attachment ?? null);

        // Roles only matter in groups: both people of a private chat get the actions.
        $canUse = $authIsAdmin || ($isGroup
            ? (bool) $context['conversation']->group?->allowsMembersToSendMessages()
            : $context['authParticipant'] !== null);
        $canReply = $canUse && $context['replyEnabled'] && ! $context['readOnlyStorage'];
        // What the viewer deleted for themselves, or cleared (a deleted chat clears it too), stays gone in quotes.
        $clearedAt = $context['authParticipant']?->conversation_cleared_at;
        $cleared = $parent && (isset($context['deletedQuotes'][(int) $parent->getKey()])
            || ($clearedAt && $parent->created_at?->lte($clearedAt)));
        $quote = $parent && ! $cleared && $context['quoteEnabled'] ? $message->quote() : null;
        $canDeleteForEveryone = $canUse && $context['deleteEnabled']
            && ($message->ownedBy($auth) || ($authIsAdmin && $isGroup) || $context['deletesPeer']);
        $canDeleteForMe = $canUse && $context['deleteEnabled'] && ! $isGroup;
        $origin = $tampered ? null : ($message->meta['forwarded'] ?? null);
        // Forwarding only reads, but a file held back from the viewer cannot be passed on.
        $canForward = ! $tampered && $context['forwardEnabled'] && $context['authParticipant']
            && ! ($context['hidesAttachments'] && $message->isAttachment());
        // What can be picked in the history, to forward or delete several at once.
        $canSelect = $canForward || $canDeleteForEveryone || $canDeleteForMe;
        // "X pinned a message" and its like are not messages to act on.
        $service = $tampered ? null : ($message->meta['service'] ?? null);
        if ($message->isMembershipMessage()) {
            $service['text'] = app(MembershipMessages::class)->describe($message, $auth);
        }
        $pinState = $context['pins'];
        $pinnedMine = in_array($message->getKey(), $pinState['mine'], true);
        $pinnedAll = in_array($message->getKey(), $pinState['all'], true);
        $canPin = $context['pinEnabled'] && $context['authParticipant'] && ! $pinnedMine && ! $pinnedAll
            && ($pinState['forAll'] || ! $isGroup);
        $canUnpin = $pinnedMine || ($pinnedAll && $pinState['forAll']);
        // A private mark: anybody who reads the chat may set it.
        $canMarkImportant = $context['importantEnabled'] && $context['authParticipant'] && $service === null;
        $isImportant = $canMarkImportant && isset($context['important'][(int) $message->getKey()]);
        // Copying and downloading only read, so they do not need send permission.
        $canCopy = ! $tampered && $context['copyEnabled'] && filled($message->body);
        $canDownload = ! $tampered && $context['downloadEnabled'] && ! $context['hidesAttachments'] && $attachment && $context['authParticipant'];
        $canEdit = ! $tampered && $context['editEnabled'] && $context['canPostMessages'] && $belongsToAuth
            && ! $message->isAttachment() && filled($message->body);
        $canReact = $context['canPostMessages'] && $context['reactionEmojis'] !== [];
        $canSeeReactors = $context['hasReactions'] && $context['authParticipant'] && $message->reactions->isNotEmpty();
        // The list of readers is asked for when the menu opens, not for each row.
        $canShowReadInfo = $context['readTimesEnabled'] && $context['authParticipant'] && $belongsToAuth
            && ! $context['conversation']->isSelfConversation()
            && (bool) $message->created_at?->gte(now()->subDays(MessageReceipts::READ_TIME_DAYS));
        $needsReply = $service === null && isset($context['replyMarks'][(int) $message->getKey()]);
        $canAskForReply = $context['mayAskForReply'] && $belongsToAuth && $service === null && ! $needsReply;
        $canRemoveReplyMark = $needsReply && $belongsToAuth;
        $hasDropdown = $canShowReadInfo || $canSeeReactors || $canDeleteForEveryone || $canDeleteForMe || $canReply
            || $canCopy || $canDownload || $canEdit || $canReact || $canForward || $canSelect || $canPin || $canUnpin || $canMarkImportant
            || $canAskForReply || $canRemoveReplyMark;
        // A menu of one entry is that entry: a lone reply already has its own
        // button, anything else is drawn as a button of its own.
        $opensAttachment = $attachment && ! $context['hidesAttachments']
            && ($attachment->isVideoMessage() || (! $attachment->isVoiceMessage() && ($attachment->isImage() || $attachment->isVideo())));
        $menuEntries = count(array_filter([
            $canReact, $canReact, $canSeeReactors, $canCopy, $opensAttachment, $canDownload, $canEdit, $canReply,
            $canDeleteForEveryone && ! $context['deletesBoth'], $canDeleteForMe && ! $context['deletesBoth'],
            $context['deletesBoth'] && ($canDeleteForEveryone || $canDeleteForMe),
            $canPin, $canUnpin, $canForward, $canSelect, $canMarkImportant,
            $canAskForReply, $canRemoveReplyMark,
            $canReply && $context['quoteEnabled'] && ! $tampered && filled($message->body) && ! $message->isEmoji(),
        ]));
        if ($menuEntries === 1 && $canReply && ! $canShowReadInfo) {
            $hasDropdown = false;
        }
        if ($service !== null) {
            [$canReply, $canForward, $canPin, $canUnpin, $canReact, $canSeeReactors, $canShowReadInfo, $canDeleteForEveryone, $canDeleteForMe, $canSelect, $hasDropdown] = array_fill(0, 11, false);
        }

        $you = __('wirechat::chat.labels.you');
        $name = fn ($of): string => $of->sendable->wirechat_name ?? __('wirechat::chat.labels.user');

        $video = ['videoWidth' => 0, 'videoHeight' => 0, 'videoFrameOrientation' => null];

        if ($attachment && ! $context['hidesAttachments'] && $attachment->isVideo()) {
            $video = MediaFrame::video($attachment);
        }

        $sender = $parent ? ($message->ownedBy($auth) ? $you : $name($message)) : null;
        $receiver = $parent ? ($parent->ownedBy($auth) ? $you : $name($parent)) : null;

        return $video + [
            'key' => $key,
            'message' => $message,
            'belongsToAuth' => $belongsToAuth,
            'parent' => $parent,
            'attachment' => $attachment,
            'isEmoji' => $message->isEmoji(),
            'canUseConversationMessageActions' => $canUse,
            'canReplyToMessage' => $canReply,
            'canDeleteMessageForEveryone' => $canDeleteForEveryone,
            'canDeleteMessageForMe' => $canDeleteForMe,
            'usesDeleteDialog' => $context['deletesBoth'],
            // The text of a message deleted for both must not live on in a quote.
            'quotesDeleted' => $cleared || (($context['deletesBoth'] || $quote !== null) && $parent?->trashed() === true),
            'quote' => $quote,
            'canQuoteMessage' => $canReply && $context['quoteEnabled'] && ! $tampered && filled($message->body) && ! $message->isEmoji(),
            'canCopyMessage' => $canCopy,
            'canForwardMessage' => $canForward,
            'canSelectMessage' => $canSelect,
            'canPinMessage' => $canPin,
            'canUnpinMessage' => $canUnpin,
            'canMarkImportant' => $canMarkImportant,
            'isImportant' => $isImportant,
            'needsReply' => $needsReply,
            'canAskForReply' => $canAskForReply,
            'canRemoveReplyMark' => $canRemoveReplyMark,
            'service' => is_array($service) ? $service : null,
            // The name the copy was stored with, and whether it may link to the account.
            'forwardedFrom' => is_array($origin) ? ['name' => $origin['name'] ?? null, 'linked' => isset($origin['id']) && $context['forwardEnabled']] : null,
            'canDownloadAttachment' => $canDownload,
            'canEditMessage' => $canEdit,
            'canReactToMessage' => $canReact,
            'canSeeReactors' => $canSeeReactors,
            'canShowReadInfo' => $canShowReadInfo,
            // Published body views still read it. Editing happens in the composer.
            'isEditing' => false,
            'hasDropdownMessageActions' => $hasDropdown,
            'hasSingleMessageAction' => $menuEntries === 1 && ! $canShowReadInfo,
            'opensAttachment' => $opensAttachment,
            'hasMessageActions' => $canReply || $hasDropdown,
            // The id every action of this message sends back, encrypted once.
            'encryptedId' => $canReply || $hasDropdown ? encrypt($message->id) : null,
            // Neighbours within the same day.
            'previousMessage' => $key > 0 ? $this->neighbour($messageGroup->get($key - 1)) : null,
            'nextMessage' => $this->neighbour($key < $messageGroup->count() - 1 ? $messageGroup->get($key + 1) : null),
            'sender' => $sender,
            'receiver' => $receiver,
            'replyLabel' => match (true) {
                ! $parent => null,
                $parent->ownedBy($auth) && $message->ownedBy($auth) => __('wirechat::chat.labels.you_replied_to_yourself'),
                $parent->ownedBy($auth) => __('wirechat::chat.labels.participant_replied_to_you', ['sender' => $sender]),
                $message->ownedBy($parent->sendable) => __('wirechat::chat.labels.participant_replied_to_themself', ['sender' => $sender]),
                default => __('wirechat::chat.labels.participant_replied_other_participant', ['sender' => $sender, 'receiver' => $receiver]),
            },
            'reactionGroups' => $context['hasReactions'] ? $this->reactionGroups($message, $context['authParticipant']) : [],
        ];
    }

    private function reactionGroups($message, $authParticipant): array
    {
        return $message->reactions->groupBy('emoji')->map(fn ($reactions, $emoji): array => [
            'emoji' => $emoji,
            'reactions' => $reactions,
            'reactedByAuth' => $authParticipant && $reactions->contains('participant_id', $authParticipant->getKey()),
            'reactorNames' => $reactions->map(fn ($reaction) => $reaction->participant?->participantable?->wirechat_name)->filter()->implode(', '),
        ])->values()->all();
    }
}
