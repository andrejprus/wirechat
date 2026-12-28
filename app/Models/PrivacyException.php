<?php

namespace Wirechat\Wirechat\Models;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Wirechat\Wirechat\Facades\Wirechat;
use Wirechat\Wirechat\Models\Concerns\HasOwner;
use Wirechat\Wirechat\Models\Concerns\HasPeer;
use Wirechat\Wirechat\Models\Concerns\HasSetting;

/**
 * "Always allow" or "Never allow" one person for a setting. Under the setting
 * "blocked" the row is a blocked person.
 *
 * @property int $id
 * @property string $owner_type
 * @property int|string $owner_id
 * @property string $setting
 * @property string $peer_type
 * @property int|string $peer_id
 * @property bool $allowed
 * @property-read Model|null $peer
 *
 * @mixin \Eloquent
 */
class PrivacyException extends Model
{
    use HasOwner;
    use HasPeer;
    use HasSetting;

    #[\Override]
    protected $fillable = ['owner_type', 'owner_id', 'setting', 'peer_type', 'peer_id', 'allowed'];

    #[\Override]
    protected $casts = ['allowed' => 'boolean'];

    public function __construct(array $attributes = [])
    {
        $this->table = Wirechat::formatTableName('privacy_exceptions');

        parent::__construct($attributes);
    }

    /** @return MorphTo<Model, $this> */
    public function peer(): MorphTo
    {
        return $this->morphTo();
    }

    /**
     * Rows of either person about the other.
     *
     * @param  Builder<static>  $query
     */
    public function scopeBetween(Builder $query, Model|Authenticatable $one, Model|Authenticatable $other): void
    {
        $query->where(function (Builder $query) use ($one, $other): void {
            $query->orWhere(fn ($pair) => $pair->ownedBy($one)->withPeer($other))
                ->orWhere(fn ($pair) => $pair->ownedBy($other)->withPeer($one));
        });
    }

    /**
     * Rows the person owns, and rows about the person.
     *
     * @param  Builder<static>  $query
     */
    public function scopeInvolving(Builder $query, Model|Authenticatable $person): void
    {
        $query->where(fn (Builder $either) => $either
            ->where(fn ($mine) => $mine->ownedBy($person))
            ->orWhere(fn ($theirs) => $theirs->withPeer($person)));
    }
}
