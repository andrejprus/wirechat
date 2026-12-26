<?php

use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Schema;
use Wirechat\Wirechat\Tests\Performance\Schema\Fixture;

require dirname(__DIR__, 3).'/vendor/autoload.php';

// Run every case on an independent empty connection. No published application
// migrations or host indexes are opened by this script.
$targets = [
    '2026_12_26_000002' => [
        'participants_active_idx' => ['participants', ['conversation_id', 'exited_at', 'id']],
        'join_requests_page_idx' => ['join_requests', ['joinable_id', 'joinable_type', 'status', 'created_at', 'id']],
    ],
    '000002' => [
        'groups_conv_idx' => ['groups', ['conversation_id']],
        'participants_morph_idx' => ['participants', ['participantable_id', 'participantable_type']],
        'messages_conv_date_idx' => ['messages', ['conversation_id', 'created_at', 'id']],
        'messages_reply_idx' => ['messages', ['reply_id']],
    ],
    '000003' => [
        'actions_target_type_idx' => ['actions', ['actionable_id', 'actionable_type', 'type']],
        'messages_participant_idx' => ['messages', ['participant_id']],
        'reactions_participant_idx' => ['message_reactions', ['participant_id']],
    ],
];
$cases = [
    'absent', 'other_name', 'same_name', 'same_name_unique', 'same_name_other_columns',
    'conflict_plus_equivalent', 'same_name_other_table', 'partial_other_name', 'replacement_after_up',
];

function probeOwnership(string $migration, string $table, string $name, array $columns, string $case): array
{
    $fixture = new Fixture;
    $db = $fixture->db;
    $files = glob($fixture->path.'/*.php');
    $file = soleMigration($files, $migration);
    $fixture->migrator->run(array_filter($files, fn ($path) => $path < $file));
    $table = 'wirechat_'.$table;
    $name = 'wirechat_'.$name;
    $columns = implode(', ', $columns);

    // Names and column lists above are fixed fixture constants.
    $definitions = match ($case) {
        'other_name' => ["create index host_lookup on $table ($columns)"],
        'same_name' => ["create index $name on $table ($columns)"],
        'same_name_unique' => ["create unique index $name on $table ($columns)"],
        'same_name_other_columns' => ["create index $name on $table (id)"],
        'conflict_plus_equivalent' => ["create index $name on $table (id)", "create index host_lookup on $table ($columns)"],
        'same_name_other_table' => ["create index $name on wirechat_conversations (id)"],
        'partial_other_name' => ["create index host_lookup on $table ($columns) where id < 10"],
        default => [],
    };
    foreach ($definitions as $ddl) {
        $db->statement($ddl);
    }
    $inspect = fn () => $db->table('sqlite_schema')->where('type', 'index')->whereNotNull('sql')->orderBy('name')->pluck('sql', 'name')->all();
    $before = $inspect();
    $exception = null;
    try {
        $fixture->migrator->run([$file]);
    } catch (LogicException $error) {
        Fixture::check(str_contains($error->getMessage(), $name), 'Unexpected collision');
        $exception = 'conflict detected before DDL';
    } catch (QueryException $error) {
        if (! str_contains($error->getMessage(), 'already exists')) {
            throw $error;
        }
        $exception = 'index name already exists';
    }
    $afterUp = $inspect();
    $registered = in_array(basename($file, '.php'), $fixture->migrator->getRepository()->getRan(), true);
    Fixture::check($registered === ($exception === null), 'Migration log disagrees with up');
    $result = [
        'up' => $exception ?? (isset($afterUp[$name]) && ! isset($before[$name]) ? 'created' : 'skipped'),
        'new_indexes_on_failure' => $exception ? count(array_diff_key($afterUp, $before)) : null,
    ];
    if ($registered) {
        if ($case === 'replacement_after_up') {
            Schema::table($table, fn ($blueprint) => $blueprint->dropIndex($name));
            $db->statement("create index $name on $table (id)");
            $before[$name] = $inspect()[$name];
        }
        $rolledBack = $fixture->migrator->rollback([$file], ['step' => 1]);
        Fixture::check(count($rolledBack) === 1, 'Expected exactly one down');
    }
    $afterDown = $inspect();
    $result['down'] = ! $registered ? 'not run' : (array_diff_assoc($before, $afterDown) ? 'lost host index' : 'preserved');
    if ($registered && $case === 'absent') {
        Fixture::check($before === $afterDown, 'Did not restore clean schema');
        $result['down'] = 'removed package indexes';
    }
    if ($case === 'conflict_plus_equivalent') {
        Fixture::check(isset($afterDown['host_lookup']), 'Equivalent host lookup lost');
    }

    return array_filter($result, fn ($value) => $value !== null);
}

function soleMigration(array $files, string $id): string
{
    $stamp = strlen($id) === 6 ? '2026_12_25_'.$id : $id;
    $matches = array_values(array_filter($files, fn ($path) => str_contains($path, $stamp.'_add_wirechat_')));
    Fixture::check(count($matches) === 1, 'Missing migration '.$id);

    return $matches[0];
}

$report = [];
foreach ($targets as $id => $indexes) {
    foreach ($indexes as $name => [$table, $columns]) {
        foreach ($cases as $case) {
            $report[$id][$name][$case] = probeOwnership($id, $table, $name, $columns, $case);
        }
    }
}
echo json_encode($report, JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR).PHP_EOL;
