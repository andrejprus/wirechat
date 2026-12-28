<?php

namespace App\Moderation;

use Illuminate\Database\Eloquent\Relations\HasMany;

/** For App\Models\User. */
trait Restrictable
{
    protected function initializeRestrictable(): void
    {
        // Nobody else may learn about a case from a serialized account.
        $this->hidden[] = 'blockingRestrictions';
        $this->hidden[] = 'last_locale';
    }

    /** @return HasMany<Restriction, $this> */
    public function blockingRestrictions(): HasMany
    {
        return $this->hasMany(Restriction::class, 'subject_id')->where('subject_type', 'user')->scopes(['blocking'])->latest('id');
    }

    public function blockingRestriction(): ?Restriction
    {
        return Restriction::available() ? $this->blockingRestrictions->first() : null;
    }

    public function isBlocked(): bool
    {
        return $this->blockingRestriction() !== null;
    }
}
