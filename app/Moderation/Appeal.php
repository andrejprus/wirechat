<?php

namespace App\Moderation;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $restriction_id
 * @property string $body
 * @property string $status
 * @property string|null $answer
 * @property int|null $reviewed_by
 * @property Carbon|null $reviewed_at
 * @property Carbon $created_at
 * @property-read Restriction|null $restriction
 */
class Appeal extends Model
{
    public const array STATUSES = ['new', 'upheld', 'shortened', 'revoked'];

    #[\Override]
    protected $guarded = [];

    #[\Override]
    protected $casts = ['reviewed_at' => 'datetime'];

    /** @return BelongsTo<Restriction, $this> */
    public function restriction(): BelongsTo
    {
        return $this->belongsTo(Restriction::class);
    }
}
