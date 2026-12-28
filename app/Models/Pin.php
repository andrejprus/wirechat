<?php

namespace Wirechat\Wirechat\Models;

use Illuminate\Database\Eloquent\Builder;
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

    /** Pins for everyone, and the participant's own. */
    public function scopeShownTo(Builder $query, int|string|null $participantId): void
    {
        $query->where(fn (Builder $query) => $query->whereNull('participant_id')->orWhere('participant_id', $participantId));
    }

    /** The participant's own pins, and those for everyone when allowed. */
    public function scopeRemovableBy(Builder $query, int|string $participantId, bool $forAll): void
    {
        $query->where(fn (Builder $query) => $query->where('participant_id', $participantId)
            ->when($forAll, fn (Builder $query) => $query->orWhereNull('participant_id')));
    }
}
