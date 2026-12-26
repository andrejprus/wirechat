<?php

use App\Models\User;
use Illuminate\Auth\RequestGuard;
use Illuminate\Database\Connection;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Wirechat\Wirechat\Models\Message;
use Wirechat\Wirechat\Tests\Performance\Schema\Fixture;
use Wirechat\Wirechat\Tests\Performance\Schema\OverlapWorkload;

require dirname(__DIR__, 3).'/vendor/autoload.php';

function explainLookup(Connection $db, string $sql, array $bindings): array
{
    if ($db->getDriverName() !== 'pgsql') {
        return array_map(fn ($row) => [$row->table, $row->type, $row->key, $row->Extra], $db->select('explain '.$sql, $bindings));
    }

    $plan = json_decode($db->scalar('explain (format json) '.$sql, $bindings), true, flags: JSON_THROW_ON_ERROR);
    $queue = [$plan[0]['Plan']];
    $nodes = [];
    while ($node = array_shift($queue)) {
        $nodes[] = [$node['Relation Name'] ?? null, $node['Node Type'], $node['Index Name'] ?? null, $node['Sort Key'] ?? null];
        array_push($queue, ...($node['Plans'] ?? []));
    }

    return $nodes;
}

function indexSize(Connection $db, string $table, string $name): int
{
    $bytes = $db->getDriverName() === 'pgsql'
        ? $db->scalar('select pg_relation_size(to_regclass(?))', [$name])
        : $db->scalar("select stat_value * @@innodb_page_size from mysql.innodb_index_stats
            where database_name = database() and table_name = ? and index_name = ? and stat_name = 'size'", [$table, $name]);
    Fixture::check($bytes > 0, 'No size reported for '.$name);

    return $bytes;
}

$mode = $argv[1] ?? '';
Fixture::check(in_array($mode, ['both', 'without_short'], true) && count($argv ?? []) === 6, 'Run through servers.py --overlaps');
$fixture = new Fixture(server: array_slice($argv ?? [], 2));
// Reproduce the original four pairs in isolation. Phase07/catalog includes the later review index.
$fixture->migrator->run(array_filter(glob($fixture->path.'/*.php'), fn ($path) => basename($path) < '2026_12_25_000004'));
$db = $fixture->db;
$schema = $db->getSchemaBuilder();
$pg = $db->getDriverName() === 'pgsql';
$viewer = (new User)->setRawAttributes(['id' => 1], true);
app()->instance('auth', new RequestGuard(fn () => $viewer, Request::create('/')));
$messageType = (new Message)->getMorphClass();
$actorType = $viewer->getMorphClass();
$queries = OverlapWorkload::queries($messageType);
$pairs = OverlapWorkload::candidates($db, $queries);
$keys = $schema->getForeignKeys('wirechat_messages');
if ($mode === 'without_short') {
    foreach ($pairs as $name => [$short, $long]) {
        $table = 'wirechat_'.$name;
        $schema->table($table, fn (Blueprint $blueprint) => $blueprint->dropIndex($short));
        Fixture::check(! $schema->hasIndex($table, $short) && $schema->hasIndex($table, $long), 'Unexpected index change');
    }
}
Fixture::check(count($keys) === 3 && $keys === $schema->getForeignKeys('wirechat_messages'), 'Foreign key change');
Fixture::check($schema->hasIndex('wirechat_settings', ['owner_type', 'owner_id'], 'unique'), 'Missing settings uniqueness');

// Recreate both datasets from integers. The tested databases never share any rows.
$db->statement('create table probe_seed (i integer primary key)');
$db->table('probe_seed')->insert(array_map(fn ($i) => ['i' => $i], range(0, 999)));
$db->statement('create table probe_input (i integer primary key)');
$db->statement('insert into probe_input select 1000*a.i+b.i+1 from probe_seed a cross join probe_seed b where a.i < 200');
$db->statement("insert into wirechat_conversations (id, type) select i, 'group' from probe_input where i <= 2000");
$db->statement("insert into wirechat_participants (id, conversation_id, role, participantable_id, participantable_type)
    select i, floor((i+1)/2), 'participant', case when mod(i,2)=1 then 1 else floor(i/2)+1 end, ?
    from probe_input where i <= 4000", [$actorType]);
$date = $pg ? "timestamp '2023-11-14 22:13:20' + ((i-1)/2)*interval '1 second'"
    : "timestampadd(second, floor((i-1)/2), '2023-11-14 22:13:20')";
$inserts = [
    'messages' => ["insert into wirechat_messages (id, conversation_id, participant_id, created_at, body)
        select i+?, floor((i-1)/100)+1, 2*(floor((i-1)/100)+1), $date, 'message'", []],
    'actions' => ["insert into wirechat_actions (id, actionable_id, actionable_type, actor_id, actor_type, type)
        select i+?, 10*i, ?, 1, ?, case when mod(i,50)=0 then 'delete' else 'archive' end", [$messageType, $actorType]],
    'join_requests' => ["insert into wirechat_join_requests (id, joinable_id, joinable_type, requester_id, requester_type, status)
        select i+?, mod(i-1,2000)+1, 'group', i, 'user', case when mod(i,3)=0 then 'pending' else 'approved' end", []],
    'settings' => ["insert into wirechat_settings (id, owner_id, owner_type) select i+?, i+?, 'user'", [0]],
];
$report = [
    'engine' => $db->getDriverName(), 'version' => $db->getPdo()->getAttribute(PDO::ATTR_SERVER_VERSION),
    'mode' => $mode, 'message_keys_unchanged' => true, 'unique_owner' => true, 'batch' => 5000,
];
foreach ($inserts as $name => [$sql, $bindings]) {
    $rows = $name === 'messages' ? 200000 : 20000;
    $table = 'wirechat_'.$name;
    $db->statement($sql.' from probe_input where i <= ? order by i', [0, ...$bindings, $rows]);
    Fixture::check($db->table($table)->count() === $rows, 'Unexpected seed size');
    if ($pg) {
        $db->statement('vacuum (analyze) '.$table);
    } else {
        $db->select('analyze table '.$table);
    }
    $report['cases'][$name]['rows'] = $rows;
    foreach ($pairs[$name] as $index) {
        if ($schema->hasIndex($table, $index)) {
            $report['cases'][$name]['bytes'][$index] = indexSize($db, $table, $index);
        }
    }
}
foreach (['wirechat_conversations', 'wirechat_participants'] as $table) {
    $pg ? $db->statement('analyze '.$table) : $db->select('analyze table '.$table);
}

OverlapWorkload::checkLatest($db, $queries['messages']['last_visible']);
foreach ($queries as $name => $lookups) {
    foreach ($lookups as $key => [$sql, $bindings]) {
        if ($name === 'actions' && $key === 'last_visible') {
            continue;
        }
        $rows = $db->select($sql, $bindings);
        if ($key === 'joinable') {
            usort($rows, fn ($a, $b) => $a->id <=> $b->id);
        }
        $report['cases'][$name]['reads'][$key] = [
            'nodes' => explainLookup($db, $sql, $bindings), 'rows' => count($rows),
            'result_ids' => array_column($rows, 'id') ?: array_values((array) $rows[0]),
        ];
    }
}

// One warm-up, then independent ID ranges. Each batch is rolled back after timing.
foreach ($inserts as $name => [$sql, $bindings]) {
    $rows = $report['cases'][$name]['rows'];
    $batch = $report['batch'];
    $samples = [];
    foreach (range(0, 11) as $n) {
        $db->beginTransaction();
        $offset = $rows + $n * $batch;
        $values = $name === 'settings' ? [$offset] : $bindings;
        $start = hrtime(true);
        $affected = $db->affectingStatement($sql.' from probe_input where i <= ? order by i', [$offset, ...$values, $batch]);
        $elapsed = round((hrtime(true) - $start) / 1e6, 3);
        $db->rollBack();
        Fixture::check($affected === $batch, 'Missing insert rows');
        if ($n) {
            $samples[] = $elapsed;
        }
    }
    Fixture::check($db->table('wirechat_'.$name)->count() === $rows, 'Rolled back rows remain');
    $report['cases'][$name]['insert_ms'] = $samples;
    sort($samples);
    $report['cases'][$name]['median_ms'] = $samples[5];
}
echo json_encode($report, JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR).PHP_EOL;
