<?php

namespace App\Moderation;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Schema;

/**
 * One case of restricting an account. Whether it applies follows from its dates,
 * so nothing has to run when it ends.
 *
 * @property int $id
 * @property string $subject_type
 * @property int $subject_id
 * @property string $type
 * @property string $reason_code
 * @property string|null $custom_reason
 * @property string|null $comment
 * @property string|null $note
 * @property Carbon $starts_at
 * @property Carbon|null $ends_at
 * @property int|null $created_by
 * @property Carbon|null $lifted_at
 * @property int|null $lifted_by
 * @property string|null $lift_reason
 */
class Restriction extends Model
{
    public const array TYPES = ['temporary', 'permanent', 'password'];

    /** The types that keep the account from signing in. A new type is added here only if it does. */
    public const array BLOCKING = ['temporary', 'permanent', 'password'];

    #[\Override]
    protected $guarded = [];

    #[\Override]
    protected $casts = ['starts_at' => 'datetime', 'ends_at' => 'datetime', 'lifted_at' => 'datetime'];

    /** An installation without the application's migrations has no restrictions. */
    public static function available(): bool
    {
        return once(static fn (): bool => Schema::hasTable('restrictions'));
    }

    /** @param Builder<Restriction> $query */
    public function scopeActive(Builder $query): void
    {
        $query->whereNull('lifted_at')->where('starts_at', '<=', now())
            ->where(fn (Builder $ends) => $ends->whereNull('ends_at')->orWhere('ends_at', '>', now()));
    }

    /** @param Builder<Restriction> $query */
    public function scopeBlocking(Builder $query): void
    {
        $query->scopes(['active'])->whereIn('type', self::BLOCKING);
    }

    /** "active", "ended" or "lifted". */
    public function state(): string
    {
        return match (true) {
            $this->lifted_at !== null => 'lifted',
            $this->ends_at?->isPast() === true => 'ended',
            default => 'active',
        };
    }

    /** The reason in the given language; a text of the administrator's own is not translated. */
    public function reason(?string $locale = null): string
    {
        return $this->reason_code === Reasons::OTHER && filled($this->custom_reason)
            ? (string) $this->custom_reason
            : Reasons::label($this->reason_code, $locale);
    }
}
