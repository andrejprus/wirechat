<?php

/**
 * Audit evidence (Phase 01): (a) which actions index SQLite picks when a composite
 * one is added beside the existing ones, without ANALYZE; (b) time to delete a
 * participant who wrote nothing, with 200 000 messages in the table, with and
 * without an index on messages.participant_id. Disposable in-memory database.
 * Writes index-choice.json.
 */

require_once __DIR__.'/QueryAuditCase.php';

use Illuminate\Support\Facades\DB;

uses(QueryAuditCase::class);

it('checks index choice and participant delete cost', function () {
    $sql = "explain query plan select * from wirechat_messages m where m.conversation_id = 1 and not exists (select * from wirechat_actions a where m.id = a.actionable_id and a.actionable_type = 'x' and a.type = 'delete')";
    $plan = fn () => array_map(fn ($r) => $r->detail, DB::select($sql));
    $out = ['existing_indexes' => $plan()];
    DB::statement('CREATE INDEX audit_actions_target_type ON wirechat_actions (actionable_id, actionable_type, type)');
    $out['composite_added_type_index_kept'] = $plan();

    DB::table('wirechat_conversations')->insert(['id' => 1, 'type' => 'group']);
    foreach ([1, 2] as $id) {
        DB::table('wirechat_participants')->insert(['id' => $id, 'conversation_id' => 1, 'role' => 'participant', 'participantable_id' => $id, 'participantable_type' => 'x']);
    }
    DB::statement("with recursive n(i) as (select 1 union all select i+1 from n where i < 200000) insert into wirechat_messages (conversation_id, participant_id, type, body) select 1, 1, 'text', 'x' from n");
    $time = function (): float {
        $ms = [];
        foreach (range(1, 5) as $i) {
            DB::beginTransaction();
            $t = hrtime(true);
            DB::table('wirechat_participants')->where('id', 2)->delete();
            $ms[] = (hrtime(true) - $t) / 1e6;
            DB::rollBack();
        }
        sort($ms);

        return round($ms[2], 2);
    };
    $out['delete_participant_ms_200k_messages'] = ['no_index' => $time()];
    DB::statement('CREATE INDEX audit_messages_participant ON wirechat_messages (participant_id)');
    DB::statement('CREATE INDEX audit_reactions_participant ON wirechat_message_reactions (participant_id)');
    $out['delete_participant_ms_200k_messages']['with_participant_id_index'] = $time();

    file_put_contents(getenv('AUDIT_OUT').'/index-choice.json', json_encode($out, JSON_PRETTY_PRINT)."\n");
    expect($out)->not->toBeEmpty();
});
