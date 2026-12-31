<?php

namespace Wirechat\Wirechat\Services;

use Carbon\CarbonInterface;
use Generator;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Lottery;
use Wirechat\Wirechat\Enums\MessageRequestStatus;
use Wirechat\Wirechat\Events\ReceiptsChanged;
use Wirechat\Wirechat\Facades\Wirechat;
use Wirechat\Wirechat\Models\Conversation;
use Wirechat\Wirechat\Models\Message;
use Wirechat\Wirechat\PanelRegistry;

/**
 * Sent, delivered and read, for the sender's own messages. A message counts as
 * delivered or read as soon as one other member got or saw it.
 */
class MessageReceipts
{
    public const SENT = 'sent';

    public const DELIVERED = 'delivered';

    public const READ = 'read';

    public function __construct(private readonly Presence $presence) {}

    /**
     * How far the others got in each of the viewer's conversations. For the
     * server only: the times belong to other people.
     *
     * @param  list<int|string>  $conversationIds
     * @param  array<int|string, ?Model>  $peers  The other person of the private chats among them, as loaded.
     * @return array<string, array{delivered: ?Carbon, read: ?Carbon}>
     */
    public function watermarks(Model|Authenticatable $viewer, array $conversationIds, array $peers = []): array
    {
        // Who blocks the viewer gives nothing away.
        foreach ($peers as $conversation => $peer) {
            if ($peer instanceof Model && $this->presence->blocks($peer, $viewer)) {
                $conversationIds = array_values(array_filter($conversationIds, fn ($id): bool => (string) $id !== (string) $conversation));
            }
        }

        if ($conversationIds === []) {
            return [];
        }

        $participants = Wirechat::participantModelClass();
        $mine = $participants::query()
            ->whereIn('conversation_id', $conversationIds)
            ->whereParticipantable($viewer)
            ->select('conversation_id');

        $model = Wirechat::participantModel();
        $table = $model->getTable();
        $presences = Wirechat::formatTableName('presences');
        $settings = Wirechat::settingModelTable();
        $requests = (new (Wirechat::messageRequestModelClass()))->getTable();

        // Read receipts turned off, or a request not accepted yet: no "read".
        $shared = "case when not exists (select 1 from {$settings} s where s.owner_type = {$table}.participantable_type"
            ." and s.owner_id = {$table}.participantable_id and json_extract(s.data, '$.read_receipts_enabled') = 0)"
            ." and not exists (select 1 from {$requests} r where r.conversation_id = {$table}.conversation_id"
            ." and r.recipient_type = {$table}.participantable_type and r.recipient_id = {$table}.participantable_id"
            ." and r.status = ?) then {$table}.conversation_read_at end";

        $rows = $participants::query()
            ->whereIn($table.'.conversation_id', $mine)
            ->withoutParticipantable($viewer)
            ->leftJoin($presences.' as seen', fn ($join) => $join
                ->on('seen.owner_type', '=', $table.'.participantable_type')
                ->on('seen.owner_id', '=', $table.'.participantable_id'))
            ->groupBy($table.'.conversation_id')
            ->toBase()
            ->select($table.'.conversation_id as conversation')
            ->selectRaw("max(seen.delivered_at) as delivered, max(seen.last_seen_at) as seen_at, max({$table}.conversation_read_at) as got")
            ->selectRaw("max({$shared}) as shared_read", [MessageRequestStatus::PENDING->value])
            ->get();

        $marks = [];

        foreach ($rows as $row) {
            $delivered = max($row->delivered, $row->seen_at, $row->got);
            $marks[(string) $row->conversation] = [
                'delivered' => $delivered === null ? null : $model->forceFill(['conversation_read_at' => $delivered])->conversation_read_at,
                'read' => $row->shared_read === null ? null : $model->forceFill(['conversation_read_at' => $row->shared_read])->conversation_read_at,
            ];
        }

        return $marks;
    }

    /**
     * The same for the browser: only the times of the viewer's own newest
     * messages that are covered.
     *
     * @param  list<int|string>  $conversationIds
     * @return array<string, array{delivered: ?int, read: ?int}>
     */
    public function covered(Model|Authenticatable $viewer, array $conversationIds): array
    {
        $marks = $this->watermarks($viewer, $conversationIds, $this->peers($viewer, $conversationIds));
        $covered = array_fill_keys(array_keys($marks), ['delivered' => null, 'read' => null]);

        if ($marks === []) {
            return [];
        }

        $mine = Wirechat::participantModelClass()::query()
            ->whereIn('conversation_id', array_keys($marks))
            ->whereParticipantable($viewer)
            ->pluck('id', 'conversation_id');

        foreach ([self::DELIVERED, self::READ] as $kind) {
            $reached = array_filter($marks, fn (array $mark): bool => $mark[$kind] !== null);

            if ($reached === []) {
                continue;
            }

            foreach ($this->newestCovered($reached, $mine, $kind) as $message) {
                if ($message->sent !== null) {
                    $covered[(string) $message->conversation_id][$kind] = Wirechat::messageModel()
                        ->forceFill(['created_at' => $message->sent])->created_at->getTimestamp();
                }
            }
        }

        return $covered;
    }

    /**
     * The viewer's newest message up to the mark in each chat, deleted ones
     * counting too. Each chat is its own short walk down the history index, as
     * the browser asks often and one grouped query would read every message.
     *
     * @param  array<int|string, array{delivered: ?Carbon, read: ?Carbon}>  $reached
     * @param  Collection<int|string, mixed>  $mine  The viewer's member ids by conversation.
     * @return Generator<object{conversation_id: mixed, sent: ?string}>
     */
    private function newestCovered(array $reached, Collection $mine, string $kind): Generator
    {
        $model = Wirechat::messageModel();
        $connection = $model->getConnection();
        $table = $connection->getQueryGrammar()->wrapTable($model->getTable());
        $one = "select ? as conversation_id, (select created_at from {$table}"
            .' where conversation_id = ? and participant_id = ? and created_at <= ?'
            .' order by created_at desc limit 1) as sent';

        // SQLite takes no more than 500 selects in one union.
        foreach (array_chunk($reached, 200, true) as $chunk) {
            $bindings = [];
            foreach ($chunk as $conversation => $mark) {
                array_push($bindings, $conversation, $conversation, $mine[$conversation] ?? 0, $mark[$kind]);
            }

            yield from $connection->select(implode(' union all ', array_fill(0, count($chunk), $one)), $bindings);
        }
    }

    /**
     * @param  list<int|string>  $conversationIds
     * @return array<int|string, ?Model>
     */
    private function peers(Model|Authenticatable $viewer, array $conversationIds): array
    {
        if ($conversationIds === []) {
            return [];
        }

        return Wirechat::participantModelClass()::query()
            ->whereIn('conversation_id', $conversationIds)
            ->withoutParticipantable($viewer)
            ->whereHas('conversation', fn ($query) => $query->withoutGlobalScopes()->privateChats())
            ->with('participantable')->get()
            ->mapWithKeys(fn ($member) => [$member->conversation_id => $member->participantable])->all();
    }

    /** Read times are offered for messages this recent. */
    public const READ_TIME_DAYS = 7;

    /** Groups larger than this have no list of who has seen a message. */
    public const SEEN_BY_MEMBERS = 100;

    /**
     * Keeps when a member's read mark moved past new messages. The time cannot
     * be found later, so it is recorded even where it is not shown.
     *
     * @param  Model  $participant  Whose mark moved, already saved.
     */
    public function record(Model $participant, ?CarbonInterface $before): void
    {
        $now = $participant->getAttribute('conversation_read_at');
        $conversation = $participant->getAttribute('conversation_id');

        if ($now === null) {
            return;
        }

        $reads = fn () => $participant->getConnection()->table(Wirechat::formatTableName('reads'));
        $new = Wirechat::messageModelClass()::withoutGlobalScopes()
            ->where('conversation_id', $conversation)
            ->fromOthers($participant->getKey())
            ->when($before !== null, fn ($query) => $query->where('created_at', '>=', $before))
            ->toBase();
        // A request that was not accepted yet gives no "read".
        $pending = (new (Wirechat::messageRequestModelClass()))->newQuery()
            ->where('conversation_id', $conversation)
            ->where('recipient_type', $participant->getAttribute('participantable_type'))
            ->where('recipient_id', $participant->getAttribute('participantable_id'))
            ->pending()
            ->toBase();

        // One statement, as reading a chat happens often.
        $reads()->insertUsing(['participant_id', 'after_at', 'read_at'], $participant->getConnection()->query()
            ->selectRaw('?, ?, ?', [
                $participant->getKey(),
                $before === null ? null : $participant->fromDateTime($before),
                $participant->fromDateTime($now),
            ])
            ->whereExists($new)
            ->whereNotExists($pending));

        // Nothing runs on a schedule here: old rows go now and then as new ones arrive.
        // A lottery, so that a test can hold it still.
        Lottery::odds(1, 50)->winner(fn () => $reads()->where('participant_id', $participant->getKey())->where('read_at', '<', now()->subDays(30))->delete())->choose();
    }

    /**
     * Who has seen the viewer's own message, as its menu says it. The message is one
     * of the chat that the viewer was checked to see. Nothing is said in a chat with
     * oneself, or in a group too large to list its readers.
     *
     * @return array{group: bool, readers: list<array{name: string, avatar: ?string, at: ?string}>}
     */
    public function seenBy(Conversation $conversation, Model|Authenticatable $viewer, Message $message): array
    {
        abort_unless($message->ownedBy($viewer), 403);

        $group = $conversation->isGroup();
        $result = ['group' => $group, 'readers' => []];

        if ($conversation->isSelfConversation()
            || ($group && $conversation->participants()->count() > self::SEEN_BY_MEMBERS)) {
            return $result;
        }

        foreach ($this->readers($viewer, $message) as ['member' => $member, 'at' => $at]) {
            $result['readers'][] = [
                'name' => (string) ($member->wirechat_name ?? __('wirechat::chat.labels.user')),
                'avatar' => $member->wirechat_avatar_url,
                'at' => $at?->toIso8601String(),
            ];
        }

        return $result;
    }

    /**
     * Who has seen one of the viewer's own messages, and when. Read receipts
     * work both ways: turned off on either side, that person is not listed.
     * The caller makes sure the viewer wrote the message and may see it.
     *
     * @return list<array{member: Model, at: ?Carbon}> at is null when the message
     *                                                 was read before times were kept.
     */
    public function readers(Model|Authenticatable $viewer, Model $message): array
    {
        $sent = $message->getAttribute('created_at');
        $conversation = $message->getAttribute('conversation_id');

        if ($sent === null || $sent->lt(now()->subDays(self::READ_TIME_DAYS)) || ! $this->sharesReads($viewer)) {
            return [];
        }

        $members = Wirechat::participantModelClass()::query()
            ->where('conversation_id', $conversation)
            ->withoutParticipantable($viewer)
            ->readSince($sent)
            ->with('participantable')
            ->limit(self::SEEN_BY_MEMBERS)
            ->get()
            ->filter(fn (Model $member): bool => ($person = $member->getRelation('participantable')) instanceof Model
                && $this->sharesReads($person) && ! $this->presence->blocks($person, $viewer));

        if ($members->isEmpty()) {
            return [];
        }

        $pending = (new (Wirechat::messageRequestModelClass()))->newQuery()
            ->where('conversation_id', $conversation)
            ->pending()
            ->get(['recipient_type', 'recipient_id'])
            ->map(fn (Model $request): string => $request->getAttribute('recipient_type').':'.$request->getAttribute('recipient_id'));

        $times = $message->getConnection()->table(Wirechat::formatTableName('reads'))
            ->whereIn('participant_id', $members->modelKeys())
            ->where('read_at', '>=', $sent)
            ->where(fn ($query) => $query->whereNull('after_at')->orWhere('after_at', '<=', $sent))
            ->groupBy('participant_id')
            ->selectRaw('participant_id, min(read_at) as read_at')
            ->pluck('read_at', 'participant_id');

        return $members
            ->reject(fn (Model $member): bool => $pending->contains($member->getAttribute('participantable_type').':'.$member->getAttribute('participantable_id')))
            ->map(fn (Model $member): array => [
                'member' => $member->getRelation('participantable'),
                'at' => isset($times[$member->getKey()])
                    ? Wirechat::messageModel()->forceFill(['created_at' => $times[$member->getKey()]])->created_at
                    : null,
            ])
            ->sortByDesc(fn (array $reader): int => $reader['at']?->getTimestamp() ?? 0)
            ->values()->all();
    }

    private function sharesReads(Model|Authenticatable $person): bool
    {
        return ! Wirechat::settingModelClass()::query()
            ->ownedBy($person)
            ->withReadReceiptsOff()
            ->exists();
    }

    /** @param  array{delivered: ?Carbon, read: ?Carbon}|null  $mark */
    public static function state(?array $mark, ?CarbonInterface $sent): string
    {
        return match (true) {
            $sent === null || $mark === null => self::SENT,
            $mark['read'] !== null && $mark['read']->gte($sent) => self::READ,
            $mark['delivered'] !== null && $mark['delivered']->gte($sent) => self::DELIVERED,
            default => self::SENT,
        };
    }

    /**
     * Tells who wrote to the reader since then, so that their ticks move now.
     * Without a panel that broadcasts, the next heartbeat brings them.
     */
    public function nudgeSenders(Model|Authenticatable $reader, ?CarbonInterface $since, int|string|null $conversationId = null): void
    {
        $panels = array_filter(app(PanelRegistry::class)->all(), fn ($panel): bool => $panel->hasPresence() && $panel->hasBroadcasting());

        if ($panels === []) {
            return;
        }

        // With receipts off, the moment of reading must not reach the writer either.
        if ($conversationId !== null && ! $this->sharesReads($reader)) {
            return;
        }

        $mine = Wirechat::participantModelClass()::query()
            ->whereParticipantable($reader)
            ->when($conversationId !== null, fn ($query) => $query->where('conversation_id', $conversationId));
        $floor = now()->subDay();
        $messages = (new (Wirechat::messageModelClass()))->getTable();
        $members = Wirechat::participantModel()->getTable();
        $people = Wirechat::messageModelClass()::withoutGlobalScopes()
            ->join($members.' as writer', 'writer.id', '=', $messages.'.participant_id')
            ->whereIn($messages.'.conversation_id', (clone $mine)->select('conversation_id'))
            ->where($messages.'.created_at', '>=', $since !== null && $since->gt($floor) ? $since : $floor)
            ->whereNotIn($messages.'.participant_id', $mine->select('id'))
            ->toBase()->select('writer.participantable_type as type', 'writer.participantable_id as id')
            ->distinct()->limit(200)->get()
            // A channel is named from the type and the key alone.
            ->map(function (object $writer): Model {
                $class = Relation::getMorphedModel($writer->type) ?? $writer->type;
                $person = new $class;

                return $person->forceFill([$person->getKeyName() => $writer->id]);
            });

        foreach (array_chunk($this->presence->channels($people), 100) as $channels) {
            broadcast(new ReceiptsChanged($channels));
        }
    }
}
