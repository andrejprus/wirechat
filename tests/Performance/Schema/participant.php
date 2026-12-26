<?php

use Illuminate\Database\Connection;
use Wirechat\Wirechat\Tests\Performance\Schema\Fixture;

require dirname(__DIR__, 3).'/vendor/autoload.php';

/** Keep the distribution fixed across runs. Only the DELETE is timed. */
function participantDelete(Connection $db, int $authored, int $target = 2): array
{
    $participants = $db->table('wirechat_participants')->count();
    $db->beginTransaction();
    if ($target === 2 && $authored) {
        $db->table('wirechat_messages')->where('id', '<=', $authored)->update(['participant_id' => 2]);
    }
    Fixture::check($db->table('wirechat_messages')->where('participant_id', $target)->count() === $authored, 'Incorrect participant share');
    $sql = 'delete from wirechat_participants where id = ?';
    $result = [
        'plan' => array_column($db->select('explain query plan '.$sql, [$target]), 'detail'),
        'message_delete_plan' => array_column($db->select('explain query plan delete from wirechat_messages where id = ?', [1]), 'detail'),
    ];
    for ($i = 0; $i <= 11; $i++) {
        $db->beginTransaction();
        $start = hrtime(true);
        $deleted = $db->delete($sql, [$target]);
        $ms = round((hrtime(true) - $start) / 1e6, 4);
        Fixture::check($deleted === 1 && $db->table('wirechat_messages')->count() === 200000 - $authored, 'Cascade mismatch');
        $db->rollBack();
        if ($i > 0) {
            $result['samples_ms'][] = $ms;
        }
    }
    $db->rollBack();
    Fixture::check($db->table('wirechat_messages')->count() === 200000 && $db->table('wirechat_participants')->count() === $participants, 'Row counts changed');
    $sorted = $result['samples_ms'];
    sort($sorted);
    $result['median_ms'] = $sorted[5];

    return $result;
}

$fixture = new Fixture;
$db = $fixture->db;
$files = array_filter(glob($fixture->path.'/*.php'), fn ($path) => basename($path) < '2026_12_25_000004');
$lookup = array_pop($files);
Fixture::check(str_ends_with($lookup, '2026_12_25_000003_add_wirechat_lookup_indexes.php'), 'Review migration ordering');
$fixture->migrator->run($files);
$fixture->seedMessages(200000);
$result = ['sqlite' => $db->scalar('select sqlite_version()'), 'messages' => 200000, 'reactions' => 0];
foreach (['before', 'after', 'analyzed', 'partial', 'mixed'] as $stage) {
    if ($stage === 'after') {
        $start = hrtime(true);
        $fixture->migrator->run([$lookup]);
        $result['migration_ms'] = round((hrtime(true) - $start) / 1e6, 3);
    }
    if ($stage === 'analyzed') {
        $db->statement('analyze');
    }
    if ($stage === 'partial') {
        $db->beginTransaction();
        $db->statement('create index probe_known_replies on wirechat_messages (reply_id) where reply_id is not null');
        $db->statement('analyze');
    }
    if ($stage === 'mixed') {
        // Avoid carrying planner decisions for a single author into this sample.
        $fixture = new Fixture;
        $fixture->install();
        $fixture->seedMessages(200000);
        $db = $fixture->db;
        $db->statement("with recursive n(i) as (select 3 union all select i+1 from n where i < 202)
            insert into wirechat_participants (id, conversation_id, role, participantable_id, participantable_type)
            select i, 1, 'participant', i, 'x' from n");
        $db->statement('update wirechat_messages set participant_id = 3 + (id-1)/1000, reply_id = case when id%10=0 then id-1 end');
        $db->statement('analyze');
    }
    foreach ([0, 1000] as $authored) {
        $target = $stage === 'mixed' && $authored ? 3 : 2;
        $result[$stage]['authored_'.$authored] = participantDelete($db, $authored, $target);
        fwrite(STDERR, $stage.' '.$authored.' rows: '.$result[$stage]['authored_'.$authored]['median_ms']." ms\n");
    }
    if ($stage === 'partial') {
        $db->rollBack();
    }
    Fixture::check($db->select('pragma foreign_key_check') === [] && $db->scalar('pragma integrity_check') === 'ok', 'Integrity failure');
}
$result['integrity'] = 'ok';
echo json_encode($result, JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR).PHP_EOL;
