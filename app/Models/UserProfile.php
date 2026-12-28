<?php

declare(strict_types=1);

namespace App\Models;

use App\Services\Account\MaritalStatus;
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
     * The same fields one by one, for the info panel, each under the heading of
     * its group. The marital status has an audience of its own, so it is there
     * only when the caller says so.
     *
     * @return list<array{section: string, label: string, value: string, icon: array{path: string, hue: int, chroma: float}, url?: string}>
     */
    public function details(bool $withMaritalStatus = false): array
    {
        $about = static fn (string $icon, string $label, ?string $value): array => $value === null || $value === '' ? []
            : [['section' => __('account::profile.about_heading'), 'label' => $label, 'value' => $value, 'icon' => ProfileIcons::of($icon)]];
        $city = implode(', ', array_filter([$this->city, $this->country_code ? ProfileOptions::country($this->country_code) : null]));
        $location = $city === '' ? '' : trim(ProfileOptions::flag((string) $this->country_code).' '.$city);
        $status = $withMaritalStatus ? $this->marital_status : null;

        return [
            ...$about('bio', __('account::profile.bio'), $this->bio),
            ...$about('username', __('account::profile.username'), $this->username ? '@'.$this->username : null),
            ...$about('occupation', __('account::profile.occupation'), $this->occupation),
            ...$about((string) $status, __('account::background.marital_status'), MaritalStatus::tryFrom((string) $status)?->label()),
            ...$about('location', __('account::profile.section_location'), $location),
            ...ProfileBackground::cards('education', $this->education ?? []),
            ...ProfileBackground::cards('workplaces', $this->workplaces ?? []),
            ...ProfileBackground::cards('social_links', $this->social_links ?? []),
        ];
    }

    /**
     * The row of details() that everybody sees.
     *
     * @return list<array{label: string, value: string, icon: array{path: string, hue: int, chroma: float}}>
     */
    public function identity(): array
    {
        return $this->username ? [['label' => __('account::profile.username'), 'value' => '@'.$this->username, 'icon' => ProfileIcons::of('username')]] : [];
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
