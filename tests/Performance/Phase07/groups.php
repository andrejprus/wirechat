<?php

use Wirechat\Wirechat\Tests\Performance\Phase07\Experiment;
use Wirechat\Wirechat\Tests\Performance\Phase07\NativeWorkload;
use Wirechat\Wirechat\Tests\Performance\Phase07\UpgradeCycle;
use Wirechat\Wirechat\Tests\Performance\Phase07\Workload;
use Wirechat\Wirechat\Tests\Performance\Schema\Fixture;
use Wirechat\Wirechat\Tests\Support\SchemaIntegrity;

require dirname(__DIR__, 3).'/vendor/autoload.php';

$n = (int) ($argv[1] ?? 10000);
Fixture::check(in_array($n, [100, 1000, 10000], true), 'Expected 100, 1000 or 10000 groups');
$run = new Experiment(new Fixture);
Workload::seed($run, $n);
$work = new NativeWorkload($run);
$cycle = new UpgradeCycle($run);
$report = ['groups' => $n, 'sqlite' => $run->db->getServerVersion()];
foreach (['before', 'after'] as $stage) {
    if ($stage === 'after') {
        $report['migration'] = $cycle->cycle();
    }
    $report[$stage]['unrefreshed'] = $work->sample($n);
    $run->db->statement('analyze');
    $report[$stage]['analyzed'] = $work->sample($n);
    foreach ($report[$stage]['analyzed']['reads'] as $key => $query) {
        foreach (['unrefreshed', 'analyzed'] as $stats) {
            Fixture::check($report[$stage][$stats]['reads'][$key]['result_digest'] === $report['before']['unrefreshed']['reads'][$key]['result_digest'], 'Result drift on '.$key);
        }
    }
}
Fixture::check($cycle->fingerprints() === $report['migration']['records'], 'Lost data after repeated writes');
$report['checks'] = (new SchemaIntegrity($run->db))->counts();
Fixture::check(! array_filter($report['checks']), 'Integrity findings on generated data');
$run->checkSqlite();
$report['integrity'] = 'ok';
echo json_encode($report, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES)."\n";
