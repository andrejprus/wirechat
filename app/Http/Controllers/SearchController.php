<?php

namespace Wirechat\Wirechat\Http\Controllers;

use DateTimeZone;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Wirechat\Wirechat\Enums\MessageRequestStatus;
use Wirechat\Wirechat\Enums\MessageType;
use Wirechat\Wirechat\Facades\Wirechat;
use Wirechat\Wirechat\Models\Conversation;
use Wirechat\Wirechat\Models\Message;
use Wirechat\Wirechat\PanelRegistry;
use Wirechat\Wirechat\Queries\MessageSearch;
use Wirechat\Wirechat\Support\Access;
use Wirechat\Wirechat\Support\Like;
use Wirechat\Wirechat\Support\MediaDuration;
use Wirechat\Wirechat\Support\SharedMedia;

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

        $input = $this->input($request);
        $zone = $this->timezone($input['timezone'] ?? null);
        $hidden = $chat->hidesAttachmentsFrom($user, $panel);
        $search = new MessageSearch($chat->messages()->getQuery());
        if ($hidden) {
            $search->withoutAttachments();
        }

        return $this->answer(match ($input['mode'] ?? 'results') {
            'days' => ['days' => $search->days($input['month'] ?? now($zone)->format('Y-m'), $zone)],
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
        $conversations->whereIn($conversations->getModel()->getQualifiedKeyName(), $mine)->withoutClosedSelfChats();
        $listed = $panel->applyConversationsQueryModifier($conversations, $user)
            ->select($conversations->getModel()->getQualifiedKeyName())->reorder();
        $messages = Wirechat::messageModelClass()::query()->whereIn('conversation_id', $listed);

        // Files of a request that was not accepted stay unseen.
        if ($panel->hasMessageRequests()) {
            $pending = (new (Wirechat::messageRequestModelClass()))->newQuery()
                ->where('recipient_type', $user->getMorphClass())->where('recipient_id', $user->getKey())
                ->where('status', MessageRequestStatus::PENDING->value)->select('conversation_id');
            $messages->where(fn (Builder $query) => $query->whereNotIn('conversation_id', $pending)->orWhere('type', '!=', 'attachment'));
        }

        return $this->answer($this->results(new MessageSearch($messages), ['sender' => null] + $input, $zone, $user));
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
            'month' => ['nullable', 'date_format:Y-m'],
            'before' => ['nullable', 'integer', 'min:1'],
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
    private function results(MessageSearch $search, array $input, string $zone, ?Model $globalViewer): array
    {
        $term = trim((string) ($input['q'] ?? ''));
        $before = isset($input['before']) ? (int) $input['before'] : null;
        $search->containing($term)->ofType($input['type'] ?? null)
            ->from(isset($input['sender']) ? (int) $input['sender'] : null)
            ->on($input['date'] ?? null, $zone);

        // Nothing asked for: the search of all chats does not list every message.
        if ($globalViewer !== null && $term === '' && ! isset($input['type']) && ! isset($input['date'])) {
            return ['items' => [], 'more' => false, 'total' => 0, 'next' => null];
        }

        $page = $search->page($before, self::PAGE);
        $messages = $page['messages'];
        $names = $globalViewer === null ? [] : $this->chatNames($messages, $globalViewer);

        return [
            // A chat the host's policy closes has no name here and gives no result.
            'items' => array_map(fn (Message $message): array => $this->item($message, $term, $zone)
                + ($globalViewer === null ? [] : ['chat' => $names[$message->conversation_id]]), $globalViewer === null
                    ? $messages
                    : array_values(array_filter($messages, fn (Message $message) => isset($names[$message->conversation_id])))),
            // The next page continues after the last message looked at, shown or not.
            'next' => $messages === [] ? null : $messages[array_key_last($messages)]->getKey(),
            'more' => $page['more'],
            'total' => $before === null ? $search->count() : null,
        ];
    }

    /**
     * What an info panel shows of the shared media: how much of each kind, and
     * the newest photos and videos.
     *
     * @return array{counts: array<string, int>, recent: list<array<string, mixed>>}
     */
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

        $item = [
            'id' => $message->getKey(),
            'conversation' => $message->conversation_id,
            'sender' => (string) ($sender->wirechat_name ?? __('wirechat::chat.labels.user')),
            'time' => $at?->isoFormat('lll'),
            'month' => $at?->isoFormat('MMMM YYYY'),
            'text' => $this->snippet($body, $term),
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
            'url' => $attachment->url,
            'thumb' => str_starts_with($mime, 'image/') ? ($attachment->thumbnailUrl('small') ?? $attachment->url) : null,
            'size' => $attachment->getAttribute('formatted_size'),
            'extension' => $attachment->extension,
            'category' => SharedMedia::category((string) $attachment->extension),
            'date' => $at?->isoFormat('ll'),
            'duration' => $duration = $attachment->durationSeconds(),
            'length' => $duration === null ? null : MediaDuration::label($duration),
        ]);
    }

    /** The part of a long text around what was found. */
    private function snippet(string $body, string $term): string
    {
        $body = trim((string) preg_replace('~\s+~u', ' ', $body));
        $found = $term === '' ? false : mb_stripos((string) Like::fold($body), (string) Like::fold($term));
        $start = max(0, (int) $found - 40);

        return ($start > 0 ? '…' : '').Str::limit(mb_substr($body, $start), 140, '…');
    }

    /**
     * @param  list<Message>  $messages
     * @return array<int|string, string>
     */
    private function chatNames(array $messages, Model $viewer): array
    {
        return Wirechat::conversationModelClass()::query()
            ->whereKey(array_unique(array_map(static fn (Message $message) => $message->conversation_id, $messages)))
            ->with(['group', 'participants.participantable'])->get()
            ->filter(fn (Conversation $chat) => Access::conversation($viewer, 'viewChat', $chat))
            ->mapWithKeys(fn (Conversation $chat) => [$chat->getKey() => (string) ($chat->isGroup()
                ? $chat->group?->name
                : ($chat->isSelfConversation() ? $viewer->wirechat_name : $chat->peerParticipant($viewer)?->participantable?->wirechat_name))])
            ->all();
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
