<?php

namespace Wirechat\Wirechat\Models\Concerns;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Wirechat\Wirechat\Support\MorphPairs;

/** A row that belongs to one person, stored as `owner_type` and `owner_id`. */
trait HasOwner
{
    public function scopeOwnedBy(Builder $query, Model|Authenticatable $owner): void
    {
        MorphPairs::one($query, $owner, 'owner');
    }
}
