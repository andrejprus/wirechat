<?php

namespace Wirechat\Wirechat\Services;

use Carbon\CarbonInterface;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Wirechat\Wirechat\Enums\LastSeenVisibility;
use Wirechat\Wirechat\Events\PresenceChanged;
use Wirechat\Wirechat\Facades\Wirechat;
use Wirechat\Wirechat\Models\Presence as PresenceRow;
use Wirechat\Wirechat\Models\PresenceException;
use Wirechat\Wirechat\Panel;
use Wirechat\Wirechat\PanelRegistry;
use Wirechat\Wirechat\Queries\PresenceAudience;
use Wirechat\Wirechat\Support\Access;
use Wirechat\Wirechat\Support\MorphPairs;
use Wirechat\Wirechat\Support\ParticipantChannel;
use Wirechat\Wirechat\Support\WriteTransaction;

/**
 * Who is online, when somebody was last seen and who may know it. Every answer
 * about another person leaves through the same reciprocal privacy checks.
 *
 * Nothing here is logged.
 */
class Presence
{
    /** A tab that stops reporting counts as gone after this many seconds. */
    public const LEASE_SECONDS = 90;

    /** A lease with more than this left is not written again: a tab reports far more often. */
    private const RENEW_SECONDS = 45;

    /** Enough for every tab and device of one person. */
    private const MAX_TABS = 20;

    private const CHANNELS_PER_EVENT = 100;

    /** Session key of the browser's zone, for lists that are rendered on the server. */
    public const TIMEZONE_KEY = 'wirechat.timezone';

    /**
     * A visible tab says it is still there, or that it is going away.
     */
    public function beat(Model|Authenticatable $user, string $tab, bool $active = true): ?CarbonInterface
    {
        // SQLite has one writer at a time, and most beats have nothing new to say: they only read.
        $row = $this->rowFor($user);
        if ($this->saysNothingNew($user, $row, $tab, $active)) {
            return $row->delivered_at ?? $row->last_seen_at ?? null;
        }

        $before = null;
        $changed = WriteTransaction::run(new PresenceRow, function () use ($user, $tab, $active, &$before): bool {
            $row = $this->rowFor($user) ?? $this->newRowFor($user);
            $before = $row->delivered_at ?? $row->last_seen_at;
            $now = now();
            $wasOnline = $row->isOnline();
            $leases = array_filter($row->leases ?? [], fn (int $until): bool => $until > $now->getTimestamp());

            // A tab this server never heard of leaving has nothing to report.
            if (! $active && ! isset($leases[$tab])) {
                return false;
            }

            if ($active) {
                unset($leases[$tab]);
                $leases[$tab] = $now->getTimestamp() + self::LEASE_SECONDS;
                $leases = array_slice($leases, -self::MAX_TABS, preserve_keys: true);
            } else {
                unset($leases[$tab]);
            }

            $row->forceFill([
                'last_seen_at' => $now,
                'delivered_at' => $now,
                'leases' => $leases,
                'online_until' => $leases === [] ? null : $now->copy()->setTimestamp(max($leases)),
            ])->save();

            return $wasOnline !== $row->isOnline();
        });

        if ($changed) {
            $this->announce($user);
        }

        // When a client of this person last confirmed receiving, before now.
        return $before;
    }

    /**
     * A tab that leaves without having been here, or one whose lease still holds while nothing has
     * arrived that it has yet to confirm.
     */
    private function saysNothingNew(Model|Authenticatable $user, ?PresenceRow $row, string $tab, bool $active): bool
    {
        $left = ($row->leases[$tab] ?? 0) - now()->getTimestamp();

        if (! $active) {
            return $left <= 0;
        }

        return $left > self::RENEW_SECONDS && $row?->delivered_at !== null && ! $this->hasArrivals($user, $row->delivered_at);
    }

    /** Whether somebody else wrote to a chat of this person since their client last confirmed receiving. */
    private function hasArrivals(Model|Authenticatable $user, CarbonInterface $since): bool
    {
        $mine = Wirechat::participantModelClass()::query()->whereParticipantable($user);

        return Wirechat::messageModelClass()::withoutGlobalScopes()
            ->whereIn('conversation_id', (clone $mine)->select('conversation_id'))
            ->whereNotIn('participant_id', $mine->select('id'))
            ->where('created_at', '>=', $since)
            ->exists();
    }

    /**
     * A tab in the background got a message: it is delivered, the person is not
     * here because of it.
     */
    public function received(Model|Authenticatable $user): ?CarbonInterface
    {
        $before = null;
        WriteTransaction::run(new PresenceRow, function () use ($user, &$before): void {
            $row = $this->rowFor($user) ?? $this->newRowFor($user);
            $before = $row->delivered_at;
            $row->forceFill(['delivered_at' => now()])->save();
        });

        return $before;
    }

    public function visibility(Model|Authenticatable $owner): LastSeenVisibility
    {
        return $this->rowFor($owner)->visibility ?? LastSeenVisibility::EVERYBODY;
    }

    public function setVisibility(Model|Authenticatable $owner, LastSeenVisibility $visibility): void
    {
        WriteTransaction::run(new PresenceRow, function () use ($owner, $visibility): void {
            ($this->rowFor($owner) ?? $this->newRowFor($owner))->forceFill(['visibility' => $visibility])->save();
        });

        $this->announce($owner, everyone: true);
    }

    /** @return EloquentCollection<int, PresenceException> */
    public function exceptions(Model|Authenticatable $owner): EloquentCollection
    {
        return PresenceException::query()
            ->ownedBy($owner)
            ->orderBy('id')
            ->get();
    }

    /** "Always share with" and "Never share with" replace each other for one peer. */
    public function setException(Model|Authenticatable $owner, Model $peer, bool $allowed): void
    {
        if ($this->isSame($owner, $peer)) {
            return;
        }

        PresenceException::query()->updateOrCreate([
            'owner_type' => $owner->getMorphClass(),
            'owner_id' => $owner->getKey(),
            'peer_type' => $peer->getMorphClass(),
            'peer_id' => $peer->getKey(),
        ], ['allowed' => $allowed]);

        $this->announce($owner, everyone: true);
    }

    public function removeException(Model|Authenticatable $owner, int $id): void
    {
        PresenceException::query()
            ->ownedBy($owner)
            ->whereKey($id)
            ->delete();

        $this->announce($owner, everyone: true);
    }

    /**
     * Whether the subject's own privacy lets the viewer see them. Never, then
     * always, then the general rule.
     */
    public function allows(Model $subject, Model|Authenticatable $viewer): bool
    {
        return (new PresenceAudience($viewer, collect([$subject]), collect()))->allows(
            $subject, $viewer,
            visibility: fn () => $this->visibility($subject),
            contact: fn () => $this->hasContact($subject, $viewer),
        );
    }

    /**
     * Exact times need both sides: who hides their own from somebody sees only
     * the approximate status of that person, as in Telegram.
     */
    public function seesExactly(Model|Authenticatable $viewer, Model $subject): bool
    {
        return ! $this->blocks($subject, $viewer)
            && $this->allows($subject, $viewer)
            && ($viewer instanceof Model && $this->allows($viewer, $subject));
    }

    /** A host may impose additional restrictions in seesExactly() or allows(). */
    private function visibleInAudience(Model|Authenticatable $viewer, Model $subject, PresenceAudience $audience, Model $peer): bool
    {
        if (static::class !== self::class) {
            return $this->seesExactly($viewer, $subject);
        }

        return ! $this->blocks($subject, $viewer) && $audience->reciprocal($peer);
    }

    /** The application blocks people through canSendMessageTo(). */
    public function blocks(Model $subject, Model|Authenticatable $viewer): bool
    {
        return method_exists($subject, 'canSendMessageTo') && ! $subject->canSendMessageTo($viewer);
    }

    /**
     * A private chat that the owner took part in: they wrote there or accepted the request.
     */
    public function hasContact(Model $owner, Model|Authenticatable $peer): bool
    {
        return (new PresenceAudience($peer, collect([$owner]), collect()))->hasContact($owner, $peer);
    }

    /**
     * What the viewer may know about one person.
     *
     * @return array{online: bool, text: string}
     */
    public function status(Model|Authenticatable $viewer, Model $subject, ?PresenceRow $row, string $timezone): array
    {
        return $this->describe($viewer, $subject, $row, $timezone);
    }

    /** @return array{online: bool, text: string} */
    private function describe(Model|Authenticatable $viewer, Model $subject, ?PresenceRow $row, string $timezone, ?PresenceAudience $audience = null): array
    {
        $seen = $row?->last_seen_at;

        if ($this->blocks($subject, $viewer)) {
            return ['online' => false, 'text' => __('wirechat::presence.status.long_ago')];
        }

        if (! ($audience?->reciprocal($subject) ?? $this->seesExactly($viewer, $subject))) {
            return ['online' => false, 'text' => __('wirechat::presence.status.'.$this->approximately($seen))];
        }

        if ($row?->isOnline()) {
            return ['online' => true, 'text' => __('wirechat::presence.status.online')];
        }

        return ['online' => false, 'text' => $seen === null ? __('wirechat::presence.status.long_ago') : $this->lastSeen($viewer, $seen, $timezone)];
    }

    /**
     * The statuses of the chats a page shows: only the viewer's own.
     *
     * @param  list<string>  $conversationIds
     * @return array<string, array{online: bool, text: string}>
     */
    public function forConversations(Model|Authenticatable $viewer, array $conversationIds, string $timezone): array
    {
        if ($conversationIds === []) {
            return [];
        }

        $participants = Wirechat::participantModelClass();
        $mine = $participants::query()
            ->whereIn('conversation_id', $conversationIds)
            ->whereParticipantable($viewer)
            ->select('conversation_id');

        // A host can deny a current member access while the chat is open.
        // Load scoped memberships once for the policy and the group counts.
        $model = Wirechat::conversationModel();
        $conversations = $model->newQuery()
            ->whereIn($model->getQualifiedKeyName(), $mine)
            ->with('participants')
            ->get()
            ->filter(fn ($chat) => Access::viewChat($viewer, $chat))
            ->keyBy->getKey();
        $private = $conversations->filter->isPrivate();
        $groups = $conversations->filter->isGroup();

        // A peer who deleted the chat is still its peer; group counts are of current members.
        $members = new EloquentCollection;
        if ($private->isNotEmpty()) {
            $members = $participants::withoutGlobalScopes()
                ->whereIn('conversation_id', $private->keys()->all())
                ->withoutParticipantable($viewer)
                ->get();
        }
        if ($groups->isNotEmpty()) {
            $members = $members->concat($groups->flatMap->participants);
        }
        $this->loadPeople($members);

        $peers = $members->pluck('participantable')->filter()
            ->reject(fn (Model $person) => $this->isSame($person, $viewer))
            ->unique(PresenceAudience::key(...))->values();
        $rows = $peers->isEmpty() ? collect() : $this->rowsFor($peers->concat([$viewer]));
        $audience = new PresenceAudience($viewer, $peers, $rows);
        $statuses = [];

        foreach ($members->groupBy('conversation_id') as $conversationId => $ofConversation) {
            $others = $ofConversation->pluck('participantable')->filter()
                ->reject(fn (Model $model): bool => $this->isSame($model, $viewer));

            if ($conversations[$conversationId]->isGroup()) {
                $online = $others->filter(fn (Model $model): bool => (bool) $rows->get(PresenceAudience::key($model))?->isOnline()
                    && $this->visibleInAudience($viewer, $model, $audience, $model))->count();
                // The header renders the member count itself; this continues its line.
                $text = $online > 0
                    // The viewer is online too.
                    ? ', '.trans_choice('wirechat::presence.group.online', $online + 1, ['count' => $online + 1])
                    : '';
                $statuses[(string) $conversationId] = ['online' => false, 'text' => $text];
            } elseif ($peer = $others->first()) {
                $row = $rows->get(PresenceAudience::key($peer));
                $statuses[(string) $conversationId] = static::class === self::class
                    ? $this->describe($viewer, $peer, $row, $timezone, $audience)
                    : $this->status($viewer, $peer, $row, $timezone);
            }
        }

        return $statuses;
    }

    /**
     * The statuses of the people a list shows, read together and keyed by
     * PresenceAudience::key(). Empty where the panel shows no presence.
     *
     * @param  iterable<mixed>  $people
     * @return array<string, array{online: bool, text: string}>
     */
    public function forPeople(Model|Authenticatable $viewer, iterable $people, string $timezone): array
    {
        $people = collect($people)
            ->filter(fn (mixed $person): bool => $person instanceof Model)
            ->unique(PresenceAudience::key(...))->values();

        if ($people->isEmpty()) {
            return [];
        }

        $rows = $this->rowsFor($viewer instanceof Model ? $people->concat([$viewer]) : $people);
        $audience = new PresenceAudience($viewer, $people->reject(fn (Model $person): bool => $this->isSame($person, $viewer))->values(), $rows);
        $statuses = [];

        foreach ($people as $person) {
            $key = PresenceAudience::key($person);
            $statuses[$key] = static::class === self::class
                ? $this->describe($viewer, $person, $rows->get($key), $timezone, $audience)
                : $this->status($viewer, $person, $rows->get($key), $timezone);
        }

        return $statuses;
    }

    public function rowFor(Model|Authenticatable $owner): ?PresenceRow
    {
        return PresenceRow::query()
            ->ownedBy($owner)
            ->first();
    }

    /**
     * The private channels of one person in every panel that shows presence.
     *
     * @param  iterable<Model>  $people
     * @return list<string>
     */
    public function channels(iterable $people): array
    {
        $panels = array_filter(
            app(PanelRegistry::class)->all(),
            fn (Panel $panel): bool => $panel->hasPresence() && $panel->hasBroadcasting(),
        );
        $channels = [];

        foreach ($people as $person) {
            foreach ($panels as $panel) {
                $channels[] = $this->channel($panel, $person);
            }
        }

        return $channels;
    }

    public function channel(Panel $panel, Model|Authenticatable $person): string
    {
        return ParticipantChannel::for($panel->getId(), $person);
    }

    private function newRowFor(Model|Authenticatable $owner): PresenceRow
    {
        return new PresenceRow(['owner_type' => $owner->getMorphClass(), 'owner_id' => $owner->getKey()]);
    }

    /** Large groups and announcements can include more people than the watch list. */
    private function loadPeople(EloquentCollection $members): void
    {
        foreach ($members->chunk(PresenceAudience::BATCH_SIZE) as $batch) {
            $batch->loadMissing('participantable');
        }
    }

    /**
     * @param  Collection<int, Model>  $owners
     * @return Collection<string, PresenceRow>
     */
    private function rowsFor(Collection $owners): Collection
    {
        $rows = collect();
        foreach ($owners->chunk(PresenceAudience::BATCH_SIZE) as $batch) {
            $query = PresenceRow::query();
            MorphPairs::constrain($query, $batch, 'owner');
            foreach ($query->get() as $row) {
                $rows->put($row->owner_type.'|'.$row->owner_id, $row);
            }
        }

        return $rows;
    }

    /**
     * Nudges the private chat peers who are looking now. Who may not see the
     * person gets nothing, not even the moment of the change.
     *
     * @param  bool  $everyone  the privacy changed, so also those who may no longer see
     */
    private function announce(Model|Authenticatable $user, bool $everyone = false): void
    {
        if (! $user instanceof Model) {
            return;
        }

        $participants = Wirechat::participantModelClass();
        $conversations = $participants::withoutGlobalScopes()
            ->whereParticipantable($user)
            ->whereHas('conversation', fn ($query) => $query->withoutGlobalScopes()->privateChats())
            ->select('conversation_id');

        $members = $participants::withoutGlobalScopes()
            ->whereIn('conversation_id', $conversations)
            ->withoutParticipantable($user)
            ->get();
        $this->loadPeople($members);
        $peers = $members->pluck('participantable')
            ->filter()
            ->unique(PresenceAudience::key(...))
            ->reject(fn (Model $model): bool => $this->isSame($model, $user));
        unset($members);

        if ($peers->isEmpty()) {
            return;
        }
        $rows = $this->rowsFor($peers->values()->push($user));
        $watching = $peers->filter(fn (Model $peer): bool => (bool) $rows->get(PresenceAudience::key($peer))?->isOnline());
        $audience = new PresenceAudience($user, $watching, $rows);
        $recipients = $watching->filter(fn (Model $peer): bool => $everyone
            || $this->visibleInAudience($peer, $user, $audience, $peer));

        foreach (array_chunk($this->channels($recipients), self::CHANNELS_PER_EVENT) as $channels) {
            broadcast(new PresenceChanged($channels));
        }
    }

    private function approximately(?CarbonInterface $seen): string
    {
        $days = $seen === null ? INF : $seen->diffInDays(now(), true);

        return match (true) {
            $days <= 3 => 'recently',
            $days <= 7 => 'within_week',
            $days <= 30 => 'within_month',
            default => 'long_ago',
        };
    }

    private function lastSeen(Model|Authenticatable $viewer, CarbonInterface $seen, string $timezone): string
    {
        $minutes = (int) $seen->diffInMinutes(now(), true);

        if ($minutes < 1) {
            return __('wirechat::presence.status.just_now');
        }

        if ($minutes < 60) {
            return trans_choice('wirechat::presence.status.minutes_ago', $minutes, ['count' => $minutes]);
        }

        // Telegram counts hours up to half a day, also across midnight.
        $hours = intdiv($minutes, 60);

        if ($hours < 12) {
            return trans_choice('wirechat::presence.status.hours_ago', $hours, ['count' => $hours]);
        }

        $local = $seen->toImmutable()->setTimezone($timezone)->locale(app()->getLocale());
        $today = now($timezone)->startOfDay();
        $formats = app(DateFormats::class)->for($viewer);

        if ($local >= $today) {
            return __('wirechat::presence.status.today_at', ['time' => $formats->time($local)]);
        }

        if ($local >= $today->copy()->subDay()) {
            return __('wirechat::presence.status.yesterday_at', ['time' => $formats->time($local)]);
        }

        return __('wirechat::presence.status.on_date', ['date' => $local->year === $today->year ? $formats->day($local) : $formats->date($local)]);
    }

    private function isSame(Model|Authenticatable $first, Model|Authenticatable $second): bool
    {
        return $first->getMorphClass() === $second->getMorphClass() && (string) $first->getKey() === (string) $second->getKey();
    }
}
