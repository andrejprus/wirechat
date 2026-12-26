<?php

use App\Models\User;
use Illuminate\Auth\RequestGuard;
use Illuminate\Database\Connection;
use Illuminate\Http\Request;
use Wirechat\Wirechat\Models\Message;
use Wirechat\Wirechat\Tests\Performance\Schema\Fixture;
use Wirechat\Wirechat\Tests\Performance\Schema\OverlapWorkload;

require dirname(__DIR__, 3).'/vendor/autoload.php';

function seed(Connection $db, int $count, string $insert, array $bindings = []): void
{
    $db->statement("with recursive n(i) as (select 1 union all select i+1 from n where i < ?) $insert from n", [$count, ...$bindings]);
}

function micros(Closure $operation): float
{
    $start = hrtime(true);
    $operation();

    return round((hrtime(true) - $start) / 1000, 1);
}

function median(array $samples): float
{
    sort($samples);

    return $samples[intdiv(count($samples), 2)];
}

function benchmarkRead(Connection $db, string $sql, array $bindings): array
{
    $plan = array_column($db->select('explain query plan '.$sql, $bindings), 'detail');
    $operation = fn () => $db->select($sql, $bindings);
    $rows = $operation();
    $samples = array_map(fn () => micros($operation), range(1, 21));

    return ['plan' => $plan, 'rows' => count($rows), 'median_us' => median($samples)];
}

$fixture = new Fixture;
// Reproduce the original four pairs in isolation. Phase07/catalog includes the later review index.
$fixture->migrator->run(array_filter(glob($fixture->path.'/*.php'), fn ($path) => basename($path) < '2026_12_25_000004'));
$db = $fixture->db;
Fixture::check($db->scalar('pragma auto_vacuum') === 0, 'Page measurement requires auto_vacuum=NONE');
$viewer = (new User)->setRawAttributes(['id' => 1], true);
app()->instance('auth', new RequestGuard(fn () => $viewer, Request::create('/')));
$actorType = $viewer->getMorphClass();
$messageType = (new Message)->getMorphClass();

// One shared member, one other sender per group. Tied timestamps exercise the id tie-breaker.
seed($db, 2000, "insert into wirechat_conversations (id, type) select i, 'group'");
seed($db, 2000, "insert into wirechat_groups (conversation_id, name) select i, 'group'");
seed($db, 4000, "insert into wirechat_participants (id, conversation_id, role, participantable_id, participantable_type)
    select i, (i+1)/2, 'participant', case when i%2=1 then 1 else i/2+1 end, ?", [$actorType]);
$inserts = [
    'messages' => "insert into wirechat_messages (conversation_id, participant_id, created_at, body)
        select (i-1)/100+1, 2*((i-1)/100+1), datetime(1700000000+(i-1)/2,'unixepoch'), 'message'",
    'actions' => "insert into wirechat_actions (actionable_id, actionable_type, actor_id, actor_type, type)
        select 10*i, ?, 1, ?, case when i%50=0 then 'delete' else 'archive' end",
    'join_requests' => "insert into wirechat_join_requests (joinable_id, joinable_type, requester_id, requester_type, status)
        select (i-1)%2000+1, 'group', i, 'user', case when i%3=0 then 'pending' else 'approved' end",
    'settings' => "insert into wirechat_settings (owner_id, owner_type) select i+?, 'user'",
];
seed($db, 200000, $inserts['messages']);
seed($db, 20000, $inserts['actions'], [$messageType, $actorType]);
seed($db, 20000, $inserts['join_requests']);
seed($db, 20000, $inserts['settings'], [0]);
$queries = OverlapWorkload::queries($messageType);
$result = [
    'sqlite' => $db->scalar('select sqlite_version()'), 'page_size' => $db->scalar('pragma page_size'),
    'read_runs' => 21, 'write_runs' => 11, 'batch' => 5000,
];
OverlapWorkload::checkLatest($db, $queries['messages']['last_visible']);
$schema = $db->getSchemaBuilder();
$candidates = OverlapWorkload::candidates($db, $queries);

foreach ($candidates as $table => [$short, $long]) {
    $case = ['rows' => $db->table('wirechat_'.$table)->count(), 'short' => $short, 'alternative' => $long];
    // Count pages released inside a transaction, then restore the entire index.
    // The unique owner index is measured but never absent in a read or write trial.
    foreach ([$short, $long] as $index) {
        $db->beginTransaction();
        $free = $db->scalar('pragma freelist_count');
        $db->statement('drop index "'.$index.'"');
        $case['pages'][$index] = $db->scalar('pragma freelist_count') - $free;
        $db->rollBack();
        Fixture::check($schema->hasIndex('wirechat_'.$table, $index), 'Unexpected missing index');
    }

    $bindings = match ($table) {
        'actions' => [$messageType, $actorType],
        'settings' => [20000],
        default => [],
    };
    foreach (range(0, $result['write_runs']) as $n) {
        foreach ($n % 2 ? ['both', 'without_short'] : ['without_short', 'both'] as $variant) {
            $db->beginTransaction();
            if ($variant === 'without_short') {
                $db->statement('drop index "'.$short.'"');
            }
            $elapsed = micros(fn () => seed($db, $result['batch'], $inserts[$table], $bindings));
            Fixture::check($db->table('wirechat_'.$table)->count() === $case['rows'] + $result['batch'], 'Wrong write count');
            $db->rollBack();
            if ($n > 0) {
                $case['insert_us'][$variant][] = $elapsed;
            }
        }
    }
    $case['median_insert_us'] = array_map(median(...), $case['insert_us']);
    $result['cases'][$table] = $case;
}

foreach (['fresh', 'analyzed'] as $stats) {
    if ($stats === 'analyzed') {
        $db->statement('analyze');
    }
    foreach ($candidates as $table => [$short]) {
        $baseline = [];
        foreach (['both', 'without_short'] as $variant) {
            $db->beginTransaction();
            if ($variant === 'without_short') {
                $db->statement('drop index "'.$short.'"');
            }
            if ($table === 'messages') {
                $result['fk_delete_plan'][$stats][$variant] = array_column(
                    $db->select('explain query plan delete from wirechat_conversations where id = ?', [77]), 'detail'
                );
            }
            foreach ($queries[$table] as $key => [$sql, $bindings]) {
                $rows = $db->select($sql, $bindings);
                $baseline[$key] ??= $rows;
                Fixture::check($rows == $baseline[$key], 'Different read results: '.$key);
                $result['cases'][$table]['reads'][$stats][$variant][$key] = benchmarkRead($db, $sql, $bindings);
            }
            $db->rollBack();
        }
    }
}
Fixture::check($db->select('pragma foreign_key_check') === [] && $db->scalar('pragma integrity_check') === 'ok', 'Integrity failure');
$result['integrity'] = 'ok';
echo json_encode($result, JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR).PHP_EOL;
