<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Optional, application-owned details. The account name remains canonical. */
final class UserProfile extends Model
{
    public const array FIELDS = ['username', 'bio', 'occupation', 'city', 'country_code', 'locale', 'timezone', 'interests'];

    #[\Override]
    protected $fillable = self::FIELDS;

    #[\Override]
    protected $casts = ['interests' => 'array'];

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** Only the contact fields shown inside an authorized private chat. */
    public function introduction(): string
    {
        return implode(' · ', array_filter([
            $this->username ? '@'.$this->username : null,
            $this->occupation,
            implode(', ', array_filter([$this->city, $this->country_code])),
            $this->bio,
            implode(', ', $this->interests ?? []),
        ]));
    }
}
