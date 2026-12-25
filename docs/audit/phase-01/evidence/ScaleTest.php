<?php

/**
 * Audit evidence (Phase 01): SQL time against history size and actions-table size,
 * with and without ANALYZE and with disposable candidate indexes (created in the
 * in-memory database only). Median of 3 runs, loaded machine. Writes scale.json.
 *   AUDIT_OUT=<dir> vendor/bin/pest tests/Audit/ScaleTest.php
 */

require_once __DIR__.'/QueryAuditCase.php';

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Wirechat\Wirechat\Facades\Wirechat;
use Wirechat\Wirechat\Livewire\Chat\Chat;
use Wirechat\Wirechat\Livewire\Chats\Chats;

uses(QueryAuditCase::class);

function sqlMs(Closure $act): array
{
    $ms = [];
    $slowest = [0, ''];
    DB::listen(function ($q) use (&$ms, &$slowest) {
        $ms[] = $q->time;
        if ($q->time > $slowest[0]) {
            $slowest = [$q->time, $q->sql];
        }
    });
    $totals = [];
    foreach (range(1, 3) as $i) {
        cache()->flush();
        $ms = [];
        $act();
        $totals[] = array_sum($ms);
    }
    sort($totals);
    $sql = $slowest[1];
    $kind = str_contains($sql, 'latestOfMany') ? 'lastMessage (latestOfMany)' : (str_contains($sql, 'unread_messages') ? 'chat list rows + unread' : (str_starts_with($sql, 'select count(*) as "aggregate" from "wirechat_messages"') ? 'message count' : substr($sql, 0, 60)));

    return ['sql_ms' => round($totals[1], 1), 'slowest' => $kind, 'slowest_ms' => round($slowest[0], 1)];
}

it('measures scale', function (int $history, int $otherDeletes) {
    Storage::fake(Wirechat::storage()->disk());
    $d = aseed(chats: 10, members: 3, messages: 1, past: 0);
    $me = $d['me'];
    $p = $d['private'];
    $ids = $p->participants()->pluck('id')->all();
    $rows = [];
    foreach (range(1, $history) as $i) {
        $rows[] = ['conversation_id' => $p->id, 'participant_id' => $ids[$i % 2], 'body' => "h$i", 'type' => 'text',
            'created_at' => date('Y-m-d H:i:s', strtotime('2026-03-01') + $i), 'updated_at' => '2026-03-01 00:00:00'];
        if (count($rows) === 500 || $i === $history) {
            DB::table('wirechat_messages')->insert($rows);
            $rows = [];
        }
    }
    // "Delete for me" rows written by other people about other (unrelated) messages.
    foreach (array_chunk(range(1, $otherDeletes), 500) as $chunk) {
        if ($otherDeletes === 0) {
            break;
        }
        DB::table('wirechat_actions')->insert(array_map(fn ($i) => ['actionable_id' => 10_000_000 + $i, 'actionable_type' => Wirechat::messageModel()->getMorphClass(),
            'actor_id' => 10_000_000 + $i, 'actor_type' => Wirechat::participantModel()->getMorphClass(), 'type' => 'delete'], $chunk));
    }
    $p->forceFill(['updated_at' => now()])->saveQuietly();
    // Everything is read: the unread subquery has to look at the whole history.
    DB::table('wirechat_participants')->update(['conversation_read_at' => '2027-01-01 00:00:00']);
    test()->actingAs(User::findOrFail($me->id));

    $ops = [
        'chat list open' => fn () => Livewire::test(Chats::class),
        'chat open' => fn () => Livewire::test(Chat::class, ['conversation' => $p->id]),
        'total unread' => fn () => Wirechat::conversationModelClass()::getTotalUnreadCountFor(auth()->user()),
    ];
    $variants = [
        'baseline' => fn () => null,
        'analyze' => fn () => DB::statement('ANALYZE'),
        'actions(actionable_id,actionable_type,type) replaces actions(type)' => function () {
            DB::statement('DROP INDEX wirechat_actions_type_index');
            DB::statement('DELETE FROM sqlite_stat1');
            DB::statement('ANALYZE sqlite_schema');
            DB::statement('CREATE INDEX audit_actions_target_type ON wirechat_actions (actionable_id, actionable_type, type)');
        },
    ];
    $out = [];
    foreach ($variants as $variant => $prepare) {
        $prepare();
        foreach ($ops as $op => $act) {
            $out[$variant][$op] = sqlMs($act);
        }
    }

    // Deleting one participant row: messages.participant_id has no index.
    $victim = Wirechat::participantModelClass()::where('conversation_id', '!=', $p->id)->firstOrFail();
    $time = function (int $id): float {
        DB::beginTransaction();
        $t = hrtime(true);
        DB::table('wirechat_participants')->where('id', $id)->delete();
        $ms = (hrtime(true) - $t) / 1e6;
        DB::rollBack();

        return round($ms, 2);
    };
    $out['participant_delete_ms'] = ['baseline' => $time($victim->id)];
    DB::statement('CREATE INDEX audit_messages_participant ON wirechat_messages (participant_id)');
    DB::statement('CREATE INDEX audit_reactions_participant ON wirechat_message_reactions (participant_id)');
    $out['participant_delete_ms']['with participant_id indexes'] = $time($victim->id);

    $file = getenv('AUDIT_OUT').'/scale.json';
    $all = is_file($file) ? json_decode(file_get_contents($file), true) : [];
    $all["history=$history,other_delete_actions=$otherDeletes"] = $out;
    file_put_contents($file, json_encode($all, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES)."\n");
    expect($out)->not->toBeEmpty();
})->with([[100, 0], [1000, 0], [10000, 0], [100, 10000], [1000, 10000]]);
