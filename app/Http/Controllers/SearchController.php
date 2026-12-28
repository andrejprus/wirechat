<?php

namespace Wirechat\Wirechat\Http\Controllers;

use DateTimeZone;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use ReflectionClass;
use ReflectionMethod;
use Wirechat\Wirechat\Enums\MessageType;
use Wirechat\Wirechat\Facades\Wirechat;
use Wirechat\Wirechat\Models\Conversation;
use Wirechat\Wirechat\Models\Message;
use Wirechat\Wirechat\PanelRegistry;
use Wirechat\Wirechat\Policies\ConversationPolicy;
use Wirechat\Wirechat\Queries\MessageSearch;
use Wirechat\Wirechat\Services\AgeRestrictions;
use Wirechat\Wirechat\Services\ChatLocks;
use Wirechat\Wirechat\Services\DateFormats;
use Wirechat\Wirechat\Support\Access;
use Wirechat\Wirechat\Support\Like;
use Wirechat\Wirechat\Support\MediaDuration;
use Wirechat\Wirechat\Support\SharedMedia;
use Wirechat\Wirechat\Traits\InteractsWithWirechat;

/**
 * Message search of one chat or of all chats of the user, the days of its
 * calendar, its senders, and the shared media lists. Reads only.
 */
class SearchController
{
    private const PAGE = 30;

    public function chat(Request $request, string $conversation, PanelRegistry $panels): JsonResponse
    {
        $panel = $panels->getCurrent();
        abort_unless($panel->hasMessageSearch(), 404);

        $user = $request->user();
        $chat = Wirechat::conversationModelClass()::find($conversation);
        // The same answer for a chat that is not there and one that is not theirs.
        abort_unless($chat !== null && Access::conversation($user, 'viewChat', $chat), 404);
        abort_if(app(ChatLocks::class)->isClosed($chat->getKey(), $user), 423);

        $input = $this->input($request);
        $zone = $this->timezone($input['timezone'] ?? null);
        $hidden = $chat->hidesAttachmentsFrom($user, $panel);
        $search = new MessageSearch($chat->messages()->getQuery());
        if ($hidden) {
            $search->withoutAttachments();
        }

        return $this->answer(match ($input['mode'] ?? 'results') {
            'days' => $this->days($search, $input, $zone),
            'day' => ['id' => isset($input['date']) ? $search->firstFrom($input['date'], $zone) : null],
            'senders' => ['senders' => $this->senders($chat, (string) ($input['q'] ?? ''))],
            'summary' => $this->summary($search, $zone),
            default => $this->results($search, $input, $zone, null),
        });
    }

    public function all(Request $request, PanelRegistry $panels): JsonResponse
    {
        $panel = $panels->getCurrent();
        abort_unless($panel->hasMessageSearch(), 404);

        $user = $request->user();
        $input = $this->input($request);
        $zone = $this->timezone($input['timezone'] ?? null);

        // Chats the user left or was removed from are not among these, nor the
        // ones the panel's own list query leaves out.
        $mine = Wirechat::participantModelClass()::query()->whereParticipantable($user)->select('conversation_id');
        $conversations = Wirechat::conversationModel()->newQuery();
        $conversations->whereIn($conversations->getModel()->getQualifiedKeyName(), $mine)->withoutClosedSelfChats()
            // A chat a minimum age closes would still be counted.
            ->whereNotIn($conversations->getModel()->getQualifiedKeyName(), app(AgeRestrictions::class)->lockedConversations($user));
        $listed = $panel->applyConversationsQueryModifier($conversations, $user)
            ->select($conversations->getModel()->getQualifiedKeyName())->reorder();
        $messages = Wirechat::messageModelClass()::query()->whereIn('conversation_id', $listed)
            // A chat with a PIN is searched from inside only, once it is open.
            ->whereNotIn('conversation_id', app(ChatLocks::class)->lockedConversations($user));

        // Files of a request that was not accepted stay unseen.
        if ($panel->hasMessageRequests()) {
            $pending = (new (Wirechat::messageRequestModelClass()))->newQuery()
                ->whereRecipient($user)->pending()->select('conversation_id');
            $messages->where(fn (Builder $query) => $query->whereNotIn('conversation_id', $pending)->orWhere(fn (Builder $other) => $other->exceptFileMessages()));
        }

        $search = new MessageSearch($messages);

        // A host's own rule can close single chats, which neither a mark nor a
        // total could leave out. Then the calendar has no marks and nothing is counted.
        $plain = $this->opensEveryOwnChat($user);
        if (($input['mode'] ?? 'results') === 'days') {
            return $this->answer($plain ? $this->days($search, $input, $zone) : ['days' => null, 'first' => null]);
        }

        return $this->answer($this->results($search, ['sender' => null] + $input, $zone, $user, $plain));
    }

    /**
     * Whether neither the user model nor a conversation policy of the host has a
     * rule of its own about which chats open. A Gate::before callback that
     * denies is not seen here.
     */
    private function opensEveryOwnChat(Model $user): bool
    {
        // A method of a trait reports the file of the trait.
        if (method_exists($user, 'canAccessConversation')
            && (new ReflectionMethod($user, 'canAccessConversation'))->getFileName() !== (new ReflectionClass(InteractsWithWirechat::class))->getFileName()) {
            return false;
        }

        $policy = Gate::forUser($user)->getPolicyFor(Wirechat::conversationModelClass());

        return $policy === null || $policy::class === ConversationPolicy::class;
    }

    /**
     * The days of a month to mark, and the month the years of the calendar begin at.
     *
     * @param  array<string, mixed>  $input
     * @return array{days: list<string>, first: ?string}
     */
    private function days(MessageSearch $search, array $input, string $zone): array
    {
        return [
            'days' => $search->days($input['month'] ?? now($zone)->format('Y-m'), $zone),
            'first' => $search->firstMonth($zone),
        ];
    }

    /** @return array<string, mixed> */
    private function input(Request $request): array
    {
        return $request->validate([
            'mode' => ['nullable', Rule::in(['results', 'days', 'day', 'senders', 'summary'])],
            'q' => ['nullable', 'string', 'max:100'],
            'type' => ['nullable', Rule::in(MessageSearch::TYPES)],
            'sender' => ['nullable', 'integer', 'min:1'],
            'date' => ['nullable', 'date_format:Y-m-d'],
            'since' => ['nullable', 'date_format:Y-m-d'],
            'until' => ['nullable', 'date_format:Y-m-d'],
            'month' => ['nullable', 'date_format:Y-m'],
            // A message id, with the time it was sent in the form `next` gives.
            'before' => ['nullable', 'string', 'regex:/\A[1-9]\d{0,17}(-\d{14})?\z/'],
            'timezone' => ['nullable', 'string', 'max:64'],
        ]);
    }

    /** @param  array<string, mixed>  $data */
    private function answer(array $data): JsonResponse
    {
        return response()->json($data)->header('Cache-Control', 'no-store, private');
    }

    private function timezone(?string $zone): string
    {
        return $zone !== null && in_array($zone, DateTimeZone::listIdentifiers(DateTimeZone::ALL_WITH_BC), true)
            ? $zone : (string) config('app.timezone', 'UTC');
    }

    /**
     * @param  array<string, mixed>  $input
     * @return array{items: list<array<string, mixed>>, more: bool, total: ?int, next: mixed}
     */
    private function results(MessageSearch $search, array $input, string $zone, ?Model $globalViewer, bool $counted = true): array
    {
        $term = trim((string) ($input['q'] ?? ''));
        [$id, $sent] = explode('-', (string) ($input['before'] ?? '')) + [1 => null];
        $before = $id === '' ? null : (int) $id;
        $at = $sent === null ? null : preg_replace('/\A(\d{4})(\d\d)(\d\d)(\d\d)(\d\d)(\d\d)\z/', '$1-$2-$3 $4:$5:$6', $sent);
        $search->containing($term)->ofType($input['type'] ?? null)
            ->from(isset($input['sender']) ? (int) $input['sender'] : null)
            ->on($input['date'] ?? null, $zone)
            ->between($input['since'] ?? null, $input['until'] ?? null, $zone);

        // Nothing asked for: the search of all chats does not list every message.
        if ($globalViewer !== null && $term === ''
            && ! isset($input['type']) && ! isset($input['date']) && ! isset($input['since']) && ! isset($input['until'])) {
            return ['items' => [], 'more' => false, 'total' => 0, 'next' => null];
        }

        // Only the first page carries the total.
        $page = $search->page($before, self::PAGE, $before === null && $counted, $at);
        $messages = $page['messages'];
        $chats = $globalViewer === null ? [] : $this->chats($messages, $globalViewer);

        return [
            // A chat the host's policy closes is not among these and gives no result.
            'items' => array_map(fn (Message $message): array => $this->item($message, $term, $zone)
                + ($globalViewer === null ? [] : $chats[$message->conversation_id]), $globalViewer === null
                    ? $messages
                    : array_values(array_filter($messages, fn (Message $message) => isset($chats[$message->conversation_id])))),
            // The next page continues after the last message looked at, shown or not.
            'next' => $messages === [] ? null : $this->cursor($messages[array_key_last($messages)]),
            'more' => $page['more'],
            'total' => $page['total'],
        ];
    }

    /**
     * What an info panel shows of the shared media: how much of each kind, and
     * the newest photos and videos.
     *
     * @return array{counts: array<string, int>, recent: list<array<string, mixed>>}
     */
    /** The id and the send time: a message removed for good still says where to go on. */
    private function cursor(Message $message): int|string
    {
        $sent = $message->getRawOriginal('created_at');

        return $sent === null ? $message->getKey() : $message->getKey().'-'.preg_replace('/\D/', '', substr((string) $sent, 0, 19));
    }

    private function summary(MessageSearch $search, string $zone): array
    {
        $counts = $search->counts(SharedMedia::KINDS);
        $recent = $counts['media'] === 0 ? [] : $search->ofType('media')->page(null, 4)['messages'];

        return [
            'counts' => $counts,
            'recent' => array_map(fn (Message $message): array => $this->item($message, '', $zone), $recent),
        ];
    }

    /** @return array<string, mixed> */
    private function item(Message $message, string $term, string $zone): array
    {
        $attachment = $message->attachment;
        $sender = $message->participant?->participantable;
        $body = (string) $message->body;
        $at = $message->created_at?->toImmutable()->setTimezone($zone)->locale(app()->getLocale());
        $formats = app(DateFormats::class)->current();

        $item = [
            'id' => $message->getKey(),
            'conversation' => $message->conversation_id,
            'sender' => (string) ($sender->wirechat_name ?? __('wirechat::chat.labels.user')),
            // The accessor answers null to a viewer the owner hides the photo from.
            'avatar' => $sender?->wirechat_avatar_url,
            'time' => $at === null ? null : $formats->dateTime($at, 'lll'),
            'clock' => $at === null ? null : $formats->time($at),
            'day' => match (true) {
                $at === null => '',
                $at->isToday() => __('wirechat::chat.message_groups.today'),
                $at->isYesterday() => __('wirechat::chat.message_groups.yesterday'),
                default => $formats->date($at),
            },
            'month' => $at?->isoFormat('MMMM YYYY'),
            'text' => $text = $this->snippet($body, $term),
            'parts' => $this->highlight($text, $term),
            'links' => [],
            'kind' => 'text',
        ];

        if ($message->type === MessageType::LINK) {
            // The same parser that makes the links of a bubble.
            $links = array_filter(Wirechat::linkifyMessage($body), static fn (array $part): bool => $part['is_link']);
            $item['links'] = array_map(static fn (array $part): array => [
                'label' => $part['text'],
                'url' => $part['href'],
            ], array_slice(array_values($links), 0, 5));
        }

        if ($attachment === null) {
            return $item;
        }

        $mime = (string) $attachment->mime_type;

        return array_merge($item, [
            'kind' => match (true) {
                $attachment->isVoiceMessage() => 'voice',
                $attachment->isVideoMessage() => 'video-message',
                str_starts_with($mime, 'image/') && $mime !== 'image/svg+xml' => 'photo',
                str_starts_with($mime, 'video/') => 'video',
                str_starts_with($mime, 'audio/') => 'music',
                default => 'file',
            },
            'attachment' => $attachment->getKey(),
            'name' => $attachment->original_name,
            'nameParts' => $this->highlight((string) $attachment->original_name, $term),
            'url' => $attachment->url,
            'thumb' => str_starts_with($mime, 'image/') ? ($attachment->thumbnailUrl('small') ?? $attachment->url) : null,
            'size' => $attachment->getAttribute('formatted_size'),
            'extension' => $attachment->extension,
            'category' => SharedMedia::category((string) $attachment->extension),
            'date' => $at === null ? null : $formats->date($at, 'll'),
            'duration' => $duration = $attachment->durationSeconds(),
            'length' => $duration === null ? null : MediaDuration::label($duration),
        ]);
    }

    /** The part of a long text around what was found. */
    private function snippet(string $body, string $term): string
    {
        $body = trim((string) preg_replace('~\s+~u', ' ', $body));
        $found = $this->matches($body, $term);
        $start = max(0, ($found[0][0] ?? 0) - 40);

        return ($start > 0 ? '…' : '').Str::limit(mb_substr($body, $start), 140, '…');
    }

    /**
     * The text cut into what was found and what lies around it. The page prints
     * each part as text.
     *
     * @return list<array{t: string, hit: bool}>
     */
    private function highlight(string $text, string $term): array
    {
        $parts = [];
        $at = 0;
        foreach ($this->matches($text, $term) as [$start, $length]) {
            if ($start > $at) {
                $parts[] = ['t' => mb_substr($text, $at, $start - $at), 'hit' => false];
            }
            $parts[] = ['t' => mb_substr($text, $start, $length), 'hit' => true];
            $at = $start + $length;
        }
        if ($at < mb_strlen($text)) {
            $parts[] = ['t' => mb_substr($text, $at), 'hit' => false];
        }

        return $parts;
    }

    /**
     * Where the term stands in the text, whatever the case of either. Folding can
     * lengthen a letter, so each folded character remembers the one it came from.
     *
     * @return list<array{int, int}> start and length, in characters of the text
     */
    private function matches(string $text, string $term): array
    {
        $needle = (string) Like::fold($term);
        if ($needle === '' || $text === '') {
            return [];
        }

        $folded = '';
        $origin = [];
        foreach (mb_str_split($text) as $index => $character) {
            $piece = (string) Like::fold($character);
            $folded .= $piece;
            array_push($origin, ...array_fill(0, mb_strlen($piece), $index));
        }

        $found = [];
        $from = 0;
        $end = 0;
        $length = mb_strlen($needle);
        while (($position = mb_strpos($folded, $needle, $from)) !== false) {
            $start = max($origin[$position], $end);
            $end = $origin[$position + $length - 1] + 1;
            if ($end > $start) {
                $found[] = [$start, $end - $start];
            }
            $from = $position + $length;
        }

        return $found;
    }

    /**
     * What a row of the search of all chats says of its chat.
     *
     * @param  list<Message>  $messages
     * @return array<int|string, array{chat: string, chatAvatar: ?string, group: bool}>
     */
    private function chats(array $messages, Model $viewer): array
    {
        $found = Wirechat::conversationModelClass()::query()
            ->whereKey(array_unique(array_map(static fn (Message $message) => $message->conversation_id, $messages)))
            ->with(['group.cover', 'participants'])->get();
        // Only a private chat is named after a member: a group's accounts stay unread.
        (new Collection($found->reject(fn (Conversation $chat) => $chat->isGroup())->flatMap(fn (Conversation $chat) => $chat->participants)->all()))
            ->load('participantable');

        $chats = [];
        foreach ($found as $chat) {
            if (! Access::conversation($viewer, 'viewChat', $chat)) {
                continue;
            }
            $group = $chat->isGroup() ? $chat->group : null;
            $peer = $chat->isGroup() ? null
                : ($chat->isSelfConversation() ? $viewer : $chat->peerParticipant($viewer)?->participantable);

            $chats[$chat->getKey()] = [
                'chat' => (string) ($chat->isGroup() ? $group?->name : $peer?->wirechat_name),
                'chatAvatar' => $chat->isGroup() ? $group?->coverImageUrl('small') : $peer?->wirechat_avatar_url,
                'group' => $chat->isGroup(),
            ];
        }

        return $chats;
    }

    /** @return list<array{id: int, name: string, avatar: ?string}> */
    private function senders(Conversation $chat, string $term): array
    {
        $needle = (string) Like::fold(trim($term));
        $found = [];
        foreach ($chat->participants()->with('participantable')->lazyById(200) as $member) {
            $name = (string) ($member->participantable->wirechat_name ?? '');
            if ($name !== '' && ($needle === '' || str_contains((string) Like::fold($name), $needle))) {
                $found[] = ['id' => (int) $member->getKey(), 'name' => $name, 'avatar' => $member->participantable->wirechat_avatar_url];
                if (count($found) === 30) {
                    break;
                }
            }
        }

        return $found;
    }
}
