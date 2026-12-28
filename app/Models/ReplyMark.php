<?php

namespace Wirechat\Wirechat\Models;

use Illuminate\Database\Eloquent\Model;
use Wirechat\Wirechat\Facades\Wirechat;

/**
 * A message its author marked as needing a reply. Everyone in the chat sees the mark.
 *
 * @property int $id
 * @property int|string $conversation_id
 * @property int $message_id
 * @property int $participant_id
 */
class ReplyMark extends Model
{
    #[\Override]
    protected $fillable = ['conversation_id', 'message_id', 'participant_id'];

    public function __construct(array $attributes = [])
    {
        $this->table = Wirechat::formatTableName('reply_marks');

        parent::__construct($attributes);
    }
}
