<?php

/**
 * Audit evidence (Phase 01): synthetic seeding by bulk inserts.
 */

require_once __DIR__.'/BenchSupport.php';

use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Wirechat\Wirechat\Facades\Wirechat;

function benchUsers(int $count): array
{
    $rows = [];
    foreach (range(1, $count) as $i) {
        $rows[] = ['name' => "Bench User {$i}", 'email' => "bench{$i}@example.test", 'password' => 'x', 'email_verified_at' => '2026-01-01 00:00:00'];
    }
    foreach (array_chunk($rows, 500) as $chunk) {
        DB::table('users')->insert($chunk);
    }

    return DB::table('users')->orderBy('id')->pluck('id')->all();
}

/** A group of 10 with $history messages: 1 in 10 has an attachment, 1 in 10 is a reply. */
function benchSeedChat(int $history, int $perDay): array
{
    $users = benchUsers(10);
    $me = User::findOrFail($users[0]);
    $at = '2026-04-01 00:00:00';
    $conversationId = DB::table('wirechat_conversations')->insertGetId(['type' => 'group', 'created_at' => $at, 'updated_at' => now()->toDateTimeString()]);
    DB::table('wirechat_groups')->insert(['conversation_id' => $conversationId, 'name' => 'Bench group', 'type' => 'private', 'created_at' => $at, 'updated_at' => $at]);
    foreach ($users as $k => $user) {
        DB::table('wirechat_participants')->insert(['conversation_id' => $conversationId, 'participantable_id' => $user,
            'participantable_type' => $me->getMorphClass(), 'role' => $k === 0 ? 'owner' : 'participant', 'created_at' => $at, 'updated_at' => $at]);
    }
    $group = Wirechat::conversationModelClass()::findOrFail($conversationId);
    $participants = $group->participants()->orderBy('id')->pluck('id')->all();
    $start = Carbon::parse('2026-06-29 09:00:00')->subDays(intdiv($history - 1, $perDay));
    $type = Wirechat::messageModel()->getMorphClass();
    $previous = null;

    foreach (range(0, $history - 1) as $n) {
        $at = $start->copy()->addDays(intdiv($n, $perDay))->addMinutes($n % $perDay)->toDateTimeString();
        $previous = DB::table('wirechat_messages')->insertGetId([
            'conversation_id' => $group->id,
            'participant_id' => $participants[$n % 7],
            'reply_id' => $n % 10 === 5 ? $previous : null,
            'body' => $n % 10 === 3 ? null : "Synthetic message {$n} with a little ordinary text",
            'type' => $n % 10 === 3 ? 'attachment' : 'text',
            'created_at' => $at,
            'updated_at' => $at,
        ]);
        if ($n % 10 === 3) {
            DB::table('wirechat_attachments')->insert([
                'attachable_id' => $previous, 'attachable_type' => $type,
                'file_path' => "attachments/bench-{$n}.txt", 'file_name' => "bench-{$n}.txt",
                'original_name' => "bench-{$n}.txt", 'mime_type' => 'text/plain',
                'url' => "/storage/attachments/bench-{$n}.txt", 'created_at' => $at, 'updated_at' => $at,
            ]);
        }
    }
    DB::table('wirechat_participants')->update(['conversation_read_at' => '2026-06-30 00:00:00']);

    return ['me' => $me, 'conversation' => $group, 'other' => $participants[1]];
}

/** $count conversations of one user (every 5th a group of 3), 5 messages each. */
function benchSeedChats(int $count): array
{
    $users = benchUsers($count + 2);
    $me = User::findOrFail($users[0]);
    $userType = $me->getMorphClass();
    $base = Carbon::parse('2026-05-01 00:00:00');

    foreach (range(1, $count) as $i) {
        $isGroup = $i % 5 === 0;
        $at = $base->copy()->addMinutes($i * 10)->toDateTimeString();
        $id = DB::table('wirechat_conversations')->insertGetId(['type' => $isGroup ? 'group' : 'private', 'created_at' => $at, 'updated_at' => $at]);
        if ($isGroup) {
            DB::table('wirechat_groups')->insert(['conversation_id' => $id, 'name' => "Group {$i}", 'type' => 'private', 'created_at' => $at, 'updated_at' => $at]);
        }
        $members = $isGroup ? [$users[0], $users[$i], $users[$i + 1]] : [$users[0], $users[$i]];
        $pids = [];
        foreach ($members as $k => $user) {
            $pids[] = DB::table('wirechat_participants')->insertGetId(['conversation_id' => $id, 'participantable_id' => $user,
                'participantable_type' => $userType, 'role' => $k === 0 && $isGroup ? 'owner' : 'participant', 'created_at' => $at, 'updated_at' => $at]);
        }
        foreach (range(1, 5) as $n) {
            DB::table('wirechat_messages')->insert(['conversation_id' => $id, 'participant_id' => $pids[$n % count($pids)],
                'body' => "Synthetic message {$n}", 'type' => 'text', 'created_at' => $at, 'updated_at' => $at]);
        }
    }

    return ['me' => $me];
}

function benchInsert(int $conversation, int $participant): int
{
    return DB::table('wirechat_messages')->insertGetId(['conversation_id' => $conversation, 'participant_id' => $participant,
        'body' => 'Synthetic incoming', 'type' => 'text', 'created_at' => now()->toDateTimeString(), 'updated_at' => now()->toDateTimeString()]);
}
