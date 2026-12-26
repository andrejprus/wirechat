<?php

namespace Wirechat\Wirechat\Queries;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Query\Builder as Query;
use Wirechat\Wirechat\Facades\Wirechat;
use Wirechat\Wirechat\Models\Conversation;
use Wirechat\Wirechat\Models\Message;
use Wirechat\Wirechat\Models\Participant;
use Wirechat\Wirechat\Models\Scopes\WithoutRemovedMessages;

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

    /** @return Builder<Participant> */
    private function markers(): Builder
    {
        return Wirechat::participantModelClass()::query()
            ->where('participantable_id', $this->reader->getKey())
            ->where('participantable_type', $this->reader->getMorphClass());
    }

    /**
     * The unique membership identifies at most one active marker per conversation.
     * Branch there so a known timestamp bounds the history index before visibility
     * checks. Never-read members can also see messages with a NULL created_at.
     */
    public function forList(bool $indicator): Query
    {
        $messages = Wirechat::messageModelTable();
        $participants = Wirechat::participantModelTable();
        $marker = $participants.'.conversation_read_at';
        $history = Wirechat::messageModelClass()::query()
            ->whereIsNotOwnedBy($this->reader)
            ->whereColumn($messages.'.conversation_id', $participants.'.conversation_id');
        if ($indicator) {
            if (MessageHistory::readDriver($history->getModel()->getConnection()) === 'mysql') {
                // This key is constant for each marker. Keep MySQL's backward scan.
                $history->orderByDesc($messages.'.conversation_id');
            }
            $history->selectRaw('1')->orderByDesc($messages.'.created_at')->limit(1);
        } else {
            $history->selectRaw(MessageHistory::mysqlIndexHint($history).'count(*)');
        }

        // Freeze the same global scopes and their bindings for both branches.
        $all = $history->toBase();
        $tail = (clone $all)->whereColumn($messages.'.created_at', '>', $marker);
        $column = $all->getGrammar()->wrap($marker);
        $value = $this->markers()
            ->whereColumn($participants.'.conversation_id', Wirechat::conversationModelTable().'.id')
            ->selectRaw(
                'case when '.$column.' is null then ('.$all->toSql().') else ('.$tail->toSql().') end',
                [...$all->getBindings(), ...$tail->getBindings()]
            )->toBase();

        // A missing active membership returns NULL for the indicator and zero for the count.
        return $indicator ? $value : $value->newQuery()->selectRaw('coalesce(('.$value->toSql().'), 0)', $value->getBindings());
    }

    /** @return Builder<Message> The total spans all of the reader's conversations. */
    public function forTotal(): Builder
    {
        $query = $this->forAggregate();
        // On a fresh MariaDB import the nested OR can rescan every deletion
        // for every unread candidate. Preserve custom visibility and relations.
        if (MessageHistory::readDriver($query->getModel()->getConnection()) === 'mariadb'
            && (new MessageHistory(Wirechat::conversationModel()))->usesDefaultVisibility()) {
            $query->withGlobalScope(WithoutRemovedMessages::class, WithoutRemovedMessages::forTotal());
        }

        return $query;
    }

    /** @return Builder<Message> Fresh query for a list subquery or the total across all conversations. */
    public function forAggregate(): Builder
    {
        $messagesTable = Wirechat::messageModelTable();
        $markers = $this->markers()->select('conversation_id', 'conversation_read_at');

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
