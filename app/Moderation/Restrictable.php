<?php

namespace App\Moderation;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** For App\Models\User. */
trait Restrictable
{
    protected function initializeRestrictable(): void
    {
        // Nobody else may learn about a case from a serialized account.
        $this->hidden[] = 'liveRestrictions';
        $this->hidden[] = 'last_locale';
        $this->hidden[] = 'has_cases';
    }

    /**
     * Read once per instance; unset the relation after writing a case.
     *
     * @return HasMany<Restriction, $this>
     */
    public function liveRestrictions(): HasMany
    {
        return $this->hasMany(Restriction::class, 'subject_id')->scopes(['ofSubjectType' => [SubjectType::User], 'active'])->latest('id');
    }

    /**
     * The live cases, without a query for an account that never had one. An
     * instance loaded without the column is looked up.
     *
     * @return Collection<int, Restriction>
     */
    public function cases(): Collection
    {
        $flag = $this->getAttributes()['has_cases'] ?? true;

        return $flag && Restriction::available() ? $this->liveRestrictions : new Collection;
    }

    /** The case that keeps the account from signing in. */
    public function blockingRestriction(): ?Restriction
    {
        return $this->cases()->first(static fn (Restriction $case): bool => in_array($case->type, Restriction::BLOCKING, true));
    }

    public function isBlocked(): bool
    {
        return $this->blockingRestriction() !== null;
    }

    /** Whether a live case forbids the action (see Restriction::ACTIONS). Administrators are never limited. */
    public function isForbidden(RestrictionAction|string $action): bool
    {
        $action = $action instanceof RestrictionAction ? $action->value : $action;

        return ! $this->isAdministrator()
            && $this->cases()->contains(static fn (Restriction $case): bool => in_array($action, $case->forbidden(), true));
    }
}
