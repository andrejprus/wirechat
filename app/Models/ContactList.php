<?php

namespace Wirechat\Wirechat\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Wirechat\Wirechat\Facades\Wirechat;
use Wirechat\Wirechat\Models\Concerns\HasOwner;

/**
 * A personal list of people. Only its owner ever sees it.
 *
 * @property int $id
 * @property string $name
 * @property string $icon
 * @property string $colour
 * @property string|null $description
 * @property int $position
 * @property bool $shows_chip
 * @property bool $is_default
 * @property int|null $members_count
 */
class ContactList extends Model
{
    use HasOwner;

    #[\Override]
    protected $fillable = ['owner_type', 'owner_id', 'name', 'icon', 'colour', 'description', 'position', 'shows_chip', 'is_default'];

    #[\Override]
    protected $casts = ['name' => 'encrypted', 'description' => 'encrypted', 'position' => 'integer', 'shows_chip' => 'boolean', 'is_default' => 'boolean'];

    public function __construct(array $attributes = [])
    {
        $this->table = Wirechat::formatTableName('contact_lists');

        parent::__construct($attributes);
    }

    /** @return HasMany<ContactListMember, $this> */
    public function members(): HasMany
    {
        return $this->hasMany(ContactListMember::class);
    }
}
