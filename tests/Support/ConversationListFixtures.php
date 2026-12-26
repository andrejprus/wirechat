<?php

namespace Wirechat\Wirechat\Tests\Support;

use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Wirechat\Wirechat\Enums\ConversationType;
use Wirechat\Wirechat\Enums\ParticipantRole;
use Wirechat\Wirechat\Facades\Wirechat;

/**
 * A conversation list with distinct dates, a short history per chat, some read
 * chats and some groups. Higher conversation ids are newer.
 */
final class ConversationListFixtures
{
    public const array SHAPE = [
        'messages_per_chat' => 10,
        'group_every' => 10,
        'group_members' => 5,
        'fully_read_every' => 2,
        'senders' => 'alternating viewer and peer, newest from peer',
        'updated_at' => 'one minute apart, higher id newer',
    ];

    public static function seed(User $me, int $total): void
    {
        PerformanceFixtures::guard();
        $type = $me->getMorphClass();
        $base = Carbon::parse('2026-06-30 11:00:00');
        $perChat = self::SHAPE['messages_per_chat'];
        $group = (new (Wirechat::groupModelClass()))->getTable();

        $tables = [
            'users' => $me->getTable(),
            'conversations' => Wirechat::conversationModelTable(),
            'groups' => $group,
            'participants' => Wirechat::participantModelTable(),
            'messages' => Wirechat::messageModelTable(),
        ];
        $rows = array_fill_keys(array_keys($tables), []);
        $flush = function () use (&$rows, $tables): void {
            foreach ($tables as $key => $table) {
                foreach (array_chunk($rows[$key], 100) as $batch) {
                    DB::table($table)->insert($batch);
                }
                $rows[$key] = [];
            }
        };

        $userId = $me->getKey();
        $participantId = 0;

        for ($id = 1; $id <= $total; $id++) {
            $at = $base->copy()->subMinutes($total - $id);
            $stamp = $at->toDateTimeString();
            $dates = ['created_at' => $stamp, 'updated_at' => $stamp];
            $isGroup = $id % self::SHAPE['group_every'] === 0;

            $rows['conversations'][] = ['id' => $id, 'type' => ($isGroup ? ConversationType::GROUP : ConversationType::PRIVATE)->value] + $dates;
            if ($isGroup) {
                $rows['groups'][] = ['conversation_id' => $id, 'name' => "Team t{$id}x"] + $dates;
            }

            $members = [$me->getKey()];
            foreach (range(1, $isGroup ? self::SHAPE['group_members'] - 1 : 1) as $n) {
                $userId++;
                $rows['users'][] = ['id' => $userId, 'name' => "Peer n{$id}x".($n > 1 ? "-{$n}" : ''), 'email' => "list{$userId}@example.test", 'password' => 'unused'];
                $members[] = $userId;
            }

            $mine = $participantId + 1;
            foreach ($members as $n => $memberId) {
                $participantId++;
                $read = $n === 0
                    ? ($id % self::SHAPE['fully_read_every'] === 0 ? $stamp : $at->copy()->subSeconds(5)->toDateTimeString())
                    : null;
                $rows['participants'][] = [
                    'id' => $participantId, 'conversation_id' => $id, 'participantable_id' => $memberId,
                    'participantable_type' => $type, 'conversation_read_at' => $read,
                    'role' => ($isGroup && $n === 0 ? ParticipantRole::OWNER : ParticipantRole::PARTICIPANT)->value,
                ] + $dates;
            }

            for ($i = $perChat - 1; $i >= 0; $i--) {
                $time = $at->copy()->subSeconds($i)->toDateTimeString();
                $rows['messages'][] = [
                    'conversation_id' => $id, 'participant_id' => $i % 2 === 0 ? $mine + 1 : $mine,
                    'body' => "Sample {$id} {$i}", 'created_at' => $time, 'updated_at' => $time,
                ];
            }

            if ($id % 100 === 0) {
                $flush();
            }
        }

        $flush();
    }

    /** A new message from a peer, as an incoming event leaves the database. */
    public static function incoming(User $me, int $conversationId): void
    {
        PerformanceFixtures::guard();
        $sender = DB::table(Wirechat::participantModelTable())
            ->where('conversation_id', $conversationId)
            ->where('participantable_id', '!=', $me->getKey())
            ->value('id');
        $stamp = '2026-06-30 11:30:00';

        DB::table(Wirechat::messageModelTable())->insert([
            'conversation_id' => $conversationId, 'participant_id' => $sender,
            'body' => 'Incoming', 'created_at' => $stamp, 'updated_at' => $stamp,
        ]);
        DB::table(Wirechat::conversationModelTable())->where('id', $conversationId)->update(['updated_at' => $stamp]);
    }
}
