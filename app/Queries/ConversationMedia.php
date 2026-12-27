<?php

namespace Wirechat\Wirechat\Queries;

use Illuminate\Database\Eloquent\Builder;
use Wirechat\Wirechat\Enums\MessageType;
use Wirechat\Wirechat\Models\Conversation;
use Wirechat\Wirechat\Models\Message;

/**
 * The photos and videos of a conversation, oldest first, as far as the signed-in
 * user can see their messages. Voice and video messages are not part of it.
 */
final readonly class ConversationMedia
{
    /** A text sent with files is created with them, in one transaction. */
    private const SENT_TOGETHER_SECONDS = 1;

    private const CAPTION_LOOKAHEAD = 20;

    public function __construct(private Conversation $conversation) {}

    /**
     * A page around one file, or the files before or after one.
     *
     * @return array{messages: list<Message>, earlier: bool, later: bool, total: int, offset: int}|null
     */
    public function page(int $attachmentId, ?string $direction, int $limit = 12): ?array
    {
        $current = $this->media()->whereHas('attachment', fn (Builder $query) => $query->whereKey($attachmentId))
            ->with(['attachment', 'participant.participantable'])
            ->first();

        if (! $current instanceof Message) {
            return null;
        }

        $before = $direction === 'after' ? [] : $this->beside($current, '<', $limit + 1);
        $after = $direction === 'before' ? [] : $this->beside($current, '>', $limit + 1);
        $earlier = count($before) > $limit;
        $later = count($after) > $limit;
        $before = array_reverse(array_slice($before, 0, $limit));
        $after = array_slice($after, 0, $limit);
        $messages = [...$before, ...($direction === null ? [$current] : []), ...$after];

        return [
            'messages' => $messages,
            'earlier' => $earlier,
            'later' => $later,
            'total' => $this->media()->count(),
            // How many files are older than the first one returned.
            'offset' => $messages === [] ? 0 : $this->media()->where(fn (Builder $query) => $this->side($query, $messages[0], '<'))->count(),
        ];
    }

    /**
     * The text typed with a file: the next message of the same sender, sent in the
     * same moment, over the other files of that send. New messages name their files.
     */
    public function caption(Message $message): ?string
    {
        return $this->captions([$message])[$message->getKey()]->body ?? null;
    }

    /**
     * Resolve the next 20 visible messages per file, preserving the historical
     * per-file limit even when many unrelated rows separate two page items.
     * The bounded key ranges can overlap. Hydrate each matching message once.
     *
     * @param  list<Message>  $messages
     * @return array<int, Message> Caption message keyed by media message id.
     */
    public function captions(array $messages): array
    {
        if ($messages === []) {
            return [];
        }

        $keys = array_map(static fn (Message $file): int => $file->getKey(), $messages);
        $following = $this->followingMessages($keys);
        $captions = [];
        foreach ($messages as $file) {
            $caption = $this->findCaption($file, $following);
            if ($caption !== null) {
                $captions[$file->getKey()] = $caption;
            }
        }

        return $captions;
    }

    /**
     * @param  non-empty-list<int>  $keys
     * @return iterable<Message>
     */
    private function followingMessages(array $keys): iterable
    {
        $messages = $this->conversation->messages()->getQuery()->orderBy('id');
        $first = min($keys);
        $span = max($keys) - $first;

        // At most span rows can precede the last key. One contiguous read
        // covers all files when it stays within the per-file row budget.
        if ($span <= (count($keys) - 1) * self::CAPTION_LOOKAHEAD) {
            return $messages->where('id', '>', $first)->limit($span + self::CAPTION_LOOKAHEAD)->get();
        }

        // Sparse galleries must not load the intervening conversation.
        $range = (clone $messages)->select('id')->limit(self::CAPTION_LOOKAHEAD)->toBase();
        $ids = (clone $range)->where('id', '>', array_shift($keys));
        foreach ($keys as $key) {
            $ids->unionAll((clone $range)->where('id', '>', $key));
        }

        return $messages->whereIn('id', $ids)->get();
    }

    /** @param  iterable<Message>  $following */
    private function findCaption(Message $message, iterable $following): ?Message
    {
        $remaining = self::CAPTION_LOOKAHEAD;
        foreach ($following as $next) {
            if ($next->getKey() <= $message->getKey()) {
                continue;
            }

            if ($remaining-- === 0) {
                return null;
            }

            // "X pinned a message" and its like are nobody's caption.
            if ($next->participant_id !== $message->participant_id || isset($next->meta['service'])) {
                return null;
            }

            $named = data_get($next->meta, 'caption_of');
            $together = is_array($named)
                ? in_array($message->getKey(), $named, false)
                : abs($next->created_at->getTimestamp() - $message->created_at->getTimestamp()) <= self::SENT_TOGETHER_SECONDS;

            if (! $together) {
                return null;
            }

            if ($next->type !== MessageType::ATTACHMENT) {
                return $next;
            }
        }

        return null;
    }

    /** @return Builder<Message> */
    private function media(): Builder
    {
        return $this->conversation->messages()->getQuery()
            ->where('type', MessageType::ATTACHMENT)
            ->whereHas('attachment', fn (Builder $query) => $query
                ->where(fn (Builder $kind) => $kind->where('mime_type', 'like', 'image/%')->orWhere('mime_type', 'like', 'video/%'))
                ->where('mime_type', 'not like', '%svg%')
                ->whereNull('meta->recording'));
    }

    /** @return list<Message> nearest first */
    private function beside(Message $current, string $operator, int $limit): array
    {
        $order = $operator === '<' ? 'desc' : 'asc';

        return $this->media()
            ->where(fn (Builder $query) => $this->side($query, $current, $operator))
            ->with(['attachment', 'participant.participantable'])
            ->orderBy('created_at', $order)
            ->orderBy('id', $order)
            ->limit($limit)
            ->get()
            ->all();
    }

    /** @param  Builder<Message>  $query */
    private function side(Builder $query, Message $message, string $operator): void
    {
        $at = $message->getRawOriginal('created_at');

        $query->where('created_at', $operator, $at)
            ->orWhere(fn (Builder $tie) => $tie->where('created_at', $at)->where('id', $operator, $message->getKey()));
    }
}
