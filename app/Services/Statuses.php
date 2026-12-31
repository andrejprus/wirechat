<?php

namespace Wirechat\Wirechat\Services;

use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Wirechat\Wirechat\Enums\PrivacySetting;
use Wirechat\Wirechat\Enums\StatusDuration;
use Wirechat\Wirechat\Models\Status;
use Wirechat\Wirechat\Queries\PresenceAudience;
use Wirechat\Wirechat\Support\LiveUpdates;
use Wirechat\Wirechat\Support\MorphPairs;

/**
 * Text statuses. A status past its time counts as none wherever it is read, and
 * whoever may not see the owner's profile, or is blocked, is shown none.
 *
 * @phpstan-type ShownStatus array{text: string, emoji: ?string, ends: ?int}
 */
class Statuses
{
    public const int TEXT_LENGTH = 80;

    /** Expiry choices; "custom" takes a time of its own. */
    public const array DURATIONS = [StatusDuration::HALF_HOUR->value, StatusDuration::HOUR->value, StatusDuration::FOUR_HOURS->value, StatusDuration::TODAY->value, StatusDuration::WEEK->value, StatusDuration::CUSTOM->value, StatusDuration::NEVER->value];

    /** The end of a chosen duration, in the application's zone; null for "never". */
    public function endOf(string $duration, string $timezone, ?CarbonImmutable $custom = null): ?CarbonImmutable
    {
        $end = StatusDuration::tryFrom($duration)?->end(CarbonImmutable::now($timezone), $custom);

        return $end?->setTimezone((string) config('app.timezone', 'UTC'));
    }

    /** How long a shown status still has, in milliseconds; null for one without an end. */
    public static function millisecondsLeft(?int $ends): ?int
    {
        return $ends === null ? null : max(0, $ends - now()->getTimestamp()) * 1000;
    }

    /** The owner's status, while it lasts. */
    public function of(Model $owner): ?Status
    {
        return $this->current(collect([$owner]))->first();
    }

    public function set(Model $owner, string $text, ?string $emoji, ?CarbonInterface $expiresAt): void
    {
        $status = Status::query()->updateOrCreate(
            ['owner_type' => $owner->getMorphClass(), 'owner_id' => $owner->getKey()],
            ['text' => $text, 'emoji' => $emoji, 'expires_at' => $expiresAt],
        );

        app(LiveUpdates::class)->status($status, $owner);
    }

    public function clear(Model $owner): void
    {
        $status = Status::query()->where('owner_type', $owner->getMorphClass())->where('owner_id', $owner->getKey())->first();

        if ($status?->delete()) {
            app(LiveUpdates::class)->status($status, $owner);
        }
    }

    /**
     * What the viewer sees beside each of these people, in a fixed number of queries.
     *
     * @param  iterable<mixed>  $people
     * @return array<string, ShownStatus> keyed by PresenceAudience::key(); people without one are left out
     */
    public function forPeople(Model $viewer, iterable $people): array
    {
        $people = collect($people)->filter(fn (mixed $person): bool => $person instanceof Model)
            ->keyBy(fn (Model $person): string => PresenceAudience::key($person));
        $statuses = $this->current($people->values());

        if ($statuses->isEmpty()) {
            return [];
        }

        $keys = $statuses->map(fn (Status $status): string => $status->owner_type.'|'.$status->owner_id);
        $allowed = app(Privacy::class)->allowedAmong($people->only($keys->all())->values(), $viewer, PrivacySetting::PROFILE);
        $shown = [];

        foreach ($statuses as $status) {
            $key = $status->owner_type.'|'.$status->owner_id;

            if ($allowed[$key] ?? false) {
                $shown[$key] = ['text' => $status->text, 'emoji' => $status->emoji, 'ends' => $status->expires_at?->getTimestamp()];
            }
        }

        return $shown;
    }

    /**
     * What the viewer sees beside one person.
     *
     * @return ShownStatus|null
     */
    public function shownTo(Model $viewer, Model $person): ?array
    {
        return $this->forPeople($viewer, [$person])[PresenceAudience::key($person)] ?? null;
    }

    /**
     * @param  Collection<int, Model>  $owners
     * @return Collection<int, Status>
     */
    private function current(Collection $owners): Collection
    {
        if ($owners->isEmpty()) {
            return collect();
        }

        $query = Status::query()->where(fn ($query) => $query->whereNull('expires_at')->orWhere('expires_at', '>', now()));
        MorphPairs::constrain($query, $owners, 'owner');

        return $query->get()->toBase();
    }
}
