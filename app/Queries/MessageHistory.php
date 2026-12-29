<?php

namespace Wirechat\Wirechat\Queries;

use DateTimeInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Wirechat\Wirechat\Facades\Wirechat;
use Wirechat\Wirechat\Models\Action;
use Wirechat\Wirechat\Models\Conversation;
use Wirechat\Wirechat\Models\Message;
use Wirechat\Wirechat\Models\MessageRequest;
use Wirechat\Wirechat\Models\Participant;
use Wirechat\Wirechat\Models\Scopes\WithoutRemovedMessages;

/** Each boundary starts with a fresh, scoped conversation relation. */
final readonly class MessageHistory
{
    /** Messages that one step through the history adds. */
    public const int CHUNK = 10;

    /** Messages that an open chat holds at most; never less than a jump reads around its target. */
    public const int WINDOW = 50;

    private const array RELATIONS = ['participant.participantable', 'parent.participant.participantable', 'parent.attachment', 'attachment'];

    public function __construct(private Conversation $conversation, private bool $splitTies = false) {}

    /**
     * Where a message stands in the history.
     *
     * @return array{?string, int}
     */
    public static function cursor(Message $message): array
    {
        // SQLite compares the stored timestamp, including trailing zeros.
        // A Carbon binding would truncate imported fractions to seconds.
        $at = $message->getRawOriginal('created_at');

        return [is_string($at) ? $at : $message->created_at?->toDateTimeString(), (int) $message->id];
    }

    /**
     * The cursor of a message of this chat by its id, for one that a page holds. A
     * message that was deleted since still marks its place; nothing else of it is read.
     *
     * @return array{?string, int}|null
     */
    public function position(int|string $id): ?array
    {
        $message = $this->conversation->messages()->withoutGlobalScopes()->whereKey($id)->first(['id', 'created_at']);

        return $message instanceof Message ? self::cursor($message) : null;
    }

    /** A host can constrain its relation, replace a scope or add a new one. */
    public function usesDefaultVisibility(): bool
    {
        return $this->conversation::class === Conversation::class
            && Wirechat::conversationModelClass() === Conversation::class
            && Wirechat::messageModelClass() === Message::class
            && Wirechat::participantModelClass() === Participant::class
            && Wirechat::messageRequestModelClass() === MessageRequest::class
            && Wirechat::actionModelClass() === Action::class
            && $this->conversation->getGlobalScopes() === []
            && (new Participant)->usesStandardMembershipScopes()
            && (new MessageRequest)->getGlobalScopes() === []
            && (new Action)->getGlobalScopes() === []
            && array_map(get_class(...), (new Message)->getGlobalScopes()) === [
                SoftDeletingScope::class => SoftDeletingScope::class,
                WithoutRemovedMessages::class => WithoutRemovedMessages::class,
            ];
    }

    /** Count the complete history. Recent participant IDs only guide the query plan. */
    public function visibleCount(array $recentAuthors = []): int
    {
        return $this->counted($recentAuthors)->count();
    }

    /**
     * The count, and when one of the counted messages was last changed, so
     * that an edit anywhere in the history shows. One read for both.
     *
     * @return array{total: int, changed: ?string}
     */
    public function visibleState(): array
    {
        $row = $this->counted()->reorder()->toBase()
            ->selectRaw('count(*) as total, max(updated_at) as changed')->first();

        return ['total' => (int) ($row->total ?? 0), 'changed' => $row->changed ?? null];
    }

    /**
     * The complete visible history, scoped for counting.
     *
     * @param  array<array-key, mixed>  $recentAuthors
     * @return HasMany<Message, Conversation>
     */
    private function counted(array $recentAuthors = []): HasMany
    {
        $messages = $this->conversation->messages();
        if ($this->usesDefaultVisibility()) {
            $scope = WithoutRemovedMessages::forCountWithAuthors($this->conversation, $recentAuthors);
            $messages->getQuery()->withGlobalScope(WithoutRemovedMessages::class, $scope);
        }

        return $messages;
    }

    /**
     * Restore only the authorized window through the writer. On fresh SQLite
     * ordering by date can scan an entire conversation despite the small IN
     * list. Seek the keys in ID order, then stably sort the bounded result by
     * its original timestamp so ties retain the same order as both cursors.
     *
     * @param  list<int>  $ids
     * @return Collection<int, Message>
     */
    public function restoreWindow(array $ids): Collection
    {
        if ($ids === []) {
            return new Collection;
        }

        $messages = $this->conversation->messages();
        $messages->useWritePdo()->whereKey($ids);

        if ($this->usesDefaultVisibility()) {
            return $messages->orderBy('id')->get()
                ->sortBy(static fn (Message $row) => $row->getRawOriginal('created_at'), SORT_STRING)->values();
        }

        return $messages->orderBy('created_at')->orderBy('id')->get();
    }

    /**
     * The newest messages, newest first.
     *
     * @return Collection<int, Message>
     */
    public function latestPage(int $limit): Collection
    {
        return $this->conversation->messages()
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->take($limit)
            ->get();
    }

    /**
     * A message with a page on each side of it, oldest first, and whether the
     * history goes on beyond them.
     *
     * @return array{messages: \Illuminate\Support\Collection<int, Message>, older: bool, newer: bool}
     */
    public function around(Message $anchor, int $size): array
    {
        [$at, $id] = self::cursor($anchor);
        $before = $this->olderPage($at, $id, $size + 1);
        $after = $this->newerPage($at, $id, $size + 1);

        return [
            'messages' => $before->take($size)->reverse()->concat([$anchor])->concat($after->take($size))->toBase(),
            'older' => $before->count() > $size,
            'newer' => $after->count() > $size,
        ];
    }

    /**
     * The first message from somebody else written in the given span, with its id only.
     *
     * @param  string  $since  empty for a span without a start
     */
    public function firstUnread(int|string|null $participantId, string $since, string $until): ?Message
    {
        $unread = $this->conversation->messages()
            ->fromOthers($participantId)
            ->notMembership()
            ->where('created_at', '<=', $until);

        if ($since !== '') {
            $unread->where('created_at', '>', $since);
        }

        /** @var Message|null $first */
        $first = $unread->orderBy('created_at')->orderBy('id')->first(['id']);

        return $first;
    }

    /** @return Builder<Message> */
    public function before(DateTimeInterface|string|null $at, int $id): Builder
    {
        return $this->boundary($at, $id, '<');
    }

    /** @return Builder<Message> */
    public function after(DateTimeInterface|string|null $at, int $id, bool $inclusive = false): Builder
    {
        return $this->boundary($at, $id, '>', $inclusive);
    }

    public function hasOlder(DateTimeInterface|string|null $at, int $id): bool
    {
        return $this->before($at, $id)->exists()
            || ($at !== null && $this->conversation->messages()->whereNull('created_at')->exists());
    }

    /** @return Collection<int, Message> */
    public function olderPage(DateTimeInterface|string|null $at, int $id, int $limit): Collection
    {
        $rows = $this->before($at, $id)->orderByDesc('created_at')->orderByDesc('id')->limit($limit)->get();
        // SQLite places nulls before all dates. Seek that last segment only
        // when the dated range runs out, keeping normal pages on the index.
        if ($at !== null && $rows->count() < $limit) {
            $undated = $this->conversation->messages()->whereNull('created_at')
                ->orderByDesc('id')->limit($limit - $rows->count())->get();
            $rows = $rows->merge($undated);
        }

        return $rows;
    }

    /** @return Collection<int, Message> */
    public function newerPage(DateTimeInterface|string|null $at, int $id, int $limit, bool $inclusive = false): Collection
    {
        return $this->after($at, $id, $inclusive)->orderBy('created_at')->orderBy('id')->limit($limit)->get();
    }

    /** @return Builder<Message> */
    private function boundary(DateTimeInterface|string|null $at, int $id, string $direction, bool $inclusive = false): Builder
    {
        $messages = $this->conversation->messages()->getQuery();
        $byId = $inclusive ? $direction.'=' : $direction;
        if ($at === null && $direction === '<') {
            return $messages->whereNull('created_at')->where('id', $byId, $id);
        }
        if (($this->splitTies || $at === null) && $this->usesDefaultVisibility()) {
            // SQLite can seek inside a large timestamp group by ID when
            // given two disjoint ranges. Keep the conversation, visibility
            // scopes and subsequent exclusions on the outer query for both.
            $table = $messages->getModel()->getTable();
            $range = $messages->getQuery()->newQuery()->from($table);
            $same = (clone $range)->where('created_at', $at)->where('id', $byId, $id);
            $beyond = $at === null ? $range->whereNotNull('created_at') : $range->where('created_at', $direction, $at);

            return $messages->fromSub($same->unionAll($beyond), $table);
        }
        if ($at === null) {
            return $messages->where(fn ($q) => $q->whereNotNull('created_at')->orWhere('id', $byId, $id));
        }

        // The outer range gives the planner a starting point on ordinary pages.
        return $messages->where('created_at', $direction.'=', $at)
            ->where(function (Builder $query) use ($at, $id, $direction, $byId) {
                $query->where('created_at', $direction, $at)
                    ->orWhere('id', $byId, $id);
            });
    }

    /** @return list<string> */
    public static function relations(bool $reactions): array
    {
        return $reactions ? [...self::RELATIONS, 'reactions.participant.participantable'] : self::RELATIONS;
    }

    /**
     * @param  Collection<int, Message>  $messages
     * @param  array<int, string>  $relations
     * @param  Collection<array-key, Participant>|null  $directParticipants
     */
    public static function loadMissing(Collection $messages, array $relations, ?Collection $directParticipants = null): void
    {
        if ($messages->isEmpty()) {
            return;
        }

        $reactions = $relations === self::relations(true);
        if (! $reactions && $relations !== self::RELATIONS) {
            // A host component can supply its own constrained relation graph.
            $messages->loadMissing($relations);

            return;
        }

        // Load parent via its own relation (including trashed parents). Keep both
        // instances when a parent is also visible in the window. merge() would
        // discard one of them by key, leaving it to lazy-load in the view.
        $messages->loadMissing('parent');
        $all = $messages->concat($messages->pluck('parent')->filter());
        if ($directParticipants !== null) {
            Message::matchParticipants($all, $directParticipants);
        }
        if (! $reactions) {
            $all->loadMissing(['attachment', 'participant.participantable']);

            return;
        }

        $all->loadMissing(['attachment', 'participant']);
        $messages->loadMissing('reactions.participant');
        $reactors = $messages->pluck('reactions')->collapse()->pluck('participant');
        $participants = $all->pluck('participant')->concat($reactors)->filter();
        // A custom reaction may use a different participant class.
        foreach ($participants->groupBy(fn ($participant) => $participant::class) as $ofType) {
            (new Collection($ofType->all()))->loadMissing('participantable');
        }
    }
}
