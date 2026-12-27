<?php

namespace Wirechat\Wirechat\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Wirechat\Wirechat\Facades\Wirechat;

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
}
