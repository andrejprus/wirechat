<?php

namespace Wirechat\Wirechat\Queries;

use Closure;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Query\Builder as Query;
use Wirechat\Wirechat\Enums\ConversationType;
use Wirechat\Wirechat\Facades\Wirechat;
use Wirechat\Wirechat\Models\Conversation;
use Wirechat\Wirechat\Models\MessageRequest;
use Wirechat\Wirechat\Models\Participant;
use Wirechat\Wirechat\Services\SecretChats;

/** Active memberships establish a chat. Only creation can also reuse a pending request. */
final class ConversationPair
{
    // Keep probes bounded even for accounts with many thousands of chats.
    private const int PROBE_SIZE = 64;

    public static function exists(Model $actor, Model $peer): bool
    {
        $self = $actor->getMorphClass() === $peer->getMorphClass()
            && (string) $actor->getKey() === (string) $peer->getKey();

        $chats = self::matching(
            Wirechat::conversationModelClass()::query(),
            fn ($query) => $query->whereParticipantable($actor),
            $self ? null : fn ($query) => $query->whereParticipantable($peer),
        );
        app(SecretChats::class)->exclude($chats, $chats->getModel()->getQualifiedKeyName());

        return $chats->exists();
    }

    public static function existingSelf(string $type, string $id): ?Conversation
    {
        $chats = self::matching(
            Wirechat::conversationModelClass()::withoutGlobalScopes(),
            self::member($type, $id),
        );

        return self::firstMatch($chats);
    }

    public static function existingPrivate(string $type, string $id, string $peerType, string $peerId): ?Conversation
    {
        $chats = self::matching(
            Wirechat::conversationModelClass()::withoutGlobalScopes(),
            self::member($type, $id),
            self::member($peerType, $peerId),
            [
                self::direction($type, $id, $peerType, $peerId),
                self::direction($peerType, $peerId, $type, $id),
            ],
        );

        // A secret chat is never the ordinary one, and nothing turns one into the other.
        app(SecretChats::class)->exclude($chats, $chats->getModel()->getQualifiedKeyName());

        return self::firstMatch($chats->latest('updated_at'));
    }

    /** @param  Builder<Conversation>  $chats */
    private static function firstMatch(Builder $chats): ?Conversation
    {
        $model = $chats->getModel();
        if ($model::class === Conversation::class && $model->getKeyType() === 'string') {
            // The package UUID table has a rowid. Match the old type-index
            // traversal on ties, even when imported UUIDs sort in reverse.
            $chats->orderBy($model->qualifyColumn('rowid'));
        }

        return $chats->first();
    }

    private static function member(string $type, string $id): Closure
    {
        return static fn ($query) => $query->where('participantable_type', $type)->where('participantable_id', $id);
    }

    private static function direction(string $fromType, string $fromId, string $toType, string $toId): Closure
    {
        return static fn ($query) => $query->where('sender_type', $fromType)->where('sender_id', $fromId)
            ->where('recipient_type', $toType)->where('recipient_id', $toId);
    }

    /**
     * @param  Builder<Conversation>  $chats
     * @param  array{}|array{Closure, Closure}  $directions
     * @return Builder<Conversation>
     */
    private static function matching(Builder $chats, Closure $first, ?Closure $second = null, array $directions = []): Builder
    {
        $model = $chats->getModel();
        $type = $second ? ConversationType::PRIVATE : ConversationType::SELF;
        $column = $model->qualifyColumn('type');

        // A host can constrain a relation or add columns in a scope. Keep its
        // relationship queries intact instead of assuming a single ID column.
        if ($model::class !== Conversation::class || $model->getGlobalScopes() !== []
            || Wirechat::participantModelClass() !== Participant::class
            || ! (new Participant)->usesStandardMembershipScopes()
            || ($directions && (Wirechat::messageRequestModelClass() !== MessageRequest::class
                || (new MessageRequest)->getGlobalScopes() !== []))) {
            return $chats->where($column, $type)->where(function ($pair) use ($first, $second, $directions) {
                $pair->whereHas('participants', $first);
                if ($second) {
                    $pair->whereHas('participants', $second);
                }
                if ($directions) {
                    $pair->orWhereHas('messageRequests', fn ($query) => $query->pending()
                        ->where(fn ($query) => $query->where($directions[0])->orWhere($directions[1])));
                }
            });
        }

        // Start at the morph index and intersect the two active memberships
        // before looking up rooms. The reverse request has its own index seek.
        $keys = Participant::query()->select('conversation_id')->where($first)->toBase();
        if ($second) {
            $peer = Participant::query()->select('conversation_id')->where($second)->toBase();
            $keys = self::sharedKeys($keys, $peer);
        } else {
            $keys = self::selfKeys($keys, $model);
        }
        foreach ($directions as $direction) {
            $keys->unionAll(MessageRequest::query()->select('conversation_id')->pending()->where($direction)->toBase());
        }

        // IN preserves one row per chat even if both sources match it.
        $chats->whereIn($model->getQualifiedKeyName(), $keys);
        if ($model->getKeyType() === 'string') {
            // Without planner statistics SQLite otherwise reads every room of
            // this type. A UUID has a separate index from the integer rowid.
            $wrapped = $chats->getQuery()->getGrammar()->wrap($column);

            return $chats->whereRaw("likely($wrapped = ?)", [$type->value]);
        }

        return $chats->where($column, $type);
    }

    /**
     * Look up the second membership using its unique conversation and actor
     * key. Let a large recipient start from the sender's memberships. The
     * probe only chooses the direction, never limits the matching rooms.
     */
    private static function sharedKeys(Query $sender, Query $recipient): Query
    {
        $large = (clone $recipient)->offset(self::PROBE_SIZE)->limit(1);
        $one = $sender->newQuery()->selectRaw('1');

        return self::intersect($recipient, $sender, (clone $one)->whereNotExists($large))
            ->unionAll(self::intersect($sender, $recipient, $one->whereExists($large)));
    }

    // SQLite keeps the left side of a CROSS JOIN first. An empty "chosen"
    // row set skips both membership reads for the inactive branch.
    private static function intersect(Query $first, Query $second, Query $when): Query
    {
        return $when->newQuery()->fromSub($when, 'chosen')
            ->crossJoinSub($first, 'candidate')->crossJoinSub($second, 'peer')
            ->whereColumn('candidate.conversation_id', 'peer.conversation_id')
            ->select('candidate.conversation_id');
    }

    /**
     * An account can have thousands of private chats and just one self chat.
     * In that case the type index can stop at the first matching self chat.
     */
    private static function selfKeys(Query $members, Conversation $chat): Query
    {
        $typed = $members->newQuery()->from($chat->getTable())->select('id')->where('type', ConversationType::SELF);
        $manyChats = (clone $members)->offset(self::PROBE_SIZE)->limit(1);
        $manyNotes = (clone $typed)->offset(self::PROBE_SIZE)->limit(1);
        $one = $members->newQuery()->selectRaw('1');
        $byMember = self::whenChosen($members, (clone $one)->whereExists($manyNotes)->whereNotExists($manyChats));
        $byType = self::whenChosen($typed, $one->whereNotExists($manyNotes)->orWhereExists($manyChats))
            ->whereExists($members->whereColumn('conversation_id', $chat->getQualifiedKeyName()))
            ->orderBy($chat->qualifyColumn('rowid'))->limit(1);

        return $byMember->unionAll($members->newQuery()->fromSub($byType, 'notes')->select('id'));
    }

    /**
     * The left input has zero or one row. SQLite skips this membership scan
     * completely when the other direction was selected.
     */
    private static function whenChosen(Query $start, Query $when): Query
    {
        return (clone $start)->fromSub($when, 'chosen')->crossJoin($start->from);
    }
}
