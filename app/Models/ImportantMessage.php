<?php

namespace Wirechat\Wirechat\Models;

use Illuminate\Database\Eloquent\Model;
use Wirechat\Wirechat\Facades\Wirechat;

/**
 * A message a participant marked as important. Only that participant sees the mark.
 *
 * @property int $id
 * @property int $message_id
 * @property int $participant_id
 */
class ImportantMessage extends Model
{
    #[\Override]
    protected $fillable = ['message_id', 'participant_id'];

    public function __construct(array $attributes = [])
    {
        $this->table = Wirechat::formatTableName('important_messages');

        parent::__construct($attributes);
    }
}
