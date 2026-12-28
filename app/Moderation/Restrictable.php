<?php

namespace App\Moderation;

use Illuminate\Database\Eloquent\Relations\HasMany;

/** For App\Models\User. */
trait Restrictable
{
    protected function initializeRestrictable(): void
    {
        // Nobody else may learn about a case from a serialized account.
        $this->hidden[] = 'activeRestrictions';
    }

    /** @return HasMany<Restriction, $this> */
    public function activeRestrictions(): HasMany
    {
        return $this->hasMany(Restriction::class, 'subject_id')->where('subject_type', 'user')->scopes(['active'])->latest('id');
    }

    public function activeRestriction(): ?Restriction
    {
        return Restriction::available() ? $this->activeRestrictions->first() : null;
    }

    public function isBlocked(): bool
    {
        return $this->activeRestriction() !== null;
    }
}
