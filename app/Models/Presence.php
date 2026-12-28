<?php

namespace Wirechat\Wirechat\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Wirechat\Wirechat\Enums\LastSeenVisibility;
use Wirechat\Wirechat\Facades\Wirechat;
use Wirechat\Wirechat\Models\Concerns\HasOwner;

/**
 * When somebody was last here and who may know it.
 *
 * @property int $id
 * @property string $owner_type
 * @property int|string $owner_id
 * @property LastSeenVisibility $visibility
 * @property Carbon|null $last_seen_at
 * @property array<string, int>|null $leases expiry timestamp by browser tab
 * @property Carbon|null $online_until
 * @property Carbon|null $delivered_at
 *
 * @mixin \Eloquent
 */
class Presence extends Model
{
    use HasOwner;

    #[\Override]
    protected $fillable = ['owner_type', 'owner_id', 'visibility', 'last_seen_at', 'leases', 'online_until', 'delivered_at'];

    #[\Override]
    protected $attributes = ['visibility' => 'everybody'];

    #[\Override]
    protected $casts = [
        'visibility' => LastSeenVisibility::class,
        'last_seen_at' => 'datetime',
        'leases' => 'array',
        'online_until' => 'datetime',
        'delivered_at' => 'datetime',
    ];

    public function __construct(array $attributes = [])
    {
        $this->table = Wirechat::formatTableName('presences');

        parent::__construct($attributes);
    }

    public function isOnline(): bool
    {
        return $this->online_until !== null && $this->online_until->isFuture();
    }
}
