<?php

namespace Wirechat\Wirechat\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Wirechat\Wirechat\Facades\Wirechat;

/**
 * An emoji a participant left on a message.
 *
 * @property int $id
 * @property int $message_id
 * @property int $participant_id
 * @property string $emoji
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Message|null $message
 * @property-read Participant|null $participant
 */
class MessageReaction extends Model
{
    #[\Override]
    protected $fillable = ['message_id', 'participant_id', 'emoji'];

    public function __construct(array $attributes = [])
    {
        $this->table = Wirechat::formatTableName('message_reactions');

        parent::__construct($attributes);
    }

    /** @return BelongsTo<Message, $this> */
    public function message(): BelongsTo
    {
        return $this->belongsTo(Wirechat::messageModelClass(), 'message_id');
    }

    /** @return BelongsTo<Participant, $this> */
    public function participant(): BelongsTo
    {
        return $this->belongsTo(Wirechat::participantModelClass(), 'participant_id');
    }
}
