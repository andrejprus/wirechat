<?php

namespace Wirechat\Wirechat\Ui\Presenters;

use Closure;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Wirechat\Wirechat\Facades\Wirechat;
use Wirechat\Wirechat\Helpers\Helper;
use Wirechat\Wirechat\Models\Attachment;
use Wirechat\Wirechat\Models\Conversation;
use Wirechat\Wirechat\Models\Message;
use Wirechat\Wirechat\Models\Participant;
use Wirechat\Wirechat\Models\Scopes\WithoutRemovedMessages;
use Wirechat\Wirechat\Panel;
use Wirechat\Wirechat\Services\ImportantMessages;
use Wirechat\Wirechat\Services\MembershipMessages;
use Wirechat\Wirechat\Services\MessageReceipts;
use Wirechat\Wirechat\Services\ReplyMarks;
use Wirechat\Wirechat\Support\MediaFrame;

/**
 * What each loaded message of an open chat shows, and what the viewer may do with
 * it. The caller has checked that the viewer may see the chat and gives only the
 * messages of its history that the viewer may see.
 *
 * The rows carry models: a row is never sent to a browser as it is. Where
 * `quotesDeleted` is true `parent` must not be shown, where `hidesAttachments` is
 * true neither may `attachment` or anything of the parent's, and `message` holds
 * whatever is stored, also of a message that fails its signature.
 */
class ChatMessagesPresenter
{
    /** Stored beside the typed settings, which keeps keys it does not know. */
    public const string QUICK_REACTION = 'quick_reaction';

    /**
     * The panel's answers for the messages of a chat.
     *
     * @return array<string, mixed>
     */
    public function options(Panel $panel): array
    {
        $reactions = $panel->hasMessageReactions();

        return [
            'canParseMessageUrls' => $panel->canParseMessageUrls(),
            'hasSolidColorTone' => $panel->hasSolidColorTone(),
            'copyEnabled' => $panel->hasCopyMessageAction(),
            'downloadEnabled' => $panel->hasDownloadAttachmentAction(),
            'editEnabled' => $panel->hasEditMessageAction(),
            'replyEnabled' => $panel->hasMessageReplyAction(),
            'quoteEnabled' => $panel->hasMessageQuoteAction(),
            'forwardEnabled' => $panel->hasMessageForwarding(),
            'pinEnabled' => $panel->hasMessagePinning(),
            'importantEnabled' => $panel->hasImportantMessages(),
            'replyMarksEnabled' => $panel->hasReplyMarks(),
            'deleteEnabled' => $panel->hasDeleteMessageActions(),
            'deleteForBothEnabled' => $panel->hasDeleteAnyMessageInPrivateChats(),
            'hasReactions' => $reactions,
            'readTimesEnabled' => $panel->hasMessageReadTimes(),
            'reactionEmojis' => $reactions ? $panel->getReactionEmojis() : [],
        ];
    }

    /** The emoji a double tap leaves, or an empty string when the person turned it off. */
    public function quickReaction(Panel $panel, Model|Authenticatable|null $viewer): string
    {
        $allowed = $panel->getReactionEmojis();
        $stored = $viewer instanceof Model ? $viewer->getRelationValue('wirechatSettings')?->data[self::QUICK_REACTION] ?? null : null;

        if ($stored === '' || in_array($stored, $allowed, true)) {
            return $stored;
        }

        return in_array('❤️', $allowed, true) ? '❤️' : ($allowed[0] ?? '');
    }

    /**
     * Originals of these replies that the viewer deleted for themselves: a reply
     * must not show them their text or file again.
     *
     * @param  Collection<int, Message>  $loaded
     * @return array<int, true> keyed by message id
     */
    public function deletedQuotes(Model|Authenticatable|null $viewer, Collection $loaded): array
    {
        $ids = $loaded->pluck('reply_id')->filter()->unique()->values()->all();

        if ($ids === [] || ! $viewer) {
            return [];
        }

        return Wirechat::messageModelClass()::query()->withoutGlobalScopes()->whereKey($ids)
            ->whereHas('actions', WithoutRemovedMessages::deletionsBy($viewer))
            ->pluck('id')->mapWithKeys(static fn ($id): array => [(int) $id => true])->all();
    }

    /**
     * The loaded messages that ask for a reply.
     *
     * @param  Collection<int, Message>  $loaded
     * @return array<int, true>
     */
    public function replyMarks(Panel $panel, Collection $loaded): array
    {
        if (! $panel->hasReplyMarks()) {
            return [];
        }

        return app(ReplyMarks::class)->among($loaded->map(static fn ($message): int => (int) $message->getKey())->values()->all());
    }

    /**
     * @param  iterable<array-key, Collection<int, Message>>  $days  the loaded window, oldest first, by the day's label
     * @param  array<string, mixed>  $options  the panel's message options
     * @param  Closure(): array<int, true>  $deletedQuotes  the originals of replies that the viewer deleted for themselves
     * @param  Closure(): array{all: list<int>, mine: list<int>, forAll: bool}  $pins
     * @param  Closure(): array<int, true>  $replyMarks
     * @param  mixed  $peer  the other person of a private chat, when already read
     * @param  int|string|null  $firstUnread  that of firstUnread()
     * @param  (Closure(int|string, array<string, mixed>): array{revision: ?string, reuse: bool})|null  $revise  called for each row before albums are arranged
     * @return array<string, mixed>
     */
    public function present(
        Panel $panel,
        Model|Authenticatable|null $viewer,
        Conversation $conversation,
        ?Participant $participant,
        iterable $days,
        array $options,
        bool $canPost,
        bool $hidesAttachments,
        bool $isGroup,
        bool $isPrivate,
        Closure $deletedQuotes,
        Closure $pins,
        Closure $replyMarks,
        mixed $peer = null,
        int|string|null $firstUnread = null,
        ?Closure $revise = null,
    ): array {
        $list = [
            'previousMessage' => null,
            'authIsAdmin' => $participant?->isAdmin() ?? false,
            'canPostMessages' => $canPost,
            'hidesAttachments' => $hidesAttachments,
        ] + $options;

        $context = $list + [
            'auth' => $viewer,
            'conversation' => $conversation,
            'authParticipant' => $participant,
            'isGroup' => $isGroup,
        ];
        $context['deletedQuotes'] = $deletedQuotes();
        // Decided once for the whole list; the delete actions ask again.
        $context['deletesBoth'] = $list['deleteForBothEnabled'] && $isPrivate;
        $context['deletesPeer'] = $context['deletesBoth'] && $conversation->allowsDeletingPeerMessages($viewer);
        $context['pins'] = $pins();
        $context['replyMarks'] = $replyMarks();
        $context['mayAskForReply'] = $context['replyMarksEnabled'] && $context['canPostMessages']
            && app(ReplyMarks::class)->answerable($viewer, $conversation, $participant);
        // The viewer's own marks on the loaded window, read in one query.
        $context['important'] = $context['importantEnabled'] && $participant
            ? app(ImportantMessages::class)->among($participant, collect($days)->flatten(1)->map(static fn (Message $message): int => (int) $message->getKey())->values()->all())
            : [];
        // Storage nobody writes in: nothing to reply with there.
        $context['readOnlyStorage'] = $conversation->isSelf() && ! $panel->hasSelfMessaging();

        $rows = [];
        $links = [];
        $parents = [];

        // Read once, and only when the list shows a message of the viewer.
        $mark = false;
        $receipts = ! $conversation->isSelfConversation();
        $peers = [$conversation->getKey() => $peer];
        $receipt = function (Message $message) use (&$mark, $conversation, $viewer, $peers): string {
            $mark = $mark === false
                ? app(MessageReceipts::class)->watermarks($viewer, [$conversation->getKey()], $peers)[(string) $conversation->getKey()] ?? null
                : $mark;

            return MessageReceipts::state($mark, $message->created_at);
        };

        foreach ($days as $date => $messageGroup) {
            $rows[$date] = [];

            // A run is what one sender wrote without anybody in between. Only neighbours
            // count, so A, A, B, A is three runs, and a new day always starts one.
            foreach ($messageGroup->chunkBy(self::senderKey(...)) as $run) {
                $first = $run->keys()->first();

                foreach ($run as $key => $message) {
                    $row = $this->row($key, $message, $messageGroup, $context);
                    if ($row['parent'] && ! $row['quotesDeleted'] && ! $list['hidesAttachments']) {
                        $parents[$row['parent']->id] = $row['parent'];
                    }
                    $row['startsRun'] = $key === $first;
                    $row['startsUnread'] = $message->getKey() === $firstUnread;
                    $row['receipt'] = $receipts && $row['belongsToAuth'] ? $receipt($message) : null;
                    $rows[$date][] = $row + ($revise ? $revise($date, $row) : ['revision' => null, 'reuse' => false]);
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
            'searchesMessages' => $panel->hasMessageSearch(),
            'replyPhotos' => app(ReplyPreviewPresenter::class)->images($parents, $conversation, $panel),
        ];
    }

    /**
     * What was unread on opening: written by others after the first time and until
     * the second. An empty first time means nothing was ever read.
     *
     * @return array{string, string}|null
     */
    public function unreadSpan(?Participant $participant): ?array
    {
        if (! $participant) {
            return null;
        }

        return [
            (string) $participant->conversation_read_at?->format('Y-m-d H:i:s.u'),
            now()->format('Y-m-d H:i:s.u'),
        ];
    }

    /**
     * Whether what was unread may start before the loaded messages. Asks no query.
     *
     * @param  array{string, string}|null  $unreadSpan
     * @param  Message|null  $oldest  the oldest loaded one
     */
    public function mayHaveOlderUnread(?array $unreadSpan, bool $canLoadOlder, ?Message $oldest): bool
    {
        if ($unreadSpan === null || ! $canLoadOlder) {
            return false;
        }

        // The oldest loaded one is itself newer than what was read last.
        return $oldest !== null && ($unreadSpan[0] === ''
            || (string) $oldest->created_at?->format('Y-m-d H:i:s.u') > $unreadSpan[0]);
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
            $key = is_string($album) ? $album.'|'.self::senderKey($message) : null;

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
            $key = $tile ? $album.'|'.self::senderKey($message) : null;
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
     *
     * @param  array{string, string}|null  $unreadSpan  that of unreadSpan()
     * @param  int|null  $lookedUp  the first unread message, once it was looked up
     */
    public function firstUnread(?array $unreadSpan, ?int $lookedUp, bool $canLoadOlder, iterable $days): int|string|null
    {
        if ($unreadSpan === null) {
            return null;
        }

        // Looked up when the reader asked for it: no need to judge from the window.
        if ($lookedUp !== null) {
            return $lookedUp;
        }

        [$since, $until] = $unreadSpan;
        $oldest = true;

        foreach ($days as $messages) {
            foreach ($messages as $message) {
                $sent = (string) $message->created_at?->format('Y-m-d H:i:s.u');

                if ($oldest && $canLoadOlder && ($since === '' || $sent > $since)) {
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

    /** The day a message is listed under. */
    public static function day(Message $message): string
    {
        return $message->created_at === null ? '—' : Helper::formatChatDate($message->created_at);
    }

    /**
     * A string, so that the loose comparison of chunkBy() cannot mistake two senders.
     * A message without a sender is a run of its own.
     */
    public static function senderKey($message): string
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
