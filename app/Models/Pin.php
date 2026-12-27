<?php

namespace Wirechat\Wirechat\Models;

use Illuminate\Database\Eloquent\Model;
use Wirechat\Wirechat\Facades\Wirechat;

/**
 * A pinned message: for everyone in the chat, or for one participant only.
 *
 * @property int $id
 * @property int|string $conversation_id
 * @property int $message_id
 * @property int|null $participant_id
 */
class Pin extends Model
{
    #[\Override]
    protected $fillable = ['conversation_id', 'message_id', 'participant_id'];

    public function __construct(array $attributes = [])
    {
        $this->table = Wirechat::formatTableName('pins');
        parent::__construct($attributes);
    }
}
