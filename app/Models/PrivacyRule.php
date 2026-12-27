<?php

namespace Wirechat\Wirechat\Models;

use Illuminate\Database\Eloquent\Model;
use Wirechat\Wirechat\Enums\LastSeenVisibility;
use Wirechat\Wirechat\Facades\Wirechat;

/**
 * Who one privacy setting of a person lets through.
 *
 * @property string $owner_type
 * @property int|string $owner_id
 * @property string $setting
 * @property LastSeenVisibility $audience
 *
 * @mixin \Eloquent
 */
class PrivacyRule extends Model
{
    #[\Override]
    protected $fillable = ['owner_type', 'owner_id', 'setting', 'audience'];

    #[\Override]
    protected $casts = ['audience' => LastSeenVisibility::class];

    public function __construct(array $attributes = [])
    {
        $this->table = Wirechat::formatTableName('privacy_rules');

        parent::__construct($attributes);
    }
}
