<?php

namespace App\Moderation;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $restriction_id
 * @property string $body
 * @property string $status
 * @property string|null $answer
 * @property string|null $file_path
 * @property string|null $file_name
 * @property int|null $reviewed_by
 * @property Carbon|null $reviewed_at
 * @property Carbon $created_at
 * @property-read Restriction|null $restriction
 */
class Appeal extends Model
{
    public const array STATUSES = [AppealStatus::New->value, AppealStatus::Upheld->value, AppealStatus::Shortened->value, AppealStatus::Replaced->value, AppealStatus::Revoked->value];

    #[\Override]
    protected $guarded = [];

    #[\Override]
    protected $casts = ['reviewed_at' => 'datetime', 'answer' => 'encrypted', 'file_name' => 'encrypted'];

    /** @return BelongsTo<Restriction, $this> */
    public function restriction(): BelongsTo
    {
        return $this->belongsTo(Restriction::class);
    }

    /** @param Builder<Appeal> $query */
    public function scopeWithStatus(Builder $query, string $status): void
    {
        $query->where('status', $status);
    }
}
