<?php

declare(strict_types=1);

namespace App\Models;

use App\Services\Account\ProfileBackground;
use App\Services\Account\ProfileIcons;
use App\Services\Account\ProfileOptions;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Wirechat\Wirechat\Support\Like;

/**
 * Optional, application-owned details. The account name remains canonical.
 * The birth date is not among FIELDS: an account sets it once, see BirthDate.
 *
 * @property list<array<string, mixed>>|null $education
 * @property list<array<string, mixed>>|null $workplaces
 * @property list<array<string, mixed>>|null $social_links
 * @property string|null $marital_status
 */
final class UserProfile extends Model
{
    public const array FIELDS = ['username', 'bio', 'occupation', 'country_code', 'city', 'locale', 'timezone', 'interests', 'education', 'workplaces', 'social_links', 'marital_status'];

    #[\Override]
    protected $fillable = self::FIELDS;

    /** Nobody else sees the date or the age. */
    #[\Override]
    protected $hidden = ['birth_date', 'marital_status'];

    #[\Override]
    protected $casts = ['birth_date' => 'encrypted', 'bio' => 'encrypted', 'occupation' => 'encrypted', 'city' => 'encrypted', 'interests' => 'encrypted:array', 'education' => 'encrypted:array', 'workplaces' => 'encrypted:array', 'social_links' => 'encrypted:array', 'marital_status' => 'encrypted'];

    /** @param Builder<covariant Model> $query */
    public function scopeUsernameContains(Builder $query, string $needle): void
    {
        $query->where(fn (Builder $field) => Like::orWhereContains($field, 'username', $needle));
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * The same fields one by one, for the info panel. The marital status has an
     * audience of its own, so it is there only when the caller says so.
     *
     * @return list<array{label: string, value: string, icon?: string|array{path: string, hue: int, chroma: float}, url?: string}>
     */
    public function details(bool $withMaritalStatus = false): array
    {
        $row = static fn (string $label, ?string $value): array => $value === null || $value === '' ? [] : [['label' => $label, 'value' => $value]];
        $city = implode(', ', array_filter([$this->city, $this->country_code ? ProfileOptions::country($this->country_code) : null]));
        $status = $withMaritalStatus ? $this->marital_status : null;

        return [
            ...$row(__('account::profile.bio'), $this->bio),
            ...$row(__('account::profile.username'), $this->username ? '@'.$this->username : null),
            ...$row(__('account::profile.occupation'), $this->occupation),
            ...ProfileBackground::details('education', $this->education ?? []),
            ...ProfileBackground::details('workplaces', $this->workplaces ?? []),
            ...$status ? [['label' => __('account::background.marital_status'), 'value' => __('account::background.statuses.'.$status), 'icon' => ProfileIcons::of($status)]] : [],
            ...array_map(static fn (array $found): array => $found + ['icon' => 'map-pin'], $row(__('account::profile.city'), $city)),
            ...ProfileBackground::details('social_links', $this->social_links ?? []),
        ];
    }

    /**
     * The row of details() that everybody sees.
     *
     * @return list<array{label: string, value: string}>
     */
    public function identity(): array
    {
        return $this->username ? [['label' => __('account::profile.username'), 'value' => '@'.$this->username]] : [];
    }

    /** Only the contact fields shown inside an authorized private chat. */
    public function introduction(): string
    {
        return implode(' · ', array_filter([
            $this->username ? '@'.$this->username : null,
            $this->occupation,
            implode(', ', array_filter([$this->city, $this->country_code ? ProfileOptions::country($this->country_code) : null])),
            $this->bio,
        ]));
    }
}
