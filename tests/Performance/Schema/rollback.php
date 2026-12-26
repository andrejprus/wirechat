<?php

use Illuminate\Database\Events\MigrationEnded;
use Illuminate\Database\Events\MigrationStarted;
use Illuminate\Database\Events\QueryExecuted;
use Wirechat\Wirechat\Tests\Performance\Schema\Fixture;

require dirname(__DIR__, 3).'/vendor/autoload.php';

$scenario = $argv[1] ?? 'full';
$rows = $argv[2] ?? '1000';
Fixture::check(in_array($scenario, [
    'full', 'reply-index', 'participant-index', 'step-1', 'step-2', 'step-3', 'step-4',
    'reply-analyzed', 'reply-mixed', 'partial-analyzed', 'partial-mixed',
], true), 'Invalid scenario');
Fixture::check(ctype_digit($rows) && $rows >= 1 && $rows <= 200000, 'Use 1 to 200000 messages');
$fixture = new Fixture;
$fixture->install();
$db = $fixture->db;
$fixture->seedMessages((int) $rows);
if (str_ends_with($scenario, '-mixed')) {
    $db->statement('update wirechat_messages set reply_id = id - 1 where id % 10 = 0');
}
if (str_starts_with($scenario, 'reply-')) {
    $db->statement('create index probe_keep_reply on wirechat_messages (reply_id)');
} elseif (str_starts_with($scenario, 'partial-')) {
    $db->statement('create index probe_known_replies on wirechat_messages (reply_id) where reply_id is not null');
} elseif ($scenario === 'participant-index') {
    $db->statement('create index probe_keep_participant on wirechat_messages (participant_id)');
}
if (str_ends_with($scenario, '-analyzed') || str_ends_with($scenario, '-mixed')) {
    $db->statement('analyze');
}

$steps = str_starts_with($scenario, 'step-') ? (int) substr($scenario, 5) : 0;
$rolledNames = array_slice(array_reverse($fixture->migrator->getRepository()->getRan()), 0, $steps);
$keepsReactions = ! array_any($rolledNames, fn ($name) => str_ends_with($name, '_create_wirechat_message_reactions_table'));
$result = [
    'scenario' => $scenario, 'messages' => (int) $rows, 'sqlite' => $db->scalar('select sqlite_version()'),
    'fk' => $db->scalar('pragma foreign_keys'), 'reply_count' => $db->table('wirechat_messages')->whereNotNull('reply_id')->count(),
];
if ($steps) {
    $db->table('wirechat_message_reactions')->insert(['message_id' => 1, 'participant_id' => 2, 'emoji' => 'x']);
    $result['reactions_before'] = $db->table('wirechat_message_reactions')->count();
}
Fixture::check($db->select('pragma foreign_key_check') === [], 'Initial foreign key check failed');
$events = app('events');
$events->listen(MigrationStarted::class, function ($event) use (&$result, $db) {
    if ($event->method !== 'down') {
        return;
    }
    $name = $event->name;
    fwrite(STDERR, 'down '.$name.PHP_EOL);
    if (str_ends_with($name, '_create_wirechat_messages_table')) {
        $result['indexes_at_drop'] = array_column($db->select("pragma index_list('wirechat_messages')"), 'name');
        $result['drop_plan'] = array_column($db->select('explain query plan drop table if exists wirechat_messages'), 'detail');
        fwrite(STDERR, json_encode($result['drop_plan']).PHP_EOL);
    }
});
$events->listen(MigrationEnded::class, function ($event) use (&$result) {
    if ($event->method === 'down') {
        $result['down_ms'][$event->name] = $event->duration;
    }
});
$db->beforeExecuting(function (string $sql) use ($db, &$result) {
    if ($sql === 'drop table if exists "wirechat_messages"') {
        $result['effective_drop_plan'] = array_column($db->select('explain query plan '.$sql), 'detail');
    }
});
$db->listen(function (QueryExecuted $query) use (&$result) {
    if (preg_match('/^(drop|alter|create index) /i', $query->sql)) {
        $result['ddl'][] = ['sql' => $query->sql, 'ms' => $query->time];
    }
});
$start = hrtime(true);
$rolledBack = $fixture->migrator->rollback([$fixture->path], ['step' => $steps]);
$result['total_ms'] = round((hrtime(true) - $start) / 1e6, 3);
Fixture::check(count($rolledBack) === ($steps ?: count(glob($fixture->path.'/*.php'))), 'Wrong migration count');
$result['remaining_tables'] = $db->getSchemaBuilder()->getTableListing(schemaQualified: false);
Fixture::check($db->select('pragma foreign_key_check') === [] && $db->scalar('pragma integrity_check') === 'ok', 'Integrity failure');
if ($steps) {
    Fixture::check($db->table('wirechat_messages')->count() === (int) $rows, 'Lost messages');
    Fixture::check($db->getSchemaBuilder()->hasTable('wirechat_message_reactions') === $keepsReactions, 'Unexpected reaction table state');
    $result['remaining_reactions'] = $keepsReactions ? $db->table('wirechat_message_reactions')->count() : null;
    $result['reapplied'] = count($fixture->migrator->run([$fixture->path]));
    $result['reactions_after_reinstall'] = $db->table('wirechat_message_reactions')->count();
    Fixture::check($result['reapplied'] === $steps && $result['reactions_after_reinstall'] === (int) $keepsReactions, 'Unexpected reinstallation state');
} else {
    Fixture::check($result['remaining_tables'] === ['migrations'], 'Package tables remain');
}
$result['integrity'] = 'ok';
echo json_encode($result, JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR).PHP_EOL;
