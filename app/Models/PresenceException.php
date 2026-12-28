<?php

namespace Wirechat\Wirechat\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Wirechat\Wirechat\Facades\Wirechat;
use Wirechat\Wirechat\Models\Concerns\HasOwner;
use Wirechat\Wirechat\Models\Concerns\HasPeer;

/**
 * "Always share with" (allowed) or "Never share with" one peer.
 *
 * @property int $id
 * @property string $owner_type
 * @property int|string $owner_id
 * @property string $peer_type
 * @property int|string $peer_id
 * @property bool $allowed
 * @property-read Model|null $peer
 *
 * @mixin \Eloquent
 */
class PresenceException extends Model
{
    use HasOwner;
    use HasPeer;

    #[\Override]
    protected $fillable = ['owner_type', 'owner_id', 'peer_type', 'peer_id', 'allowed'];

    #[\Override]
    protected $casts = ['allowed' => 'boolean'];

    public function __construct(array $attributes = [])
    {
        $this->table = Wirechat::formatTableName('presence_exceptions');

        parent::__construct($attributes);
    }

    /** @return MorphTo<Model, $this> */
    public function peer(): MorphTo
    {
        return $this->morphTo();
    }
}
