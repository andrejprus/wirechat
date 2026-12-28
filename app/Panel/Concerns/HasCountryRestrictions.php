<?php

namespace Wirechat\Wirechat\Panel\Concerns;

use Closure;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Model;

/**
 * Groups limited to chosen countries. Off by default. Needs ext-intl.
 *
 * @method mixed evaluate(mixed $value, array $data = [], array $namedInjections = [])
 */
trait HasCountryRestrictions
{
    protected bool|Closure $countryRestrictions = false;

    protected ?Closure $participantCountry = null;

    /**
     * Let a group be limited to chosen countries. `$country` receives a
     * participant model of any type and returns its ISO 3166-1 alpha-2 code, or
     * null when it has none: such a participant cannot enter a limited group.
     *
     * @param  Closure(Model|Authenticatable): ?string  $country
     */
    public function countryRestrictions(Closure $country, bool|Closure $condition = true): static
    {
        $this->participantCountry = $country;
        $this->countryRestrictions = $condition;

        return $this;
    }

    public function hasCountryRestrictions(): bool
    {
        return $this->participantCountry !== null && (bool) $this->evaluate($this->countryRestrictions);
    }

    public function participantCountry(Model|Authenticatable $participant): ?string
    {
        $country = $this->participantCountry === null ? null : ($this->participantCountry)($participant);

        return is_string($country) && $country !== '' ? strtoupper($country) : null;
    }
}
