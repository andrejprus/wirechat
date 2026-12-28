<?php

namespace App\Moderation;

use Illuminate\Database\Eloquent\Model;

/**
 * @property string|null $notes
 * @property string|null $tags
 */
class AdminNote extends Model
{
    #[\Override]
    protected $primaryKey = 'user_id';

    #[\Override]
    public $incrementing = false;

    #[\Override]
    protected $guarded = [];

    #[\Override]
    protected $casts = ['notes' => 'encrypted', 'tags' => 'encrypted'];
}
