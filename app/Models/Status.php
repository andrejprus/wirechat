<?php

namespace Wirechat\Wirechat\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Wirechat\Wirechat\Facades\Wirechat;

/**
 * A short line a person shows beside their name for a while.
 *
 * @property string $owner_type
 * @property int|string $owner_id
 * @property string $text
 * @property string|null $emoji
 * @property Carbon|null $expires_at
 */
class Status extends Model
{
    protected $fillable = ['owner_type', 'owner_id', 'text', 'emoji', 'expires_at'];

    protected $casts = ['text' => 'encrypted', 'expires_at' => 'datetime'];

    public function getTable(): string
    {
        return Wirechat::formatTableName('statuses');
    }
}
