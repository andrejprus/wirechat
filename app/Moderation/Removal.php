<?php

namespace App\Moderation;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Schema;

/**
 * Something an administrator put in the bin. Nothing else is ever purged.
 *
 * @property int $id
 * @property string $kind "user" or "group"
 * @property int $subject_id
 * @property string $label
 * @property string $variant
 * @property string $reason_code
 * @property string|null $comment
 * @property array<string, mixed>|null $options
 * @property int $created_by
 * @property Carbon|null $purge_at
 * @property Carbon|null $restored_at
 * @property Carbon|null $purged_at
 * @property Carbon $created_at
 */
class Removal extends Model
{
    /** How long what was removed for good can still be restored. */
    public const int DAYS = 30;

    #[\Override]
    protected $guarded = [];

    #[\Override]
    protected $casts = ['options' => 'array', 'purge_at' => 'datetime', 'restored_at' => 'datetime', 'purged_at' => 'datetime', 'comment' => 'encrypted'];

    public static function available(): bool
    {
        return once(static fn (): bool => Schema::hasTable('removals'));
    }

    /** In the bin: neither restored nor purged. @param Builder<Removal> $query */
    public function scopeOpen(Builder $query): void
    {
        $query->whereNull('restored_at')->whereNull('purged_at');
    }

    /** @return list<int> The ids of this kind that are in the bin. */
    public static function held(string $kind): array
    {
        return self::available()
            ? self::query()->scopes(['open', 'ofKind' => [$kind]])->pluck('subject_id')->map(static fn (mixed $id): int => (int) $id)->all()
            : [];
    }

    /** @param Builder<Removal> $query */
    public function scopeOfKind(Builder $query, string $kind): void
    {
        $query->where('kind', $kind);
    }
}
