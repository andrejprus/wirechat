<?php

namespace Wirechat\Wirechat\Queries;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Wirechat\Wirechat\Enums\MessageType;
use Wirechat\Wirechat\Models\Message;
use Wirechat\Wirechat\Support\Like;

/**
 * Finds messages. The builder it starts from is what the signed-in user can see,
 * so deletions, cleared history and removals hold without being repeated here.
 */
final class MessageSearch
{
    public const TYPES = ['media', 'gif', 'files', 'links', 'music', 'voice'];

    /** @param  Builder<Message>  $messages */
    public function __construct(private readonly Builder $messages)
    {
        // "X pinned a message" and its like are not messages of anybody.
        $this->messages->where(fn (Builder $query) => $query->whereNull('meta')->orWhereNull('meta->service'));
    }

    public function withoutAttachments(): self
    {
        $this->messages->where('type', '!=', MessageType::ATTACHMENT);

        return $this;
    }

    /** Text of a message or the name of its file, whatever the case of either. */
    public function containing(?string $term): self
    {
        if ($term !== null && $term !== '') {
            $this->messages->where(function (Builder $query) use ($term): void {
                Like::orWhereContains($query, 'body', $term);
                $query->orWhereHas('attachment', fn (Builder $file) => $file->where(
                    fn (Builder $name) => Like::orWhereContains($name, 'original_name', $term)
                ));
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

        match ($type) {
            'links' => $query->where('type', MessageType::LINK),
            'media' => $this->files(fn (Builder $file) => $file->whereNull('meta->recording')
                ->where(fn (Builder $kind) => $kind->where('mime_type', 'like', 'image/%')->orWhere('mime_type', 'like', 'video/%'))
                ->whereNotIn('mime_type', ['image/gif', 'image/svg+xml'])),
            'gif' => $this->files(fn (Builder $file) => $file->whereNull('meta->recording')->where('mime_type', 'image/gif')),
            'music' => $this->files(fn (Builder $file) => $file->whereNull('meta->recording')->where('mime_type', 'like', 'audio/%')),
            'voice' => $this->files(fn (Builder $file) => $file->whereNotNull('meta->recording')),
            'files' => $this->files(fn (Builder $file) => $file->whereNull('meta->recording')
                ->where(fn (Builder $kind) => $kind->where('mime_type', 'image/svg+xml')->orWhere(fn (Builder $other) => $other
                    ->where('mime_type', 'not like', 'image/%')
                    ->where('mime_type', 'not like', 'video/%')
                    ->where('mime_type', 'not like', 'audio/%')))),
            default => null,
        };

        return $this;
    }

    public function count(): int
    {
        return (clone $this->messages)->count();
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
     * @return array{messages: list<Message>, more: bool}
     */
    public function page(?int $before, int $limit): array
    {
        $query = clone $this->messages;

        if ($before !== null) {
            $at = $query->getModel()->newQueryWithoutScopes()->whereKey($before)->toBase()->value('created_at');
            $query->where(fn (Builder $older) => $older->where('created_at', '<', $at)
                ->orWhere(fn (Builder $tie) => $tie->where('created_at', $at)->where('id', '<', $before)));
        }

        $found = $query->with(['attachment', 'participant.participantable'])
            ->orderByDesc('created_at')->orderByDesc('id')->limit($limit + 1)->get();

        return ['messages' => array_values($found->take($limit)->all()), 'more' => $found->count() > $limit];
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

    private function day(string $date, string $timezone): CarbonImmutable
    {
        return CarbonImmutable::createFromFormat('!Y-m-d', $date, $timezone);
    }

    private function files(callable $where): void
    {
        $this->messages->where('type', MessageType::ATTACHMENT)->whereHas('attachment', $where);
    }

    private function stored(CarbonImmutable $moment): string
    {
        return $moment->setTimezone((string) config('app.timezone', 'UTC'))->format('Y-m-d H:i:s');
    }
}
