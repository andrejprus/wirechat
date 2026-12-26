<?php

use Wirechat\Wirechat\Tests\Performance\Phase07\Catalog;
use Wirechat\Wirechat\Tests\Performance\Phase07\Experiment;
use Wirechat\Wirechat\Tests\Performance\Phase07\NativeWorkload;
use Wirechat\Wirechat\Tests\Performance\Phase07\UpgradeCycle;
use Wirechat\Wirechat\Tests\Performance\Phase07\Workload;
use Wirechat\Wirechat\Tests\Performance\Schema\Fixture;

require dirname(__DIR__, 3).'/vendor/autoload.php';

$variant = $argv[1] ?? 'integer';
Fixture::check(in_array($variant, ['integer', 'uuid'], true), 'Expected integer or uuid');
$uuid = $variant === 'uuid';
$run = new Experiment(new Fixture($uuid, $uuid ? 'probe_' : 'wirechat_', array_slice($argv, 2)));
$catalog = new Catalog($run);
$cycle = new UpgradeCycle($run);
$db = $run->db;
$workload = new NativeWorkload($run);
$report = ['environment' => $catalog->environment(), 'before' => $catalog->read()];
if (! $uuid) {
    Workload::seed($run, 1000);
    $report['samples']['before'] = $workload->sample(1000);
    $report['types_before'] = $workload->dataTypes();
}
$report['cycle'] = $cycle->cycle();
$report['after'] = $catalog->read();
$report['migrations'] = $run->migrations;
if (! $uuid) {
    $report['samples']['after'] = $workload->sample(1000);
    $report['types_after'] = $workload->dataTypes();
    Fixture::check($report['types_before'] === $report['types_after'], 'Data type drift');
    foreach ($report['samples']['before']['reads'] as $name => $read) {
        Fixture::check($read['result_digest'] === $report['samples']['after']['reads'][$name]['result_digest'], 'Changed result for '.$name);
    }
    $report['ownership'] = $workload->ownership();
    Fixture::check($cycle->fingerprints() === $report['cycle']['records'], 'Test writes escaped rollback');
}
if ($db->getDriverName() === 'sqlite') {
    $run->checkSqlite();
}
echo json_encode($report, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES)."\n";
