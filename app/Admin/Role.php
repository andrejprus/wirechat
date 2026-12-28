<?php

namespace App\Admin;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Lang;

/**
 * @property int $id
 * @property string|null $key
 * @property string $name
 * @property string|null $description
 * @property list<string> $abilities
 */
class Role extends Model
{
    #[\Override]
    protected $table = 'admin_roles';

    #[\Override]
    protected $guarded = [];

    #[\Override]
    protected $casts = ['abilities' => 'array'];

    /** A role the installation started with is named in the viewer's language. */
    public function label(): string
    {
        return $this->key !== null && Lang::has('account::roles.names.'.$this->key) ? __('account::roles.names.'.$this->key) : $this->name;
    }
}
