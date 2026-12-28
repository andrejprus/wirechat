<?php

namespace App\Moderation;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * What a person asked for about their own data.
 *
 * @property int $id
 * @property int $user_id
 * @property string $type "export" or "deletion"
 * @property string $status "new", "done" or "rejected"
 * @property Carbon $due_at
 * @property Carbon $created_at
 */
class AccountRequest extends Model
{
    /** The days an administrator has to answer. */
    public const int DAYS = 30;

    #[\Override]
    protected $guarded = [];

    #[\Override]
    protected $casts = ['due_at' => 'datetime', 'handled_at' => 'datetime'];

    /** @param Builder<AccountRequest> $query */
    public function scopePending(Builder $query): void
    {
        $query->where('status', 'new');
    }
}
