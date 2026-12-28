<?php

namespace App\Moderation;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use LogicException;

/**
 * One action of an administrator. Written once: it cannot be changed or removed.
 *
 * @property int $id
 * @property int|null $actor_id
 * @property string $actor_label
 * @property string $action
 * @property string|null $subject_type
 * @property int|null $subject_id
 * @property string|null $subject_label
 * @property string|null $reason_code
 * @property array<string, mixed>|null $before
 * @property array<string, mixed>|null $after
 * @property string|null $ip
 * @property string|null $device
 * @property Carbon $created_at
 */
class JournalEntry extends Model
{
    public const null UPDATED_AT = null;

    #[\Override]
    protected $table = 'admin_journal';

    #[\Override]
    protected $guarded = [];

    #[\Override]
    protected $casts = ['before' => 'array', 'after' => 'array'];

    #[\Override]
    protected static function booted(): void
    {
        static::updating(static fn () => throw new LogicException('The journal cannot be changed.'));
        static::deleting(static fn () => throw new LogicException('The journal cannot be changed.'));
    }
}
