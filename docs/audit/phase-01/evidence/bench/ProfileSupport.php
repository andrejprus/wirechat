<?php

/**
 * Audit evidence (Phase 01): dataset profiles and their seeding.
 * The measured user is in min(conversations, 100) private chats; the rest belong
 * to other users. The newest chat of the measured user holds 10% of all messages.
 */

require_once __DIR__.'/SweepSupport.php';

use App\Models\User;
use Illuminate\Support\Facades\DB;

const PROFILES = [
    'XS' => [10, 100],
    'SMALL' => [100, 10_000],
    'MEDIUM' => [1_000, 100_000],
    'LARGE' => [10_000, 1_000_000],
    'XL' => [100_000, 10_000_000],
    // Many conversations, little history: separates table size from chat length.
    'WIDE' => [10_000, 20_000],
    // Control for WIDE: the same history of the newest chat, 100 conversations.
    'NARROW' => [100, 20_000],
];

function benchSeedProfile(int $conversations, int $messages): array
{
    $users = benchUsers($conversations + 2);
    $me = User::findOrFail($users[0]);
    $mine = min($conversations, 100);
    $pdo = DB::connection()->getPdo();
    $conversation = $pdo->prepare('insert into wirechat_conversations (type, created_at, updated_at) values (\'private\', ?, ?)');
    $participant = $pdo->prepare('insert into wirechat_participants (conversation_id, participantable_id, participantable_type, role, conversation_read_at, created_at, updated_at) values (?, ?, ?, \'participant\', \'2026-06-30 00:00:00\', ?, ?)');
    $message = $pdo->prepare('insert into wirechat_messages (conversation_id, participant_id, body, type, created_at, updated_at) values (?, ?, ?, \'text\', ?, ?)');
    $main = (int) ($messages / 10);
    $each = intdiv($messages - $main, $conversations);
    $base = strtotime('2026-03-01 00:00:00');
    $mainId = $smallId = null;

    foreach (range(1, $conversations) as $i) {
        $at = date('Y-m-d H:i:s', $base + $i * 60);
        $conversation->execute([$at, $at]);
        $id = (int) $pdo->lastInsertId();
        // Chats 1..$mine are the measured user's; chat $mine is the newest of them.
        [$a, $b] = $i <= $mine ? [$users[0], $users[$i]] : [$users[$i], $users[$i + 1]];
        $pids = [];
        foreach ([$a, $b] as $user) {
            $participant->execute([$id, $user, $me->getMorphClass(), $at, $at]);
            $pids[] = (int) $pdo->lastInsertId();
        }
        $count = $each + ($i === $mine ? $main : 0);
        foreach (range(1, $count) as $n) {
            // 50 messages a day, ending at the conversation's time.
            $created = date('Y-m-d H:i:s', $base + $i * 60 - intdiv($count - $n, 50) * 86400 - ($count - $n) % 50);
            $message->execute([$id, $pids[$n % 2], 'Synthetic message with a little ordinary text', $created, $created]);
        }
        $mainId = $i === $mine ? $id : $mainId;
        $smallId ??= $id;
    }

    return ['me' => $me, 'main' => $mainId, 'small' => $smallId, 'history' => $each + $main, 'mine' => $mine];
}
