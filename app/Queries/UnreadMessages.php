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
use Wirechat\Wirechat\Services\AgeRestrictions;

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
        return $row ? $this->since($conversation, $row->conversation_read_at) : null;
    }

    /**
     * The same from the reader's member row, for a caller that has just read
     * the rows of many conversations at once.
     *
     * @return HasMany<Message, Conversation>
     */
    public function after(Conversation $conversation, Participant $member): HasMany
    {
        // As stored: a cast and formatted date may lose a fraction of a second.
        return $this->since($conversation, $member->getRawOriginal('conversation_read_at'));
    }

    /** @return HasMany<Message, Conversation> */
    private function since(Conversation $conversation, mixed $readAt): HasMany
    {
        $history = $conversation->messages();
        $history->whereIsNotOwnedBy($this->reader)->notMembership();
        if ($readAt !== null) {
            $history->where('created_at', '>', $readAt);
        }

        return $history;
    }

    /** @return Builder<Participant> */
    private function markers(): Builder
    {
        $markers = Wirechat::participantModelClass()::query()
            ->whereParticipantable($this->reader);
        // A chat behind an age limit adds nothing to any count.
        $locked = app(AgeRestrictions::class)->lockedConversations($this->reader);

        return $locked === [] ? $markers : $markers->whereNotIn('conversation_id', $locked);
    }

    /**
     * The unique membership identifies at most one active marker per conversation.
     * Branch there so a known timestamp bounds the history index before visibility
     * checks. Never-read members can also see messages with a NULL created_at.
     *
     * @return array{string, list<mixed>}
     */
    private function projection(bool $indicator): array
    {
        $messages = Wirechat::messageModelTable();
        $participants = Wirechat::participantModelTable();
        $marker = $participants.'.conversation_read_at';
        $history = Wirechat::messageModelClass()::query()
            ->whereIsNotOwnedBy($this->reader)
            ->notMembership()
            ->whereColumn($messages.'.conversation_id', $participants.'.conversation_id');
        if ($indicator) {
            $history->selectRaw('1')->orderByDesc($messages.'.created_at')->limit(1);
        } else {
            $history->selectRaw('count(*)');
        }

        // Freeze the same global scopes and their bindings for both branches.
        $all = $history->toBase();
        $tail = (clone $all)->whereColumn($messages.'.created_at', '>', $marker);
        $column = $all->getGrammar()->wrap($marker);

        return [
            'case when '.$column.' is null then ('.$all->toSql().') else ('.$tail->toSql().') end',
            [...$all->getBindings(), ...$tail->getBindings()],
        ];
    }

    public function forList(bool $indicator): Query
    {
        $value = $this->markers()
            ->whereColumn(Wirechat::participantModelTable().'.conversation_id', Wirechat::conversationModelTable().'.id')
            ->selectRaw(...$this->projection($indicator))->toBase();

        // A missing active membership returns NULL for the indicator and zero for the count.
        return $indicator ? $value : $value->newQuery()->selectRaw('coalesce(('.$value->toSql().'), 0)', $value->getBindings());
    }

    /** Sum one indexed count per active membership in a single statement. */
    public function forTotalCount(): Query
    {
        [$count, $bindings] = $this->projection(indicator: false);

        $marked = $this->markers()->getQuery()->getGrammar()->wrap(Wirechat::participantModelTable().'.marked_unread_at');

        // SQLite's max() of two values: a marked chat counts as at least one.
        return $this->markers()->selectRaw('coalesce(sum(max(('.$count.'), '.$marked.' is not null)), 0) as aggregate', $bindings)->toBase();
    }

    /**
     * Chats marked as unread that no unread message already counts.
     *
     * @return Builder<Participant>
     */
    public function markedWithoutMessages(): Builder
    {
        return $this->markers()
            ->whereNotNull('marked_unread_at')
            ->whereNotIn('conversation_id', $this->forTotal()->select(Wirechat::messageModelTable().'.conversation_id'));
    }

    /** @return Builder<Message> The total spans all of the reader's conversations. */
    public function forTotal(): Builder
    {
        return $this->forAggregate();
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
            ->notMembership()
            ->where(function ($query) use ($messagesTable) {
                $query->whereNull('auth_participant.conversation_read_at')
                    ->orWhereColumn($messagesTable.'.created_at', '>', 'auth_participant.conversation_read_at');
            });
    }
}
