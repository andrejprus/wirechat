<?php

namespace Wirechat\Wirechat\Ui\State;

use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Database\Eloquent\Model;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Wirechat\Wirechat\Facades\Wirechat;
use Wirechat\Wirechat\Http\Resources\Ui\ChatFooterResource;
use Wirechat\Wirechat\Http\Resources\Ui\ChatHeaderResource;
use Wirechat\Wirechat\Http\Resources\Ui\MessageRowResource;
use Wirechat\Wirechat\Models\Conversation;
use Wirechat\Wirechat\Models\Message;
use Wirechat\Wirechat\Models\Participant;
use Wirechat\Wirechat\Panel;
use Wirechat\Wirechat\Queries\ChangeDigest;
use Wirechat\Wirechat\Queries\MessageHistory;
use Wirechat\Wirechat\Services\ChatLocks;
use Wirechat\Wirechat\Services\OpenChat;
use Wirechat\Wirechat\Services\Posting;
use Wirechat\Wirechat\Ui\Cursor;
use Wirechat\Wirechat\Ui\Presenters\AttachmentPresenter;
use Wirechat\Wirechat\Ui\Presenters\ChangeCheckPresenter;
use Wirechat\Wirechat\Ui\Presenters\ChatFooterPresenter;
use Wirechat\Wirechat\Ui\Presenters\ChatHeaderPresenter;
use Wirechat\Wirechat\Ui\Presenters\ChatLivePresenter;
use Wirechat\Wirechat\Ui\Presenters\ChatMessagesPresenter;
use Wirechat\Wirechat\Ui\Presenters\MessageTextPresenter;
use Wirechat\Wirechat\Ui\Presenters\PinnedMessagesPresenter;
use Wirechat\Wirechat\Ui\Slot;
use Wirechat\Wirechat\Ui\UiErrors;

/**
 * The reads of an open chat for its Vue screen. Every read passes the guards of the
 * chat's window first, in one order. Nothing here writes: nothing is marked read.
 *
 * @phpstan-type Members array{participant: Participant|null, receiverParticipant: Participant|null, receiver: mixed, direct: EloquentCollection<int, Participant>|null}
 * @phpstan-type Input array{around: ?string, window: ?string, older: bool, newer: bool, following: bool, unread: ?string}
 * @phpstan-type Position array{?string, int}
 * @phpstan-type Window array{messages: EloquentCollection<int, Message>, older: bool, newer: bool}
 */
class ChatState
{
    public function __construct(
        private readonly OpenChat $chats,
        private readonly Posting $posting,
        private readonly ChatLocks $locks,
        private readonly ChatMessagesPresenter $messages,
        private readonly MessageTextPresenter $text,
        private readonly AttachmentPresenter $attachments,
        private readonly PinnedMessagesPresenter $pins,
        private readonly ChatHeaderPresenter $headers,
        private readonly ChatFooterPresenter $footers,
        private readonly ChangeCheckPresenter $changes,
        private readonly ChatLivePresenter $live,
    ) {}

    /**
     * The chat of the address, once every guard of its window has passed, and the page
     * that a secret chat is read on instead. Nothing of a secret chat is read here.
     *
     * @return array{Conversation, ?string}
     */
    public function open(Panel $panel, Model $viewer, string $id): array
    {
        $conversation = Wirechat::conversationModelClass()::find($id);
        abort_if($conversation === null, 404);

        $this->chats->mustBeViewable($viewer, $conversation);
        $this->chats->mustBeListed($panel, $viewer, $conversation);

        if (($page = $this->chats->secretPage($panel, $conversation->getKey(), absolute: false)) !== null) {
            return [$conversation, $page];
        }

        $this->chats->mustBeUnlocked($viewer, $conversation);

        return [$conversation, null];
    }

    /**
     * The open chat: its newest messages, those around one (`around`, an id or
     * "unread"), or those the page holds (`window`, as the last answer gave it) with
     * one step more. The messages are always the whole window that the page then shows.
     *
     * @param  array<array-key, mixed>  $query  the query string, as the browser sent it
     * @return array<string, mixed>|string the answer, or the page of a secret chat
     */
    public function window(Panel $panel, Model $viewer, string $id, array $query): array|string
    {
        [$conversation, $page] = $this->open($panel, $viewer, $id);

        return $page ?? $this->read($panel, $viewer, $conversation, $this->input($query), sync: false);
    }

    /**
     * The first screen's data of a chat, for the page that draws its mount point: what
     * `window()` answers without a query, with the same guards. A refusal, or the page
     * to go to, stands in place of the data.
     *
     * @return array{data: array<string, mixed>}|array{redirect: string}|array{refused: array{status: int, code: string, message: string}}
     */
    public function embedded(Panel $panel, Model $viewer, string $id): array
    {
        try {
            $read = $this->window($panel, $viewer, $id, []);
        } catch (HttpExceptionInterface $e) {
            return ['refused' => UiErrors::refusal($e)];
        }

        return is_string($read) ? ['redirect' => $read] : ['data' => $read];
    }

    /**
     * The window a page holds, brought up to date. A reader at the end (`following`)
     * who is further behind than one step gets the newest messages.
     *
     * @param  array<array-key, mixed>  $query
     * @return array<string, mixed>|string
     */
    public function sync(Panel $panel, Model $viewer, string $id, array $query): array|string
    {
        [$conversation, $page] = $this->open($panel, $viewer, $id);

        return $page ?? $this->read($panel, $viewer, $conversation, $this->input($query), sync: true);
    }

    /** @return array<string, mixed>|string */
    public function header(Panel $panel, Model $viewer, string $id): array|string
    {
        [$conversation, $page] = $this->open($panel, $viewer, $id);

        return $page ?? ['header' => $this->headerData($panel, $viewer, $conversation, $this->members($panel, $viewer, $conversation))];
    }

    /**
     * @param  array<array-key, mixed>  $query
     * @return Input
     */
    private function input(array $query): array
    {
        $matching = static function (string $key, string $pattern) use ($query): ?string {
            $value = $query[$key] ?? null;
            abort_unless($value === null || (is_string($value) && preg_match($pattern, $value) === 1), 422);

            return $value;
        };
        $flag = static fn (string $key): bool => $matching($key, '/\A[01]\z/') === '1';
        $sealed = '/\A[A-Za-z0-9+\/=]{1,4000}\z/';
        $input = [
            'around' => $matching('around', '/\A(\d{1,18}|unread)\z/'),
            'window' => $matching('window', $sealed),
            'older' => $flag('older'),
            'newer' => $flag('newer'),
            'following' => $flag('following'),
            'unread' => $matching('unread', $sealed),
        ];
        // One step at a time, and only from a window the page holds.
        abort_if(($input['older'] && $input['newer']) || (($input['older'] || $input['newer']) && $input['window'] === null), 422);

        return $input;
    }

    /**
     * @param  Input  $input
     * @return array<string, mixed>
     */
    private function read(Panel $panel, Model $viewer, Conversation $conversation, array $input, bool $sync): array
    {
        $members = $this->members($panel, $viewer, $conversation);
        $participant = $members['participant'];
        $history = new MessageHistory($conversation);
        $scope = (string) $conversation->getKey();

        // The window the page holds, by the places of its ends: an end that was deleted
        // since still marks its place.
        $held = $input['window'] === null ? null : Cursor::open($input['window'], 'messages', $viewer, $scope);

        // What was unread when the chat was opened: reading it since has not changed that.
        $seen = $input['unread'] === null ? null : Cursor::open($input['unread'], 'unread', $viewer, $scope);
        $span = $seen === null ? $this->messages->unreadSpan($participant) : $seen['span'];
        $first = $seen['first'] ?? null;
        $anchor = null;
        $jumped = false;

        // Read before the messages: what changes meanwhile then shows as a change.
        $digest = (new ChangeDigest($panel, $viewer))->ofChat($conversation);

        if ($sync && $input['following'] && $held !== null) {
            $window = $this->follow($history, $held['top'], $held['count']);

            if ($window === null) {
                $window = $this->latest($history);
                [$span, $first, $jumped] = [$this->messages->unreadSpan($participant), null, true];
            }
        } elseif ($held !== null && $input['around'] === null) {
            $window = $this->held($history, $held['top'], $held['bottom'], $input['older'], $input['newer']);
        } elseif ($input['around'] === 'unread') {
            $found = $span === null ? null : $history->firstUnread($participant?->getKey(), $span[0], $span[1]);

            if ($found !== null) {
                $first = $anchor = (int) $found->getKey();
                $window = $this->around($conversation, $history, $anchor);
            } else {
                $window = $this->latest($history);
            }
        } elseif ($input['around'] !== null) {
            $anchor = (int) $input['around'];
            $window = $this->around($conversation, $history, $anchor);
        } else {
            $window = $this->latest($history);
        }

        // Everything that the page held is gone.
        if ($window['messages']->isEmpty() && $held !== null) {
            $window = $this->latest($history);
        }

        $messages = $window['messages'];
        MessageHistory::loadMissing($messages, MessageHistory::relations((bool) $panel->hasMessageReactions()), $members['direct']);

        $options = $this->messages->options($panel);
        $isGroup = $conversation->isGroup();
        $isPrivate = $conversation->isPrivate();
        $canPost = $this->posting->allows(
            $panel, $viewer, $conversation, $participant, $members['receiver'],
            fn (): bool => $this->posting->peerAccepts($viewer, $conversation, $members['receiver']),
        );
        $hidden = $conversation->hidesAttachmentsFrom($viewer, $panel);
        $pinState = $this->pins->state($panel, $viewer, $conversation);
        $days = $messages->groupBy(static fn (Message $message): string => ChatMessagesPresenter::day($message));

        $list = $this->messages->present(
            $panel, $viewer, $conversation, $participant, $days, $options, $canPost, $hidden, $isGroup, $isPrivate,
            fn (): array => $this->messages->deletedQuotes($viewer, $messages),
            static fn (): array => $pinState,
            fn (): array => $this->messages->replyMarks($panel, $messages),
            $members['receiver'],
            $this->messages->firstUnread($span, $first, $window['older'], $days),
        );

        $row = new MessageRowResource($panel, $viewer, $conversation, $list, $options, $isGroup, $isPrivate, $this->text, $this->attachments);
        $shown = [];
        foreach ($list['messageRows'] as $label => $rows) {
            $shown[] = [
                'label' => (string) $label,
                'date' => $rows[0]['message']->created_at?->toIso8601String(),
                'rows' => array_map($row->from(...), $rows),
            ];
        }

        $footer = $this->footers->requestState($panel, $viewer, $conversation, $participant, $members['receiverParticipant']);
        $footer = $this->footers->present(
            $panel, $viewer, $conversation, $participant, $members['receiver'], $footer['respond'], $footer['pending'],
            static fn (): bool => $canPost,
        );

        $header = $this->headerData($panel, $viewer, $conversation, $members);

        $answer = [
            'days' => $shown,
            // Sent back as it is, to read this window again or one step more.
            'window' => $messages->isEmpty() ? null : Cursor::seal('messages', $viewer, $scope, [
                'top' => MessageHistory::cursor($messages->first()),
                'bottom' => MessageHistory::cursor($messages->last()),
                'count' => $messages->count(),
            ]),
            'older' => $window['older'],
            'newer' => $window['newer'],
            'anchor' => $anchor,
            'jumped' => $jumped,
            'unread' => [
                // Also sealed when nothing was: sent back, it is not judged again.
                'cursor' => Cursor::seal('unread', $viewer, $scope, ['span' => $span, 'first' => $first]),
                // Whether to offer the way up to the first unread message.
                'above' => $first === null && $this->messages->mayHaveOlderUnread($span, $window['older'], $messages->first()),
            ],
            'unreadBelow' => $sync && ! $input['following'] ? $conversation->getUnreadCountFor($viewer) : 0,
            'head' => [
                'type' => $conversation->type->value,
                'header' => $header,
                'live' => $this->live->present($panel, $viewer, $conversation, $header['joinRequests'] !== null),
                'footer' => ChatFooterResource::from($footer, $this->footers->accepts($panel), $participant?->drafted_at !== null)
                    + ($footer['canCompose'] && $footer['hasMediaUploads'] ? ['photoEditor' => $this->footers->photoEditor($panel, $conversation)] : []),
                'authIsAdmin' => $list['authIsAdmin'],
                'canPost' => $canPost,
                'attachmentsHidden' => $hidden,
                'solidTone' => $options['hasSolidColorTone'],
                'searchesMessages' => $list['searchesMessages'],
                'reactions' => $options['hasReactions'] ? [
                    'all' => $options['reactionEmojis'],
                    'offered' => $list['reactionOptions'],
                    'more' => $list['hasMoreReactions'],
                    'quick' => $this->messages->quickReaction($panel, $viewer),
                ] : null,
                'pins' => $this->pinned($panel, $conversation, $pinState, $hidden),
                'media' => $this->attachments->mediaViewer($panel, $conversation, $hidden),
                // What a row's `entries` names.
                'messageEntries' => $panel->messageMenuDefinitions(),
            ],
            'changes' => [
                'url' => $this->changes->url($panel, $conversation),
                'digest' => $digest,
                'channels' => $this->changes->channels($panel, $viewer, $conversation),
            ],
        ];

        // A fresh opening: a host's parts are not drawn anew with each later read of the window.
        if (! $sync && $input['window'] === null && $input['unread'] === null) {
            $answer['slots'] = $panel->uiSlotEntries([Slot::ChatHeader, Slot::ChatNotice], $viewer, $conversation);
        }

        return $answer;
    }

    /** @return Members */
    private function members(Panel $panel, Model $viewer, Conversation $conversation): array
    {
        return $this->chats->members($panel, $viewer, $conversation, shipped: true);
    }

    /** @return Window */
    private function latest(MessageHistory $history): array
    {
        $page = $history->latestPage(MessageHistory::CHUNK + 1);

        return [
            'messages' => $this->collect($page->take(MessageHistory::CHUNK)->reverse()),
            'older' => $page->count() > MessageHistory::CHUNK,
            'newer' => false,
        ];
    }

    /**
     * A page on each side of a message of this chat that the viewer can see.
     *
     * @return Window
     */
    private function around(Conversation $conversation, MessageHistory $history, int $id): array
    {
        $anchor = $conversation->messages()->whereKey($id)->first();
        abort_unless($anchor instanceof Message, 409);
        $around = $history->around($anchor, MessageHistory::CHUNK);

        return ['messages' => $this->collect($around['messages']), 'older' => $around['older'], 'newer' => $around['newer']];
    }

    /**
     * The window a page holds, with one step above or below it. A window that grows
     * past its limit lets the other end go.
     *
     * @param  Position  $first
     * @param  Position  $last
     * @return Window
     */
    private function held(MessageHistory $history, array $first, array $last, bool $older, bool $newer): array
    {
        $messages = $history->newerPage($first[0], $first[1], MessageHistory::WINDOW, inclusive: true)
            ->filter(static fn (Message $message): bool => MessageHistory::cursor($message) <= $last)
            ->values();
        $moreOlder = $moreNewer = null;

        if ($older) {
            $page = $history->olderPage($first[0], $first[1], MessageHistory::CHUNK + 1);
            $moreOlder = $page->count() > MessageHistory::CHUNK;
            $messages = $page->take(MessageHistory::CHUNK)->reverse()->concat($messages)->values();

            if ($messages->count() > MessageHistory::WINDOW) {
                $messages = $messages->take(MessageHistory::WINDOW)->values();
                $moreNewer = true;
            }
        } elseif ($newer) {
            $page = $history->newerPage($last[0], $last[1], MessageHistory::CHUNK + 1);
            $moreNewer = $page->count() > MessageHistory::CHUNK;
            $messages = $messages->concat($page->take(MessageHistory::CHUNK))->values();

            if ($messages->count() > MessageHistory::WINDOW) {
                $messages = $messages->take(-MessageHistory::WINDOW)->values();
                $moreOlder = true;
            }
        }

        $top = $messages->first();
        $bottom = $messages->last();

        return [
            'messages' => $this->collect($messages),
            'older' => $moreOlder ?? ($top !== null && $history->hasOlder(...MessageHistory::cursor($top))),
            'newer' => $moreNewer ?? ($bottom !== null && $history->after(...MessageHistory::cursor($bottom))->exists()),
        ];
    }

    /**
     * The window of a reader at the end, from its first message on. Null when more
     * than one step came in meanwhile, or nothing is left of it.
     *
     * @param  Position  $first
     * @return Window|null
     */
    private function follow(MessageHistory $history, array $first, int $count): ?array
    {
        $messages = $history->newerPage($first[0], $first[1], $count + MessageHistory::CHUNK, inclusive: true);
        $messages = $this->collect($messages->take(-MessageHistory::WINDOW));
        $top = $messages->first();
        $bottom = $messages->last();

        if ($top === null || $bottom === null || $history->after(...MessageHistory::cursor($bottom))->exists()) {
            return null;
        }

        return ['messages' => $messages, 'older' => $history->hasOlder(...MessageHistory::cursor($top)), 'newer' => false];
    }

    /**
     * @param  iterable<int, Message>  $messages
     * @return EloquentCollection<int, Message>
     */
    private function collect(iterable $messages): EloquentCollection
    {
        $collected = new EloquentCollection;
        foreach ($messages as $message) {
            $collected->push($message);
        }

        return $collected;
    }

    /**
     * @param  Members  $members
     * @return array<string, mixed>
     */
    private function headerData(Panel $panel, Model $viewer, Conversation $conversation, array $members): array
    {
        $header = $this->headers->present($panel, $viewer, $conversation, $members['participant'], $members['receiver']);
        // Only a current member is told how many there are.
        $count = $conversation->isGroup() && $members['participant'] ? $this->headers->memberCount($conversation) : null;

        return ChatHeaderResource::from($header, [
            'search' => $header['offersSearch'] ? $this->headers->searchUrl($panel, $conversation) : null,
            'peerStatus' => $this->headers->peerStatus($panel, $viewer, $conversation, $members['receiver']),
            'memberCount' => $count,
            'statusLine' => $this->headers->statusLine($panel, $conversation, $count),
            'lockable' => $this->locks->has($conversation->getKey(), $viewer),
        ]);
    }

    /**
     * The bar of pinned messages and the list it opens.
     *
     * @param  array{all: list<int>, mine: list<int>, forAll: bool}  $state
     * @return array<string, mixed>|null
     */
    private function pinned(Panel $panel, Conversation $conversation, array $state, bool $hidden): ?array
    {
        if (! $panel->hasMessagePinning()) {
            return null;
        }

        $pinned = $this->pins->messages($conversation, $state);
        $bar = $this->pins->bar($conversation, $pinned, null, $state, $hidden);

        return [
            'items' => $pinned->map(fn (Message $message): array => [
                'id' => $message->getKey(),
                'by' => $message->sendable?->wirechat_name,
                'listLabel' => $bar['pinLabels'][$message->getKey()],
                'token' => in_array($message->getKey(), $bar['unpinnablePins'], true) ? encrypt($message->getKey()) : null,
                ...$this->pins->current($message, $hidden),
            ])->values()->all(),
            'asksForBoth' => $bar['pinAsksForBoth'],
            'unpinAll' => $bar['offersUnpinAll'],
            'forAll' => $state['forAll'],
        ];
    }
}
