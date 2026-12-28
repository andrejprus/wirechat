<?php

namespace App\Admin;

use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property int $user_id
 * @property string $list
 * @property string $name
 * @property array<string, mixed> $state
 */
class SavedView extends Model
{
    #[\Override]
    protected $table = 'admin_saved_views';

    #[\Override]
    protected $guarded = [];

    #[\Override]
    protected $casts = ['state' => 'array'];
}
