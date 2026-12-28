<?php

declare(strict_types=1);

namespace App\Moderation;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/** A member of a group who may only read, for a while or until lifted. */
class GroupMemberLimit extends Model
{
    protected $table = 'group_member_limits';

    protected $casts = ['ends_at' => 'datetime'];

    public $timestamps = false;

    /** @param Builder<GroupMemberLimit> $query */
    public function scopeInForce(Builder $query): void
    {
        $query->where(static fn (Builder $ends) => $ends->whereNull('ends_at')->orWhere('ends_at', '>', now()));
    }
}
