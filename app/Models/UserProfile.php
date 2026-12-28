<?php

declare(strict_types=1);

namespace App\Models;

use App\Services\Account\ProfileOptions;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Wirechat\Wirechat\Support\Like;

/**
 * Optional, application-owned details. The account name remains canonical.
 * The birth date is not among FIELDS: an account sets it once, see BirthDate.
 */
final class UserProfile extends Model
{
    public const array FIELDS = ['username', 'bio', 'occupation', 'country_code', 'city', 'locale', 'timezone', 'interests'];

    #[\Override]
    protected $fillable = self::FIELDS;

    /** Nobody else sees the date or the age. */
    #[\Override]
    protected $hidden = ['birth_date'];

    #[\Override]
    protected $casts = ['birth_date' => 'encrypted', 'bio' => 'encrypted', 'occupation' => 'encrypted', 'city' => 'encrypted', 'interests' => 'encrypted:array'];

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
     * The same fields one by one, for the info panel.
     *
     * @return list<array{label: string, value: string, icon?: string}>
     */
    public function details(): array
    {
        $details = [];
        $values = [
            'bio' => $this->bio,
            'username' => $this->username ? '@'.$this->username : null,
            'occupation' => $this->occupation,
            'city' => implode(', ', array_filter([$this->city, $this->country_code ? ProfileOptions::country($this->country_code) : null])),
        ];

        foreach (array_filter($values) as $field => $value) {
            $details[] = ['label' => __('account::profile.'.$field), 'value' => $value]
                + ($field === 'city' ? ['icon' => 'map-pin'] : []);
        }

        return $details;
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
