<?php

namespace App\Moderation;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * A person's request for an administrator to delete their account.
 *
 * @property int $id
 * @property int $user_id
 * @property string $status "new", "done" or "rejected"
 * @property Carbon $due_at
 * @property Carbon $created_at
 */
class AccountRequest extends Model
{
    /** The days an administrator has to answer. */
    public const int DAYS = 30;

    private const string TYPE = 'deletion';

    #[\Override]
    protected $attributes = ['type' => self::TYPE];

    #[\Override]
    protected $guarded = ['id', 'type'];

    #[\Override]
    protected $casts = ['due_at' => 'datetime', 'handled_at' => 'datetime'];

    #[\Override]
    protected static function booted(): void
    {
        // Earlier uses of this table must never appear as deletion requests,
        // including in individual record lookups, bulk actions and undo.
        static::addGlobalScope('deletion', static function (Builder $query): void {
            $query->where($query->qualifyColumn('type'), self::TYPE);
        });
    }

    public static function available(): bool
    {
        return once(static fn (): bool => Schema::hasTable('account_requests'));
    }

    public static function requestDeletion(User $owner): void
    {
        // SQLite's IMMEDIATE transaction serializes submissions from two devices.
        DB::transaction(static function () use ($owner): void {
            self::query()->firstOrCreate(
                ['user_id' => $owner->getKey(), 'status' => 'new'],
                ['due_at' => now()->addDays(self::DAYS)],
            );
        });
    }

    /** @param Builder<AccountRequest> $query */
    public function scopePending(Builder $query): void
    {
        $query->where('status', 'new');
    }
}
