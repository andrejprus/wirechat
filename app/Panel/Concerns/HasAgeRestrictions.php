<?php

namespace Wirechat\Wirechat\Panel\Concerns;

use Closure;
use DateTimeInterface;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Model;

/**
 * Groups with a minimum age. Off by default.
 *
 * @method mixed evaluate(mixed $value, array $data = [], array $namedInjections = [])
 */
trait HasAgeRestrictions
{
    protected bool|Closure $ageRestrictions = false;

    protected ?Closure $participantBirthDate = null;

    /** @var list<string> */
    protected array $birthDateRelations = [];

    /**
     * Let a group have a minimum age. `$birthDate` receives a participant model
     * of any type and returns its birth date, or null when it has none: such a
     * participant cannot take part in a limited group.
     *
     * @param  Closure(Model|Authenticatable): ?DateTimeInterface  $birthDate
     * @param  list<string>  $with  relations the closure reads, loaded at once for lists
     */
    public function ageRestrictions(Closure $birthDate, bool|Closure $condition = true, array $with = []): static
    {
        $this->participantBirthDate = $birthDate;
        $this->ageRestrictions = $condition;
        $this->birthDateRelations = $with;

        return $this;
    }

    public function hasAgeRestrictions(): bool
    {
        return $this->participantBirthDate !== null && (bool) $this->evaluate($this->ageRestrictions);
    }

    public function participantBirthDate(Model|Authenticatable $participant): ?DateTimeInterface
    {
        $date = $this->participantBirthDate === null ? null : ($this->participantBirthDate)($participant);

        return $date instanceof DateTimeInterface ? $date : null;
    }

    /** @return list<string> */
    public function birthDateRelations(): array
    {
        return $this->birthDateRelations;
    }
}
