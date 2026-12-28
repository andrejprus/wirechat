<?php

namespace Wirechat\Wirechat\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Wirechat\Wirechat\Facades\Wirechat;

/**
 * One person in a list.
 *
 * @property int $id
 * @property int $contact_list_id
 * @property string $peer_type
 * @property int|string $peer_id
 * @property-read Model|null $peer
 */
class ContactListMember extends Model
{
    #[\Override]
    protected $fillable = ['contact_list_id', 'peer_type', 'peer_id'];

    public function __construct(array $attributes = [])
    {
        $this->table = Wirechat::formatTableName('contact_list_members');

        parent::__construct($attributes);
    }

    /** @return MorphTo<Model, $this> */
    public function peer(): MorphTo
    {
        return $this->morphTo();
    }
}
