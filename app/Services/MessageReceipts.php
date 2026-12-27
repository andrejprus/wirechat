<?php

namespace Wirechat\Wirechat\Services;

use Carbon\CarbonInterface;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\Carbon;
use Wirechat\Wirechat\Enums\MessageRequestStatus;
use Wirechat\Wirechat\Events\ReceiptsChanged;
use Wirechat\Wirechat\Facades\Wirechat;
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
            ->where('participantable_type', $viewer->getMorphClass())
            ->where('participantable_id', $viewer->getKey())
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
            ->where('participantable_type', $viewer->getMorphClass())
            ->where('participantable_id', $viewer->getKey())
            ->pluck('id', 'conversation_id');

        foreach ([self::DELIVERED, self::READ] as $kind) {
            $reached = array_filter($marks, fn (array $mark): bool => $mark[$kind] !== null);

            if ($reached === []) {
                continue;
            }

            $messages = Wirechat::messageModelClass()::withoutGlobalScopes()->where(function ($query) use ($reached, $mine, $kind) {
                foreach ($reached as $conversation => $mark) {
                    $query->orWhere(fn ($own) => $own->where('conversation_id', $conversation)
                        ->where('participant_id', $mine[$conversation] ?? 0)
                        ->where('created_at', '<=', $mark[$kind]));
                }
            })->groupBy('conversation_id')->toBase()->select('conversation_id')->selectRaw('max(created_at) as sent')->get();

            foreach ($messages as $message) {
                $covered[(string) $message->conversation_id][$kind] = Wirechat::messageModel()
                    ->forceFill(['created_at' => $message->sent])->created_at->getTimestamp();
            }
        }

        return $covered;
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
            ->whereHas('conversation', fn ($query) => $query->withoutGlobalScopes()->where('type', 'private'))
            ->with('participantable')->get()
            ->mapWithKeys(fn ($member) => [$member->conversation_id => $member->participantable])->all();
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

        $mine = Wirechat::participantModelClass()::query()
            ->where('participantable_type', $reader->getMorphClass())
            ->where('participantable_id', $reader->getKey())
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
