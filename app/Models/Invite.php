<?php

namespace Wirechat\Wirechat\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Wirechat\Wirechat\Facades\Wirechat;
use Wirechat\Wirechat\Panel;
use Wirechat\Wirechat\Support\LiveUpdates;

/**
 * @property int $id
 * @property string $panel_id
 * @property int $inviteable_id
 * @property string $inviteable_type
 * @property int|null $created_by_id
 * @property string|null $created_by_type
 * @property string $token
 * @property string|null $name
 * @property int|null $limit
 * @property int $usages
 * @property bool $is_primary
 * @property Carbon|null $expires_at
 * @property Carbon|null $last_used_at
 * @property Carbon|null $revoked_at
 * @property array<string, mixed>|null $meta
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Model|\Eloquent|null $createdBy
 * @property-read Model|\Eloquent $inviteable
 *
 * @method static Builder|Invite active()
 * @method static Builder|Invite additional()
 * @method static Builder|Invite primary()
 * @method static Builder|Invite newModelQuery()
 * @method static Builder|Invite newQuery()
 * @method static Builder|Invite query()
 *
 * @mixin \Eloquent
 */
class Invite extends Model
{
    use HasFactory;

    #[\Override]
    protected $fillable = [
        'panel_id',
        'inviteable_id',
        'inviteable_type',
        'created_by_id',
        'created_by_type',
        'token',
        'name',
        'limit',
        'usages',
        'is_primary',
        'expires_at',
        'last_used_at',
        'revoked_at',
        'meta',
    ];

    #[\Override]
    protected $casts = [
        'is_primary' => 'boolean',
        'expires_at' => 'datetime',
        'last_used_at' => 'datetime',
        'revoked_at' => 'datetime',
        'meta' => 'array',
    ];

    public function __construct(array $attributes = [])
    {
        $this->table = Wirechat::formatTableName('invites');

        parent::__construct($attributes);
    }

    #[\Override]
    protected static function booted(): void
    {
        $changed = static function (self $invite): void {
            if ($invite->inviteable_type !== Wirechat::groupModel()->getMorphClass()) {
                return;
            }

            $conversationId = Wirechat::groupModelClass()::query()->whereKey($invite->inviteable_id)->value('conversation_id');

            app(LiveUpdates::class)->conversation($invite, $conversationId, 'invites');
        };

        static::created($changed);
        // Not for use counters: they move whenever somebody opens the link.
        static::updated(function (self $invite) use ($changed): void {
            if ($invite->wasChanged(['name', 'limit', 'expires_at', 'revoked_at'])) {
                $changed($invite);
            }
        });
    }

    /** @return MorphTo<Model, $this> */
    public function inviteable(): MorphTo
    {
        return $this->morphTo();
    }

    /** @return MorphTo<Model, $this> */
    public function createdBy(): MorphTo
    {
        return $this->morphTo();
    }

    public function scopeActive(Builder $query): void
    {
        $query
            ->whereNull('revoked_at')
            ->where(function (Builder $query) {
                $query->whereNull('expires_at')
                    ->orWhere('expires_at', '>', now());
            })
            ->where(function (Builder $query) {
                $query->whereNull('limit')
                    ->orWhereColumn('usages', '<', 'limit');
            });
    }

    public function scopeForPanel(Builder $query, string $panelId): void
    {
        $query->where('panel_id', $panelId);
    }

    public function scopePrimary(Builder $query): void
    {
        $query->where('is_primary', true);
    }

    public function scopeAdditional(Builder $query): void
    {
        $query->where('is_primary', false);
    }

    public function isExpired(): bool
    {
        return $this->expires_at !== null && $this->expires_at->isPast();
    }

    public function hasReachedUsageLimit(): bool
    {
        return $this->limit !== null && $this->usages >= $this->limit;
    }

    public function isActive(): bool
    {
        return $this->revoked_at === null && ! $this->isExpired() && ! $this->hasReachedUsageLimit();
    }

    public function revoke(): void
    {
        $this->forceFill([
            'revoked_at' => now(),
        ])->save();
    }

    public function markUsed(): void
    {
        $this->increment('usages');

        $this->forceFill([
            'last_used_at' => now(),
        ])->save();
    }

    public function url(Panel|string|null $panel = null, bool $absolute = true): string
    {
        $resolvedPanel = $panel instanceof Panel
            ? $panel
            : Wirechat::getPanel($panel ?: $this->panel_id);

        return $resolvedPanel->inviteRoute($this->token, $absolute);
    }

    public static function generateToken(int $length = 22): string
    {
        do {
            $token = Str::random($length);
        } while (static::query()->where('token', $token)->exists());

        return $token;
    }

    /** @param Builder<Invite> $query */
    public function scopeUnrevoked(Builder $query): void
    {
        $query->whereNull('revoked_at');
    }
}
