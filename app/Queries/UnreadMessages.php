<?php

namespace Wirechat\Wirechat\Queries;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Wirechat\Wirechat\Facades\Wirechat;
use Wirechat\Wirechat\Models\Conversation;
use Wirechat\Wirechat\Models\Message;
use Wirechat\Wirechat\Models\Participant;

final readonly class UnreadMessages
{
    public function __construct(private Model|Authenticatable $reader) {}

    /**
     * Resolve the active marker now. Loaded participants may include historical
     * membership, omit the reader or predate a read from another session.
     * A separate scalar lets the history index start at the read timestamp.
     *
     * @return HasMany<Message, Conversation>|null
     */
    public function inConversation(Conversation $conversation): ?HasMany
    {
        if ($conversation::class === Conversation::class && Wirechat::participantModelClass() === Participant::class) {
            $row = $conversation->participants()->whereParticipantable($this->reader)->toBase()->first(['conversation_read_at']);
        } else {
            // Preserve a host participant resolver and its casts.
            $row = $conversation->withoutRelation('participants')->participant($this->reader);
        }

        // A missing participant and a participant who has never read differ.
        if (! $row) {
            return null;
        }

        $history = $conversation->messages();
        $history->whereIsNotOwnedBy($this->reader);
        if ($row->conversation_read_at !== null) {
            $history->where('created_at', '>', $row->conversation_read_at);
        }

        return $history;
    }

    /** @return Builder<Message> Fresh query for a list subquery or the total across all conversations. */
    public function forAggregate(): Builder
    {
        $messagesTable = Wirechat::messageModelTable();
        $markers = Wirechat::participantModelClass()::query()
            ->select('conversation_id', 'conversation_read_at')
            ->where('participantable_id', $this->reader->getKey())
            ->where('participantable_type', $this->reader->getMorphClass());

        return Wirechat::messageModelClass()::query()
            ->joinSub($markers, 'auth_participant', function ($join) use ($messagesTable) {
                $join->on('auth_participant.conversation_id', '=', $messagesTable.'.conversation_id');
            })
            ->whereIsNotOwnedBy($this->reader)
            ->where(function ($query) use ($messagesTable) {
                $query->whereNull('auth_participant.conversation_read_at')
                    ->orWhereColumn($messagesTable.'.created_at', '>', 'auth_participant.conversation_read_at');
            });
    }
}
