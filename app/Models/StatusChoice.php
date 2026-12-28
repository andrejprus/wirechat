<?php

namespace Wirechat\Wirechat\Models;

use Illuminate\Database\Eloquent\Model;
use Wirechat\Wirechat\Facades\Wirechat;

/**
 * One quick choice of a person's status list: a status kept or lately used, or a ready one they removed.
 *
 * @property string $owner_type
 * @property int|string $owner_id
 * @property string $kind
 * @property string $fingerprint
 * @property string|null $text
 * @property string|null $emoji
 */
class StatusChoice extends Model
{
    protected $fillable = ['owner_type', 'owner_id', 'kind', 'fingerprint', 'text', 'emoji'];

    protected $casts = ['text' => 'encrypted'];

    public function getTable(): string
    {
        return Wirechat::formatTableName('status_choices');
    }
}
