<?php

namespace Wirechat\Wirechat\Panel\Concerns;

use Closure;
use DateTimeZone;
use Illuminate\Database\Eloquent\Model;
use Wirechat\Wirechat\Services\Presence;

/**
 * A text status with an optional expiry, shown beside a person's name to those
 * who may see their profile. Off by default.
 *
 * @method mixed evaluate(mixed $value, array $data = [], array $namedInjections = [])
 */
trait HasStatuses
{
    protected bool|Closure $statuses = false;

    protected ?Closure $statusTimezone = null;

    protected ?Closure $statusWriters = null;

    /**
     * @param  Closure(Model): ?string|null  $timezone  the zone "today" and "this week" end in
     * @param  Closure(Model): bool|null  $allows  whether this person may write a status
     */
    public function statuses(bool|Closure $condition = true, ?Closure $timezone = null, ?Closure $allows = null): static
    {
        $this->statuses = $condition;
        $this->statusTimezone = $timezone;
        $this->statusWriters = $allows;

        return $this;
    }

    public function hasStatuses(): bool
    {
        return (bool) $this->evaluate($this->statuses);
    }

    /** Without an answer of the application: the browser's zone, else the application's. */
    public function getStatusTimezone(Model $person): string
    {
        $zone = $this->statusTimezone ? ($this->statusTimezone)($person) : session(Presence::TIMEZONE_KEY);

        return is_string($zone) && in_array($zone, timezone_identifiers_list(DateTimeZone::ALL_WITH_BC), true)
            ? $zone : (string) config('app.timezone', 'UTC');
    }

    public function allowsStatusOf(Model $person): bool
    {
        return $this->statusWriters === null || (bool) ($this->statusWriters)($person);
    }
}
