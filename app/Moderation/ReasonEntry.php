<?php

namespace App\Moderation;

use Illuminate\Database\Eloquent\Model;

/** One code of the catalogue of reasons as a row of its list. Never saved. */
class ReasonEntry extends Model
{
    #[\Override]
    protected $table = 'reason_settings';

    #[\Override]
    protected $primaryKey = 'code';

    #[\Override]
    protected $keyType = 'string';

    #[\Override]
    public $incrementing = false;

    #[\Override]
    public $timestamps = false;
}
