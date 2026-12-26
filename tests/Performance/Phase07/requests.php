<?php

use Illuminate\Database\Schema\Blueprint;
use Wirechat\Wirechat\Facades\Wirechat;
use Wirechat\Wirechat\Tests\Performance\Phase07\Experiment;
use Wirechat\Wirechat\Tests\Performance\Phase07\Profiles;
use Wirechat\Wirechat\Tests\Performance\Schema\Fixture;

require dirname(__DIR__, 3).'/vendor/autoload.php';

$run = new Experiment(new Fixture);
$db = $run->db;
$profile = new Profiles($run);
$profile->mixed('XL');
$reads = array_filter($profile->mixedReads(), fn ($name) => str_starts_with($name, 'request_'), ARRAY_FILTER_USE_KEY);
$read = fn () => array_map(fn ($builder) => $run->read($builder), $reads);
$requests = Wirechat::messageRequestModelTable();
$schema = $db->getSchemaBuilder();
$table = $db->getQueryGrammar()->wrapTable($requests);
$write = fn () => [
    'insert' => $run->write(fn () => $db->affectingStatement("insert into {$table}
        (sender_id,sender_type,recipient_id,recipient_type,status,created_at)
        select recipient_id,recipient_type,sender_id,sender_type,'dismissed',created_at from {$table} where id <= 500")),
    'review' => $run->write(fn () => $db->table($requests)->where('id', '<=', 500)->update(['status' => 'accepted'])),
];
$report = ['sqlite' => $db->getServerVersion(), 'profile' => 'XL', 'unrefreshed' => $read()];
$db->statement('analyze');
foreach (['M1' => 'sender', 'M2' => 'recipient'] as $id => $prefix) {
    $name = 'experiment_'.strtolower($id);
    $columns = [$prefix.'_id', $prefix.'_type', 'status', 'created_at', 'id'];
    $indexes = $schema->getIndexes($requests);
    $entry = [
        'table' => $requests, 'name' => $name, 'columns' => $columns, 'rows' => $db->table($requests)->count(),
        'overlaps' => array_column(array_filter($indexes, fn ($index) => $index['columns'][0] === $columns[0]), 'name'),
        'before_bytes' => $run->allocatedBytes(), 'before_reads' => $read(), 'before_writes' => $write(),
    ];
    $db->beginTransaction();
    $start = hrtime(true);
    $schema->table($requests, fn (Blueprint $t) => $t->index($columns, $name));
    $entry['build_ms'] = Experiment::ms($start);
    $entry['after_bytes'] = $run->allocatedBytes();
    $entry['build_no_statistics'] = $read();
    $db->statement('analyze');
    $entry['after_reads'] = $read();
    $entry['after_writes'] = $write();
    foreach ($entry['before_reads'] as $key => $query) {
        foreach (['build_no_statistics', 'after_reads'] as $stage) {
            Fixture::check($entry[$stage][$key]['result_digest'] === $query['result_digest'], 'Request set or order changed');
        }
    }
    $start = hrtime(true);
    $schema->table($requests, fn (Blueprint $t) => $t->dropIndex($name));
    $entry['drop_ms'] = Experiment::ms($start);
    $db->rollBack();
    Fixture::check($schema->getIndexes($requests) === $indexes && $run->allocatedBytes() === $entry['before_bytes'], 'Experiment leaked changes');
    $report['trials'][$id] = $entry;
}
$run->checkSqlite();
$report['integrity'] = 'ok';
echo json_encode($report, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES)."\n";
