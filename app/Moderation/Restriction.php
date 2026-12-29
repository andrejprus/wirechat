<?php

namespace App\Moderation;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Schema;

/**
 * One case of restricting an account or a group. Whether it applies follows
 * from its dates, so nothing has to run when it starts or ends.
 *
 * @property int $id
 * @property string $subject_type
 * @property int $subject_id
 * @property string $type
 * @property string $reason_code
 * @property string|null $custom_reason
 * @property string|null $comment
 * @property string|null $note
 * @property list<string>|null $actions
 * @property Carbon $starts_at
 * @property Carbon|null $ends_at
 * @property int|null $created_by
 * @property Carbon|null $lifted_at
 * @property int|null $lifted_by
 * @property string|null $lift_reason
 * @property Carbon|null $acknowledged_at
 * @property bool $appealable
 * @property Carbon|null $appeal_until
 * @property string|null $evidence_path
 * @property string|null $evidence_name
 * @property Carbon|null $previous_verified_at
 * @property array<int, string|null>|null $replaced
 */
class Restriction extends Model
{
    /** The types of an account. */
    public const array TYPES = [RestrictionType::Warning->value, RestrictionType::ReadOnly->value, RestrictionType::Partial->value, RestrictionType::Temporary->value, RestrictionType::Permanent->value, RestrictionType::Password->value, RestrictionType::Email->value];

    /** The types of a group. */
    public const array GROUP_TYPES = [RestrictionType::ReadOnly->value, RestrictionType::Closed->value];

    /** The types that keep the account from signing in. A new type is added here only if it does. */
    public const array BLOCKING = [RestrictionType::Temporary->value, RestrictionType::Permanent->value, RestrictionType::Password->value];

    /** The types that end on a date the administrator chooses. */
    public const array TIMED = [RestrictionType::Temporary->value, RestrictionType::ReadOnly->value, RestrictionType::Partial->value, RestrictionType::Closed->value];

    /** What a new case may be changed into on appeal. */
    public const array REPLACEMENTS = [RestrictionType::Warning->value, RestrictionType::ReadOnly->value, RestrictionType::Partial->value, RestrictionType::Temporary->value, RestrictionType::Permanent->value];

    /** What a partial restriction can forbid. */
    public const array ACTIONS = [RestrictionAction::Messages->value, RestrictionAction::Attachments->value, RestrictionAction::Voice->value, RestrictionAction::Video->value, RestrictionAction::Reactions->value, RestrictionAction::Forwarding->value, RestrictionAction::NewChats->value, RestrictionAction::Groups->value, RestrictionAction::Invitations->value, RestrictionAction::Profile->value];

    /** A new case replaces the live ones of its own kind only. */
    private const array KINDS = [self::BLOCKING, [RestrictionType::ReadOnly->value, RestrictionType::Partial->value, RestrictionType::Closed->value], [RestrictionType::Email->value]];

    #[\Override]
    protected $guarded = [];

    #[\Override]
    protected $casts = [
        'starts_at' => 'datetime', 'ends_at' => 'datetime', 'lifted_at' => 'datetime', 'acknowledged_at' => 'datetime',
        'appeal_until' => 'datetime', 'previous_verified_at' => 'datetime', 'appealable' => 'boolean', 'actions' => 'array', 'replaced' => 'array',
        'custom_reason' => 'encrypted', 'comment' => 'encrypted', 'note' => 'encrypted', 'lift_reason' => 'encrypted', 'evidence_name' => 'encrypted',
    ];

    #[\Override]
    protected static function booted(): void
    {
        // Marks the account, so that the others are never looked up (Restrictable::cases).
        static::created(static function (self $case): void {
            if ($case->isOf(SubjectType::User)) {
                User::query()->whereKey($case->subject_id)->toBase()->update(['has_cases' => true]);
            }
        });
    }

    /**
     * Cases exist only where the application enforces them (ModerationServiceProvider
     * binds Enforcement) and has their table. Elsewhere nothing is queried.
     */
    public static function available(): bool
    {
        return app()->bound(Enforcement::class) && once(static fn (): bool => Schema::hasTable('restrictions'));
    }

    /** @return list<string> The types a new case of this type takes the place of: warnings replace nothing. */
    public static function replacedBy(string $type): array
    {
        foreach (self::KINDS as $kind) {
            if (in_array($type, $kind, true)) {
                return $kind;
            }
        }

        return [];
    }

    /** @return HasMany<Appeal, $this> */
    public function appeals(): HasMany
    {
        return $this->hasMany(Appeal::class);
    }

    public function isOf(SubjectType $type): bool
    {
        return $this->subject_type === $type->value;
    }

    /** @param Builder<Restriction> $query */
    public function scopeOfSubjectType(Builder $query, SubjectType $type): void
    {
        $query->where('subject_type', $type->value);
    }

    /**
     * The cases of one account or group, or of several: a list or a subquery of ids.
     *
     * @param  Builder<Restriction>  $query
     */
    public function scopeAbout(Builder $query, SubjectType $type, mixed $ids): void
    {
        $query->scopes(['ofSubjectType' => [$type]]);

        if (is_array($ids) || is_object($ids)) {
            $query->whereIn('subject_id', $ids);
        } else {
            $query->where('subject_id', $ids);
        }
    }

    /** @param Builder<Restriction> $query */
    public function scopeActive(Builder $query): void
    {
        $query->scopes(['unfinished'])->where('starts_at', '<=', now());
    }

    /** Active, or still to start. @param Builder<Restriction> $query */
    public function scopeUnfinished(Builder $query): void
    {
        $query->scopes(['notLifted'])
            ->where(fn (Builder $ends) => $ends->whereNull('ends_at')->orWhere('ends_at', '>', now()));
    }

    /** @param Builder<Restriction> $query */
    public function scopeBlocking(Builder $query): void
    {
        $query->scopes(['active'])->whereIn('type', self::BLOCKING);
    }

    /** "active", "scheduled", "ended" or "lifted". */
    public function state(): string
    {
        return match (true) {
            $this->lifted_at !== null => 'lifted',
            $this->ends_at?->isPast() === true => 'ended',
            $this->starts_at->isFuture() => 'scheduled',
            default => 'active',
        };
    }

    /** @return list<string> What the account may not do under this case. */
    public function forbidden(): array
    {
        return match ($this->type) {
            RestrictionType::ReadOnly->value => array_values(array_diff(self::ACTIONS, [RestrictionAction::Profile->value])),
            RestrictionType::Partial->value => array_values(array_intersect(self::ACTIONS, $this->actions ?? [])),
            default => [],
        };
    }

    public function mayBeAppealed(): bool
    {
        return $this->appealable && $this->state() === 'active'
            && ($this->appeal_until === null || $this->appeal_until->isFuture())
            && ! $this->appeals()->exists();
    }

    /** The reason in the given language; a text of the administrator's own is not translated. */
    public function reason(?string $locale = null): string
    {
        return $this->reason_code === Reasons::OTHER && filled($this->custom_reason)
            ? (string) $this->custom_reason
            : Reasons::label($this->reason_code, $locale);
    }

    /** The reason with what the catalogue says to the restricted account about it. */
    public function explanation(?string $locale = null): string
    {
        $text = Reasons::text($this->reason_code, $locale);

        return $text === null ? $this->reason($locale) : $this->reason($locale).' — '.$text;
    }

    /** @param Builder<Restriction> $query */
    public function scopeNotLifted(Builder $query): void
    {
        $query->whereNull('lifted_at');
    }

    /** What counts as a violation: not lifted, or replaced by a harsher case. @param Builder<Restriction> $query */
    public function scopeCounted(Builder $query): void
    {
        $query->where(static fn (Builder $counted) => $counted->whereNull('lifted_at')->orWhere('superseded', true));
    }

    /** @param Builder<Restriction> $query */
    public function scopeUnacknowledged(Builder $query): void
    {
        $query->whereNull('acknowledged_at');
    }

    /** @param Builder<Restriction> $query */
    public function scopeOfType(Builder $query, string $type): void
    {
        $query->where('type', $type);
    }
}
