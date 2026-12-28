<?php

namespace App\Admin;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $role_id
 * @property int $user_id
 * @property int|null $assigned_by
 * @property Carbon|null $expires_at
 * @property Carbon $created_at
 * @property-read Role|null $role
 */
class RoleAssignment extends Model
{
    public const null UPDATED_AT = null;

    #[\Override]
    protected $table = 'role_user';

    #[\Override]
    protected $guarded = [];

    #[\Override]
    protected $casts = ['expires_at' => 'datetime'];

    /** @return BelongsTo<Role, $this> */
    public function role(): BelongsTo
    {
        return $this->belongsTo(Role::class);
    }

    /** @param Builder<RoleAssignment> $query */
    public function scopeCurrent(Builder $query): void
    {
        $query->where(static fn (Builder $ends) => $ends->whereNull('expires_at')->orWhere('expires_at', '>', now()));
    }

    /** @param Builder<RoleAssignment> $query */
    public function scopePermanent(Builder $query): void
    {
        $query->whereNull('expires_at');
    }
}
