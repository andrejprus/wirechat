<?php

namespace Wirechat\Wirechat\Models\Concerns;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Wirechat\Wirechat\Support\MorphPairs;

/** A row about another person, stored as `peer_type` and `peer_id`. */
trait HasPeer
{
    public function scopeWithPeer(Builder $query, Model|Authenticatable $peer): void
    {
        MorphPairs::one($query, $peer, 'peer');
    }
}
