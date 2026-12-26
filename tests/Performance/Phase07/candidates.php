<?php

use Illuminate\Database\Schema\Blueprint;
use Wirechat\Wirechat\Facades\Wirechat;
use Wirechat\Wirechat\Models\Message;
use Wirechat\Wirechat\Models\Participant;
use Wirechat\Wirechat\Tests\Performance\Phase07\Experiment;
use Wirechat\Wirechat\Tests\Performance\Phase07\Workload;
use Wirechat\Wirechat\Tests\Performance\Schema\Fixture;
use Wirechat\Wirechat\Tests\Support\SchemaIntegrity;

require dirname(__DIR__, 3).'/vendor/autoload.php';

$n = (int) ($argv[1] ?? 10000);
Fixture::check(in_array($n, [100, 1000, 10000], true), 'Expected 100, 1000 or 10000 dialogs');
$run = new Experiment(new Fixture);
$db = $run->db;
$schema = $db->getSchemaBuilder();
Workload::seed($run, $n);
$queries = Workload::reads($run, $n);

$targets = [
    'P1' => ['participants', ['conversation_id', 'exited_at', 'id'], ['roster_active', 'roster_churn', 'count_active', 'count_churn', 'list_sparse', 'delete_exists_active']],
    'P2' => ['participants', ['participantable_id', 'participantable_type', 'exited_at', 'conversation_id'], ['membership', 'list_sparse', 'list_dense']],
    'P3' => ['participants', ['conversation_id', 'updated_at desc', 'id asc'], ['past_active', 'past_churn', 'roster_active']],
    'P4' => ['participants', ['conversation_id', 'role'], ['count_active', 'delete_exists_active']],
    'C1' => ['conversations', ['updated_at', 'created_at', 'id'], ['list_sparse', 'list_dense']],
    'J1' => ['join_requests', ['joinable_id', 'joinable_type', 'status', 'created_at', 'id'], ['pending_page', 'pending_one', 'pending_count']],
    'J2' => ['join_requests', ['requester_id', 'requester_type', 'status', 'joinable_id'], ['pending_one']],
    'I1' => ['invites', ['panel_id', 'token'], ['invite_tokens', 'invite_list']],
    'I2' => ['invites', ['inviteable_id', 'inviteable_type', 'panel_id', 'is_primary', 'id'], ['invite_list']],
    'A1' => ['actions', ['actionable_id', 'actionable_type', 'type', 'actor_id', 'actor_type'], ['action', 'last_visible', 'list_sparse']],
    'R1' => ['message_reactions', ['message_id', 'emoji'], ['reaction']],
];

if (($argv[2] ?? '') === 'concentrated') {
    // Keep the generated memberships. Concentrate activity from the large roster
    // on one post, leaving the viewer able to see it through the real scopes.
    $actions = Wirechat::actionModelTable();
    $reactions = Wirechat::messageReactionModelTable();
    $db->table($actions)->where('id', 1)->update(['type' => 'archive']);
    $run->insert($actions, $n, fn ($i) => [
        'actionable_id' => 1, 'actionable_type' => Message::class, 'type' => 'delete',
        'actor_id' => 2 * $n + $i, 'actor_type' => Participant::class,
    ]);
    $run->insert($reactions, $n, fn ($i) => [
        'message_id' => 1, 'participant_id' => 2 * $n + $i, 'emoji' => ['❤️', '👍', '😀'][$i % 3],
    ]);
    $db->table(Wirechat::inviteModelTable())->where('is_primary', false)->update(['inviteable_id' => 1]);
    $queries['visible_hot'] = Message::query()->whereKey(1)->limit(1);
    $queries['hot_reactions'] = $db->table($reactions)->where('message_id', 1)->orderBy('id');
    $queries['emoji_counts'] = $db->table($reactions)->where('message_id', 1)->groupBy('emoji')
        ->orderBy('emoji')->selectRaw('emoji, count(*) as aggregate');
    $queries['own_reaction'] = $db->table($reactions)->where('message_id', 1)->where('participant_id', 3 * $n)->limit(1);
    Fixture::check($queries['visible_hot']->exists() && $queries['hot_reactions']->count() === $n + 1, 'Unexpected concentrated data');
    Fixture::check(! array_filter((new SchemaIntegrity($db))->counts()), 'Inconsistent membership');
    $targets = array_intersect_key($targets, array_flip(['A1', 'I2', 'R1']));
    $targets['A1'][2] = ['visible_hot', 'last_visible', 'action'];
    $targets['R1'][2] = ['hot_reactions', 'emoji_counts', 'own_reaction'];
    $queries = array_intersect_key($queries, array_flip(array_merge(...array_column($targets, 2))));
}

$sample = function (array $names) use ($queries, $run) {
    return array_map(fn ($query) => $run->read($query, 7), array_intersect_key($queries, array_flip($names)));
};

$writes = function (string $logical) use ($run, $db, $n) {
    $table = Wirechat::formatTableName($logical);
    $bulk = match ($logical) {
        'participants' => 'insert into %s (conversation_id, role, participantable_id, participantable_type, updated_at) select conversation_id, role, participantable_id+100000, participantable_type, updated_at from %s where id <= ?',
        'join_requests' => 'insert into %s (joinable_id,joinable_type,requester_id,requester_type,status,created_at) select joinable_id,joinable_type,requester_id+100000,requester_type,status,created_at from %s where id <= ?',
        'conversations' => 'insert into %s (type,created_at,updated_at) select type,created_at,updated_at from %s where id <= ?',
        'invites' => "insert into %s (panel_id, inviteable_id,inviteable_type,token,is_primary) select panel_id,inviteable_id,inviteable_type,'trial-'||token,is_primary from %s where id <= ?",
        'actions' => 'insert into %s (actionable_id,actionable_type,actor_id,actor_type,type) select actionable_id,actionable_type,actor_id,actor_type,type from %s where id <= ?',
        'message_reactions' => 'insert into %s (message_id,participant_id,emoji) select message_id,participant_id+'.$n.',emoji from %s where id <= ?',
        default => throw new LogicException('No insert for '.$logical),
    };
    $updates = match ($logical) {
        'participants' => [
            'read' => ['conversation_read_at' => Workload::AT, 'updated_at' => Workload::AT],
            'exit' => ['exited_at' => Workload::AT, 'updated_at' => Workload::AT],
        ],
        'join_requests' => ['review' => ['status' => 'accepted', 'reviewed_at' => Workload::AT]],
        'conversations' => ['touch' => ['updated_at' => Workload::AT]],
        'invites' => ['use' => ['usages' => 1, 'last_used_at' => Workload::AT]],
        'actions' => ['archive' => ['type' => 'archive']],
        'message_reactions' => ['replace' => ['emoji' => '🌍']],
    };
    $count = min(500, $n);
    $identifier = $db->getQueryGrammar()->wrapTable($table);
    $results = ['insert' => $run->write(fn () => $db->affectingStatement(sprintf($bulk, $identifier, $identifier), [$count]))];
    foreach ($updates as $name => $values) {
        $results[$name] = $run->write(fn () => $db->table($table)->where('id', '<=', $count)->update($values));
    }

    return $results;
};

$output = ['sqlite' => $db->getServerVersion(), 'dialogs' => $n, 'no_statistics' => $sample(array_keys($queries))];
$db->statement('analyze');
$output['analyzed'] = $sample(array_keys($queries));
foreach ($targets as $id => [$logical, $columns, $names]) {
    $table = Wirechat::formatTableName($logical);
    $name = 'experiment_'.strtolower($id);
    $existing = $schema->getIndexes($table);
    $bytes = $run->allocatedBytes();
    $entry = [
        'table' => $table, 'columns' => $columns, 'name' => $name, 'rows' => $db->table($table)->count(),
        'overlaps' => array_column(array_filter($existing, fn ($index) => $index['columns'][0] === $columns[0]), 'name'),
        'before_bytes' => $bytes, 'before_reads' => $sample($names), 'before_writes' => $writes($logical),
    ];
    $db->beginTransaction();
    $start = hrtime(true);
    if ($id === 'P3') {
        $wrapped = $db->getQueryGrammar()->wrapTable($table);
        $db->statement("create index experiment_p3 on {$wrapped} (conversation_id, updated_at desc, id asc)");
    } else {
        $schema->table($table, fn (Blueprint $t) => $t->index($columns, $name));
    }
    $entry['build_ms'] = Experiment::ms($start);
    $entry['after_bytes'] = $run->allocatedBytes();
    $entry['build_no_statistics'] = $sample($names);
    $db->statement('analyze');
    $entry['after_reads'] = $sample($names);
    $entry['after_writes'] = $writes($logical);
    foreach ($names as $key) {
        foreach (['build_no_statistics', 'after_reads'] as $phase) {
            Fixture::check($entry['before_reads'][$key]['result_digest'] === $entry[$phase][$key]['result_digest'], "Changed rows for {$id} {$key}");
        }
    }
    $start = hrtime(true);
    $schema->table($table, fn (Blueprint $t) => $t->dropIndex($name));
    $entry['drop_ms'] = Experiment::ms($start);
    $db->rollBack();
    Fixture::check($schema->getIndexes($table) === $existing && $run->allocatedBytes() === $bytes, 'Leaked index');
    $output['trials'][$id] = $entry;
    fwrite(STDERR, "{$id} verified\n");
}
$run->checkSqlite();
$output['integrity'] = 'ok';
echo json_encode($output, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES)."\n";
