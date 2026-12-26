<?php

use Illuminate\Database\Connection;
use Illuminate\Database\QueryException;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Schema\Builder;
use Illuminate\Foundation\Application;
use Illuminate\Support\Str;
use Symfony\Component\Console\Tester\CommandTester;
use Wirechat\Wirechat\Console\Commands\UpgradeMorphColumns;
use Wirechat\Wirechat\Models\Conversation;
use Wirechat\Wirechat\Tests\Performance\Schema\ConversationProbe;
use Wirechat\Wirechat\Tests\Performance\Schema\Fixture;

require dirname(__DIR__, 3).'/vendor/autoload.php';

function inventory(Builder $schema, string $prefix): array
{
    $tables = $keys = $missing = [];
    foreach ($schema->getTableListing($schema->getCurrentSchemaName(), schemaQualified: false) as $table) {
        if (! str_starts_with($table, $prefix)) {
            continue;
        }
        $columns = [];
        foreach ($schema->getColumns($table) as $column) {
            $columns[$column['name']] = $column['type'].($column['nullable'] ? '?' : '');
        }
        $indexes = $schema->getIndexes($table);
        $tables[$table] = [
            'columns' => $columns,
            'primary' => array_find($indexes, fn ($index) => $index['primary'])['columns'],
            'indexes' => array_column(array_filter($indexes, fn ($index) => ! $index['primary']), 'columns', 'name'),
            'unique' => array_column(array_filter($indexes, fn ($index) => $index['unique'] && ! $index['primary']), 'name'),
        ];
        foreach ($schema->getForeignKeys($table) as $fk) {
            $key = $table.'.'.implode(',', $fk['columns']);
            $matches = array_filter($indexes, fn ($index) => array_slice($index['columns'], 0, count($fk['columns'])) === $fk['columns']);
            $keys[$key] = [
                'parent' => $fk['foreign_table'].'.'.implode(',', $fk['foreign_columns']),
                'delete' => $fk['on_delete'], 'update' => $fk['on_update'],
                'leading_indexes' => array_column($matches, 'name'),
            ];
            if (! $matches) {
                $missing[] = $key;
            }
        }
    }
    ksort($keys);
    sort($missing);

    return ['tables' => $tables, 'foreign_keys' => $keys, 'unindexed' => $missing];
}

/** Test one column per transaction so a PostgreSQL error cannot abort subsequent probes. */
function morphProbe(Connection $db, string $table, string $column, string $value): array
{
    $db->beginTransaction();
    try {
        $db->table($table)->where('id', 1)->update([$column => $value]);
        $stored = $db->table($table)->where('id', 1)->value($column);

        return ['result' => $stored === $value ? 'round_trip' : 'coerced'];
    } catch (QueryException $e) {
        return ['result' => 'rejected', 'sqlstate' => $e->errorInfo[0], 'driver_code' => $e->errorInfo[1]];
    } finally {
        $db->rollBack();
    }
}

function identityChecks(Connection $db, string $prefix, bool $uuid): array
{
    $id = $uuid ? (new Conversation)->newUniqueId() : 1;
    Fixture::check(! $uuid || Str::isUuid($id, 7), 'Expected a model-generated UUIDv7');
    $db->table($prefix.'conversations')->insert(['id' => $id, 'type' => 'group']);
    $db->table($prefix.'groups')->insert(['id' => 1, 'conversation_id' => $id]);
    $rows = [
        'participants' => ['conversation_id' => $id, 'participantable_id' => 11, 'participantable_type' => 'user', 'role' => 'participant'],
        'settings' => ['owner_id' => 11, 'owner_type' => 'user'],
        'message_requests' => ['conversation_id' => $id, 'sender_id' => 11, 'sender_type' => 'user', 'recipient_id' => 12, 'recipient_type' => 'admin', 'reviewed_by_id' => 12, 'reviewed_by_type' => 'admin'],
        'actions' => ['actionable_id' => 1, 'actionable_type' => 'conversation', 'actor_id' => 11, 'actor_type' => 'user', 'type' => 'delete'],
        'attachments' => ['attachable_id' => 1, 'attachable_type' => 'conversation', 'file_path' => 'x', 'file_name' => 'x', 'original_name' => 'x', 'url' => 'x', 'mime_type' => 'text/plain'],
        'invites' => ['panel_id' => 'test', 'inviteable_id' => 1, 'inviteable_type' => 'group', 'created_by_id' => 11, 'created_by_type' => 'user', 'token' => 'test'],
        'join_requests' => ['joinable_id' => 1, 'joinable_type' => 'group', 'requester_id' => 11, 'requester_type' => 'user', 'reviewed_by_id' => 12, 'reviewed_by_type' => 'admin'],
    ];
    $morphs = [];
    foreach ($rows as $name => $attributes) {
        $db->table($prefix.$name)->insert(['id' => 1] + $attributes);
        foreach ($attributes as $column => $value) {
            if (str_ends_with($column, '_id') && isset($attributes[substr($column, 0, -3).'_type'])) {
                $morphs[$name.'.'.$column] = morphProbe($db, $prefix.$name, $column, 'af124000-2f66-7ace-82bf-000000000001');
                Fixture::check((int) $db->table($prefix.$name)->value($column) === $value, 'Morph probe leaked changes');
            }
        }
    }

    $messages = $db->table($prefix.'messages');
    $messages->insert(['id' => 1, 'conversation_id' => $id, 'participant_id' => 1]);
    $messages->insert(['id' => 2, 'conversation_id' => $id, 'participant_id' => 1, 'reply_id' => 1]);
    $db->table($prefix.'message_reactions')->insert(['message_id' => 1, 'participant_id' => 1, 'emoji' => 'x']);
    foreach (['groups', 'participants', 'messages', 'message_requests'] as $name) {
        Fixture::check((string) $db->table($prefix.$name)->value('conversation_id') === (string) $id, 'Conversation key round trip: '.$name);
    }
    (clone $messages)->where('id', 1)->delete();
    Fixture::check((clone $messages)->where('id', 2)->whereNull('reply_id')->exists(), 'SET NULL on reply');
    Fixture::check($db->table($prefix.'message_reactions')->doesntExist(), 'CASCADE on reaction');
    $db->table($prefix.'conversations')->where('id', $id)->delete();
    Fixture::check($messages->doesntExist() && $db->table($prefix.'participants')->doesntExist(), 'CASCADE on conversation');
    Fixture::check($db->table($prefix.'message_requests')->whereNull('conversation_id')->exists(), 'SET NULL on message request');

    return [
        'conversation_round_trip' => true, 'fk_actions_checked' => true,
        'group_after_parent_delete' => $db->table($prefix.'groups')->exists(), 'morphs' => $morphs,
    ];
}

function onlineProbe(Connection $db, string $prefix): ?string
{
    if ($db->getDriverName() === 'sqlite') {
        return null;
    }
    $schema = $db->getSchemaBuilder();
    $table = $prefix.'groups';
    $postgres = $db->getDriverName() === 'pgsql';
    Fixture::check($db->transactionLevel() === 0, 'Concurrent builds must run outside a transaction');
    $sql = null;
    $db->listen(function ($event) use (&$sql) {
        if (str_contains($event->sql, 'probe_online') && ! str_contains($event->sql, 'drop')) {
            $sql = $event->sql;
        }
    });
    $schema->table($table, function (Blueprint $blueprint) use ($postgres) {
        $index = $blueprint->index('type', 'probe_online');
        $postgres ? $index->online() : $index->inplace()->lock('none');
    });
    Fixture::check($sql !== null && $schema->hasIndex($table, 'probe_online'), 'DDL probe failed');
    $schema->table($table, fn (Blueprint $blueprint) => $blueprint->dropIndex('probe_online'));

    return $sql;
}

/** Hold a write on the disposable groups table while another connection builds an index. */
function lockProbe(Connection $db, string $prefix): ?array
{
    if ($db->getDriverName() === 'sqlite') {
        return null;
    }
    $postgres = $db->getDriverName() === 'pgsql';
    $table = $prefix.'groups';
    $schema = $db->getSchemaBuilder();
    config(['database.connections.holder' => $db->getConfig()]);
    $holder = app('db')->connection('holder');
    Fixture::check($holder->getPdo() !== $db->getPdo() && $holder->getDatabaseName() === $db->getDatabaseName(), 'Expected a separate writer');
    $db->statement($postgres ? "set lock_timeout = '500ms'" : 'set session lock_wait_timeout = 1');
    $holder->beginTransaction();
    try {
        Fixture::check($holder->table($table)->where('id', 1)->update(['name' => 'busy']) === 1, 'Expected one active write');
        $start = hrtime(true);
        try {
            $schema->table($table, function (Blueprint $blueprint) use ($postgres) {
                $index = $blueprint->index('type', 'probe_wait');
                $postgres ? $index->online() : $index->inplace()->lock('none');
            });
            $result = ['outcome' => 'built'];
        } catch (QueryException $error) {
            if ($postgres ? $error->errorInfo[0] !== '55P03' : $error->errorInfo[1] !== 1205) {
                throw $error;
            }
            $result = ['outcome' => 'lock timeout', 'sqlstate' => $error->errorInfo[0], 'driver_code' => $error->errorInfo[1]];
        }
        $result['elapsed_ms'] = round((hrtime(true) - $start) / 1e6, 2);
    } finally {
        $holder->rollBack();
        $db->statement($postgres ? 'reset lock_timeout' : 'set session lock_wait_timeout = default');
    }
    $result['index_state'] = $postgres
        ? ($db->scalar("select case when indisvalid then 'valid' else 'invalid' end from pg_index where indexrelid = to_regclass('probe_wait')") ?? 'absent')
        : ($schema->hasIndex($table, 'probe_wait') ? 'present' : 'absent');
    if ($result['index_state'] !== 'absent') {
        $schema->table($table, fn (Blueprint $blueprint) => $blueprint->dropIndex('probe_wait'));
    }

    return $result;
}

/** Replay all three index migrations over host-created standalone indexes, not table constraints. */
function hostIndexes(Fixture $fixture, string $prefix, bool $unique): array
{
    $schema = $fixture->db->getSchemaBuilder();
    $steps = $fixture->migrator->rollback([$fixture->path], ['step' => 3]);
    Fixture::check(count($steps) === 3, 'Could not isolate index migrations');
    $indexes = [
        'participants_active_idx' => ['participants', 'conversation_id, exited_at, id'],
        'join_requests_page_idx' => ['join_requests', 'joinable_id, joinable_type, status, created_at, id'],
        'groups_conv_idx' => ['groups', 'conversation_id'],
        'actions_target_type_idx' => ['actions', 'actionable_id, actionable_type, type'],
    ];
    $kind = $unique ? 'unique index' : 'index';
    foreach ($indexes as $name => [$table, $columns]) {
        $fixture->db->statement("create $kind $prefix$name on $prefix$table ($columns)");
    }
    $fixture->install();
    foreach ($indexes as $name => [$table]) {
        Fixture::check($schema->hasIndex($prefix.$table, $prefix.$name, $unique ? 'unique' : null), 'Missing pre-existing index');
    }
    $fixture->migrator->rollback([$fixture->path], ['step' => 3]);
    $survived = [];
    foreach ($indexes as $name => [$table]) {
        $survived[$name] = $schema->hasIndex($prefix.$table, $prefix.$name);
    }

    Fixture::check(! in_array(false, $survived, true), 'Removed a host index');

    return ['kind' => $kind, 'survived_down' => $survived];
}

/** Use a clean installation for each mode, including the preview. */
function morphCommand(Fixture $fixture, string $prefix, bool $uuid, bool $preview): array
{
    $fixture->migrator->reset([$fixture->path]);
    $fixture->install();
    $schema = $fixture->db->getSchemaBuilder();
    $before = inventory($schema, $prefix);
    $command = new UpgradeMorphColumns;
    $command->setLaravel(app());
    $tester = new CommandTester($command);
    $status = $tester->execute($preview ? ['--dry-run' => true] : []);
    $after = inventory($schema, $prefix);
    $added = $changed = [];
    foreach ($after['tables'] as $name => $table) {
        $original = $before['tables'][$name];
        foreach (array_diff_key($table['indexes'], $original['indexes']) as $index => $columns) {
            $added[$index] = array_search($columns, $original['indexes'], true);
        }
        foreach (array_diff_assoc($table['columns'], $original['columns']) as $column => $type) {
            $changed[$name.'.'.$column] = $type;
        }
    }
    $identity = identityChecks($fixture->db, $prefix, $uuid);

    return [
        'exit' => $status, 'schema_unchanged' => $before === $after,
        'added_indexes_and_existing_equivalents' => $added, 'column_changes' => $changed,
        'uuid_round_trips' => array_keys(array_filter($identity['morphs'], fn ($trial) => $trial['result'] === 'round_trip')),
    ];
}

$variant = $argv[1] ?? 'integer';
Fixture::check(in_array($variant, ['integer', 'uuid'], true), 'Expected integer or uuid');
$uuid = $variant === 'uuid';
$prefix = $uuid ? 'probe_' : 'wirechat_';
$fixture = new Fixture($uuid, $prefix, array_slice($argv ?? [], 2));
$db = $fixture->db;
$schema = $db->getSchemaBuilder();
$files = glob($fixture->path.'/*.php');
$result = [
    'engine' => $db->getDriverName(), 'version' => $db->getPdo()->getAttribute(PDO::ATTR_SERVER_VERSION),
    'laravel' => Application::VERSION, 'php' => PHP_VERSION, 'prefix' => $prefix, 'uuid' => $uuid,
];
foreach (['000001', '000002', '000003'] as $stage) {
    $fixture->migrator->run(array_filter($files, fn ($file) => basename($file) < '2026_12_25_'.$stage.'_z'));
    $inventory = inventory($schema, $prefix);
    $result['unindexed_by_stage'][$stage] = $inventory['unindexed'];
}
$fixture->install();
$inventory = inventory($schema, $prefix);
$result['unindexed_by_stage']['group_lookups'] = $inventory['unindexed'];
Fixture::check(count($fixture->migrator->getRepository()->getRan()) === count($files), 'Migration list changed');
Fixture::check($inventory['unindexed'] === [], 'Missing child key lookup');
$result['tables'] = $inventory['tables'];
$result['foreign_keys'] = $inventory['foreign_keys'];
$result['identity'] = identityChecks($db, $prefix, $uuid);
$result['conversation'] = ConversationProbe::run($db, $prefix, $uuid);
$result['ddl_probe'] = onlineProbe($db, $prefix);
$result['held_write'] = lockProbe($db, $prefix);
$result['rolled_back'] = count($fixture->migrator->reset([$fixture->path]));
Fixture::check($schema->getTableListing($schema->getCurrentSchemaName(), false) === ['migrations'], 'Unexpected tables after reset');
$fixture->install();
Fixture::check($inventory === inventory($schema, $prefix), 'Schema changed on reinstall');
$result['reinstalled'] = true;
$result['host_indexes'] = hostIndexes($fixture, $prefix, $uuid);
$result['morph_command']['preview'] = morphCommand($fixture, $prefix, $uuid, true);
$result['morph_command']['apply'] = morphCommand($fixture, $prefix, $uuid, false);
echo json_encode($result, JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR).PHP_EOL;
