<?php

namespace Wirechat\Wirechat\Models;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Support\Carbon;
use Wirechat\Wirechat\Casts\AsTypedColumn;
use Wirechat\Wirechat\Enums\JoinRequestStatus;
use Wirechat\Wirechat\Facades\Wirechat;
use Wirechat\Wirechat\Models\Concerns\HasTypedColumns;
use Wirechat\Wirechat\Support\JoinRequestData;
use Wirechat\Wirechat\Support\LiveUpdates;

/**
 * @property int $id
 * @property int $joinable_id
 * @property string $joinable_type
 * @property int $requester_id
 * @property string $requester_type
 * @property int|null $invite_id
 * @property JoinRequestStatus $status
 * @property int|null $reviewed_by_id
 * @property string|null $reviewed_by_type
 * @property Carbon|null $reviewed_at
 * @property array<string, mixed>|null $data
 * @property JoinRequestData $typed_data `data` as a value object
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Invite|null $invite
 *
 * @mixin \Eloquent
 */
class JoinRequest extends Model
{
    use HasFactory;
    use HasTypedColumns;

    #[\Override]
    protected $fillable = [
        'joinable_id',
        'joinable_type',
        'requester_id',
        'requester_type',
        'invite_id',
        'status',
        'reviewed_by_id',
        'reviewed_by_type',
        'reviewed_at',
        'data',
    ];

    #[\Override]
    protected $casts = [
        'status' => JoinRequestStatus::class,
        'reviewed_at' => 'datetime',
        'data' => 'array',
    ];

    public function __construct(array $attributes = [])
    {
        $this->table = Wirechat::formatTableName('join_requests');

        parent::__construct($attributes);
    }

    #[\Override]
    protected static function booted(): void
    {
        $changed = static function (self $request): void {
            if ($request->joinable_type !== Wirechat::groupModel()->getMorphClass()) {
                return;
            }

            app(LiveUpdates::class)->joinRequest(
                $request,
                Wirechat::groupModelClass()::query()->whereKey($request->joinable_id)->value('conversation_id'),
                (string) $request->requester_type,
                $request->requester_id,
            );
        };

        static::created($changed);
        static::updated(function (self $request) use ($changed): void {
            if ($request->wasChanged('status')) {
                $changed($request);
            }
        });
    }

    #[\Override]
    protected function typedColumns(): array
    {
        return ['typed_data' => AsTypedColumn::class.':'.JoinRequestData::class.',data'];
    }

    /** @return MorphTo<Model, $this> */
    public function joinable(): MorphTo
    {
        return $this->morphTo();
    }

    /** @return MorphTo<Model, $this> */
    public function requester(): MorphTo
    {
        return $this->morphTo();
    }

    /** @return BelongsTo<Invite, $this> */
    public function invite(): BelongsTo
    {
        return $this->belongsTo(Wirechat::inviteModelClass());
    }

    /** @return MorphTo<Model, $this> */
    public function reviewedBy(): MorphTo
    {
        return $this->morphTo('reviewedBy', 'reviewed_by_type', 'reviewed_by_id');
    }

    public function scopePending(Builder $query): void
    {
        $query->where('status', JoinRequestStatus::PENDING);
    }

    public function scopeAccepted(Builder $query): void
    {
        $query->where('status', JoinRequestStatus::ACCEPTED);
    }

    public function scopeDismissed(Builder $query): void
    {
        $query->where('status', JoinRequestStatus::DISMISSED);
    }

    public function scopeWhereRequester(Builder $query, Model|Authenticatable $requester): void
    {
        $query
            ->where('requester_id', $requester->getKey())
            ->where('requester_type', $requester->getMorphClass());
    }

    public function approve(Model|Authenticatable|null $reviewedBy = null): void
    {
        $this->forceFill([
            'status' => JoinRequestStatus::ACCEPTED,
            'reviewed_by_id' => $reviewedBy?->getKey(),
            'reviewed_by_type' => $reviewedBy?->getMorphClass(),
            'reviewed_at' => now(),
        ])->save();
    }

    public function dismiss(Model|Authenticatable|null $reviewedBy = null): void
    {
        $this->forceFill([
            'status' => JoinRequestStatus::DISMISSED,
            'reviewed_by_id' => $reviewedBy?->getKey(),
            'reviewed_by_type' => $reviewedBy?->getMorphClass(),
            'reviewed_at' => now(),
        ])->save();
    }
}
