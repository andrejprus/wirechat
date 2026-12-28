<?php

namespace Wirechat\Wirechat\Queries;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Wirechat\Wirechat\Enums\SharedMediaKind;
use Wirechat\Wirechat\Models\Message;
use Wirechat\Wirechat\Models\Scopes\WithoutRemovedMessages;
use Wirechat\Wirechat\Services\SecretChats;
use Wirechat\Wirechat\Support\Like;

/**
 * Finds messages. The builder it starts from is what the signed-in user can see,
 * so deletions, cleared history and removals hold without being repeated here.
 */
final class MessageSearch
{
    public const TYPES = [SharedMediaKind::MEDIA->value, SharedMediaKind::FILES->value, SharedMediaKind::LINKS->value, SharedMediaKind::MUSIC->value, SharedMediaKind::VOICE->value];

    /** @var Builder<Message> Where to look, before any filter: the place of a cursor is read here. */
    private readonly Builder $searched;

    /** @param  Builder<Message>  $messages */
    public function __construct(private readonly Builder $messages)
    {
        $this->searched = clone $messages;
        // "X pinned a message" and its like are not messages of anybody.
        $this->messages->notService();
        // The server cannot read them, and ciphertext must not match by chance.
        app(SecretChats::class)->exclude($this->messages, $this->messages->getModel()->qualifyColumn('conversation_id'));
    }

    public function withoutAttachments(): self
    {
        $this->messages->exceptFileMessages();

        return $this;
    }

    /** Text of a message or the name of its file, whatever the case of either. */
    public function containing(?string $term): self
    {
        if ($term !== null && $term !== '') {
            $this->messages->where(function (Builder $query) use ($term): void {
                Like::orWhereContains($query, 'body', $term, 'meta');
                $query->orWhereHas('attachment', fn (Builder $file) => $file->scopes(['nameContains' => [$term]]));
            });
        }

        return $this;
    }

    public function from(?int $participantId): self
    {
        if ($participantId !== null) {
            $this->messages->where('participant_id', $participantId);
        }

        return $this;
    }

    /** One day of the viewer's calendar. */
    public function on(?string $date, string $timezone): self
    {
        if ($date !== null) {
            $this->between($date, $date, $timezone);
        }

        return $this;
    }

    /** From the first to the last day of a period, both included. Either end may be open. */
    public function between(?string $since, ?string $until, string $timezone): self
    {
        if ($since !== null && $until !== null && $since > $until) {
            [$since, $until] = [$until, $since];
        }
        if ($since !== null) {
            $this->messages->where('created_at', '>=', $this->stored($this->day($since, $timezone)));
        }
        if ($until !== null) {
            $this->messages->where('created_at', '<', $this->stored($this->day($until, $timezone)->addDay()));
        }

        return $this;
    }

    public function ofType(?string $type): self
    {
        $query = $this->messages;

        match ($type === null ? null : SharedMediaKind::tryFrom($type)) {
            SharedMediaKind::LINKS => $query->linkMessages(),
            SharedMediaKind::MEDIA => $this->files(fn (Builder $file) => $file->scopes(['notRecorded', 'visual', 'exceptSvg'])),
            SharedMediaKind::MUSIC => $this->files(fn (Builder $file) => $file->scopes(['notRecorded', 'audio'])),
            SharedMediaKind::VOICE => $this->files(fn (Builder $file) => $file->scopes(['recorded'])),
            SharedMediaKind::FILES => $this->files(fn (Builder $file) => $file->scopes(['notRecorded', 'documents'])),
            null => null,
        };

        return $this;
    }

    /**
     * How many messages each type holds, in one statement. Every count uses the
     * condition of its list, and the scopes that hide messages from the viewer.
     *
     * @param  list<string>  $types
     * @return array<string, int>
     */
    public function counts(array $types): array
    {
        $totals = $this->messages->getModel()->getConnection()->query();

        foreach ($types as $type) {
            $search = new self(clone $this->messages);
            $totals->selectSub($search->ofType($type)->messages->toBase()->selectRaw('count(*)'), $type);
        }

        $row = (array) $totals->first();

        return array_map('intval', array_combine($types, array_map(static fn (string $type) => $row[$type] ?? 0, $types)));
    }

    /**
     * Newest first, continuing after the message `$before` of an earlier page.
     *
     * With `$counted` it also tells how many there are from there on, and reads the
     * matches once: a text search decrypts every message it looks at.
     *
     * `$at` is when that message was sent, as stored. It only says where to go on,
     * also after the message is gone; what may be seen is filtered as always.
     *
     * @return array{messages: list<Message>, more: bool, total: ?int}
     */
    public function page(?int $before, int $limit, bool $counted = false, ?string $at = null): array
    {
        $query = clone $this->messages;

        if ($before !== null) {
            $at ??= $this->timeOfCursor($before);
            // The outer range lets the newest-first read start at the cursor and stop at the limit.
            $at === null ? $query->where('id', '<', $before) : $query->where('created_at', '<=', $at)
                ->where(fn (Builder $older) => $older->where('created_at', '<', $at)->orWhere('id', '<', $before));
        }

        $query->orderByDesc('created_at')->orderByDesc('id');
        $total = null;

        if ($counted) {
            $ids = $query->toBase()->pluck($query->getModel()->getQualifiedKeyName());
            $total = $ids->count();
            // The conditions stay: only what matched and may still be seen is loaded.
            $query->whereKey($ids->take($limit + 1)->all());
        }

        $found = $query->with(['attachment', 'participant.participantable'])->limit($limit + 1)->get();

        return ['messages' => array_values($found->take($limit)->all()), 'more' => $found->count() > $limit, 'total' => $total];
    }

    /** The first message of the given day, or of the nearest day after it. */
    public function firstFrom(string $date, string $timezone): ?int
    {
        $id = (clone $this->messages)->where('created_at', '>=', $this->stored($this->day($date, $timezone)))
            ->orderBy('created_at')->orderBy('id')->value('id');

        return $id === null ? null : (int) $id;
    }

    /**
     * The days of a month that hold a message, in the viewer's timezone.
     *
     * @return list<string> Y-m-d
     */
    public function days(string $month, string $timezone): array
    {
        $start = CarbonImmutable::createFromFormat('!Y-m', $month, $timezone);
        $storage = (string) config('app.timezone', 'UTC');

        // Stored times cut to ten minutes: no timezone offset is finer than 15, and
        // a month then never gives more than a few thousand distinct values.
        $slots = (clone $this->messages)->toBase()
            ->where('created_at', '>=', $this->stored($start))
            ->where('created_at', '<', $this->stored($start->addMonth()))
            ->selectRaw('distinct substr(created_at, 1, 15) as slot')
            ->pluck('slot');

        $days = [];
        foreach ($slots as $slot) {
            $days[CarbonImmutable::parse($slot.'0:00', $storage)->setTimezone($timezone)->format('Y-m-d')] = true;
        }
        ksort($days);

        return array_keys($days);
    }

    /** The month of the oldest message, where the years of a calendar begin. */
    public function firstMonth(string $timezone): ?string
    {
        $at = (clone $this->messages)->toBase()->min('created_at');

        return $at === null ? null : CarbonImmutable::parse($at, (string) config('app.timezone', 'UTC'))
            ->setTimezone($timezone)->format('Y-m');
    }

    /**
     * When the message `$before` was sent. It may have been edited or deleted since,
     * so the filters and what hides messages are left out. A message removed for good
     * stands where the one saved before it does. Only the searched chats are read:
     * a foreign id reveals nothing.
     */
    private function timeOfCursor(int $before): mixed
    {
        return (clone $this->searched)
            ->withoutGlobalScope(SoftDeletingScope::class)
            ->withoutGlobalScope(WithoutRemovedMessages::class)
            ->where($this->messages->getModel()->getQualifiedKeyName(), '<=', $before)
            ->reorder($this->messages->getModel()->getQualifiedKeyName(), 'desc')
            ->toBase()
            ->value($this->messages->getModel()->getQualifiedCreatedAtColumn());
    }

    private function day(string $date, string $timezone): CarbonImmutable
    {
        return CarbonImmutable::createFromFormat('!Y-m-d', $date, $timezone);
    }

    private function files(callable $where): void
    {
        $this->messages->fileMessages()->whereHas('attachment', $where);
    }

    private function stored(CarbonImmutable $moment): string
    {
        return $moment->setTimezone((string) config('app.timezone', 'UTC'))->format('Y-m-d H:i:s');
    }
}
