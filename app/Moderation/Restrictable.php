<?php

namespace App\Moderation;

use Illuminate\Database\Eloquent\Relations\HasMany;

/** For App\Models\User. */
trait Restrictable
{
    protected function initializeRestrictable(): void
    {
        // Nobody else may learn about a case from a serialized account.
        $this->hidden[] = 'liveRestrictions';
        $this->hidden[] = 'last_locale';
    }

    /**
     * Read once per instance; unset the relation after writing a case.
     *
     * @return HasMany<Restriction, $this>
     */
    public function liveRestrictions(): HasMany
    {
        return $this->hasMany(Restriction::class, 'subject_id')->where('subject_type', 'user')->scopes(['active'])->latest('id');
    }

    /** The case that keeps the account from signing in. */
    public function blockingRestriction(): ?Restriction
    {
        return Restriction::available()
            ? $this->liveRestrictions->first(static fn (Restriction $case): bool => in_array($case->type, Restriction::BLOCKING, true))
            : null;
    }

    public function isBlocked(): bool
    {
        return $this->blockingRestriction() !== null;
    }

    /** Whether a live case forbids the action (see Restriction::ACTIONS). Administrators are never limited. */
    public function isForbidden(string $action): bool
    {
        return Restriction::available() && ! $this->isAdministrator()
            && $this->liveRestrictions->contains(static fn (Restriction $case): bool => in_array($action, $case->forbidden(), true));
    }
}
