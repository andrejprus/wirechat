<?php

use Wirechat\Wirechat\Tests\Performance\Phase07\Catalog;
use Wirechat\Wirechat\Tests\Performance\Phase07\Experiment;
use Wirechat\Wirechat\Tests\Performance\Phase07\NativeWorkload;
use Wirechat\Wirechat\Tests\Performance\Phase07\UpgradeCycle;
use Wirechat\Wirechat\Tests\Performance\Phase07\Workload;
use Wirechat\Wirechat\Tests\Performance\Schema\Fixture;

require dirname(__DIR__, 3).'/vendor/autoload.php';

$variant = $argv[1] ?? 'integer';
Fixture::check(in_array($variant, ['integer', 'uuid', 'large'], true), 'Expected integer, uuid or large');
$uuid = $variant === 'uuid';
$large = $variant === 'large';
$n = $large ? 10000 : 1000;
$run = new Experiment(new Fixture($uuid, $uuid ? 'probe_' : 'wirechat_', array_slice($argv ?? [], 2)));
$catalog = new Catalog($run);
$cycle = new UpgradeCycle($run);
$db = $run->db;
$workload = new NativeWorkload($run);
$report = ['environment' => $catalog->environment()];
if (! $uuid) {
    Workload::seed($run, $n);
    if ($large) {
        Workload::appendHistory($run, $n);
    }
    $catalog->analyze();
    $report['samples']['before'] = $workload->sample($n, $large);
    $report['types_before'] = $workload->dataTypes($n);
    $catalog->analyze();
    $report['storage']['before'] = $catalog->sizes();
}
$report['before'] = $catalog->read();
$report['cycle'] = $cycle->cycle();
if (! $uuid) {
    $catalog->analyze();
    $report['storage']['after'] = $catalog->sizes();
}
$report['after'] = $catalog->read();
$report['migrations'] = $run->migrations;
if (! $uuid) {
    $report['samples']['after'] = $workload->sample($n, $large);
    $report['types_after'] = $workload->dataTypes($n);
    Fixture::check($report['types_before'] === $report['types_after'], 'Data type drift');
    foreach ($report['samples']['before']['reads'] as $name => $read) {
        Fixture::check($read['result_digest'] === $report['samples']['after']['reads'][$name]['result_digest'], 'Changed result for '.$name);
    }
    $report['ownership'] = $workload->ownership();
    Fixture::check($cycle->fingerprints() === $report['cycle']['records'], 'Test writes escaped rollback');
    $report['conversion'] = $workload->morph();
    $report['identifier_limits'] = $workload->namespaceCycle();
}
if ($db->getDriverName() === 'sqlite') {
    $run->checkSqlite();
}
echo json_encode($report, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES)."\n";
