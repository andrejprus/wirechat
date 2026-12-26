<?php

namespace Wirechat\Wirechat\Tests\Performance\Phase07;

use Illuminate\Database\Connection;
use Wirechat\Wirechat\Facades\Wirechat;
use Wirechat\Wirechat\Tests\Performance\Schema\Fixture;

/** Timed additive migration only. Hash every fixture field in key order separately from timings. */
final readonly class UpgradeCycle
{
    private Connection $db;

    public function __construct(private Experiment $run)
    {
        $this->db = $run->db;
    }

    public function fingerprints(): array
    {
        $result = [];
        foreach ($this->names() as $name) {
            $hash = hash_init('sha256');
            $rows = 0;
            foreach ($this->db->table($name)->orderBy('id')->cursor() as $row) {
                hash_update($hash, json_encode($row, JSON_THROW_ON_ERROR)."\n");
                $rows++;
            }
            $result[$name] = ['rows' => $rows, 'sha256' => hash_final($hash)];
        }

        return $result;
    }

    public function names(): array
    {
        $schema = $this->db->getSchemaBuilder();
        $tables = $schema->getTableListing($schema->getCurrentSchemaName(), false);
        $names = array_filter($tables, fn ($name) => str_starts_with($name, Wirechat::tablePrefix()));
        sort($names);
        Fixture::check(count($names) === 11, 'Expected exactly 11 package tables');

        return $names;
    }

    private function indexes(): array
    {
        $schema = $this->db->getSchemaBuilder();
        $result = [];
        foreach ($this->names() as $table) {
            foreach ($schema->getIndexes($table) as $index) {
                if (! $index['primary']) {
                    $result[$table.'.'.$index['name']] = $index;
                }
            }
        }
        ksort($result);

        return $result;
    }

    public function cycle(): array
    {
        $fixture = $this->run->fixture;
        $migrator = $fixture->migrator;
        $files = $this->run->additional;
        $ids = array_keys($files);
        Fixture::check(count($ids) === 1, 'Review the additional migrations');
        $fingerprints = $this->fingerprints();
        $prior = $this->indexes();
        $storage = fn () => $this->db->getDriverName() === 'sqlite' ? $this->run->allocatedBytes() : null;
        $before = $storage();
        $start = hrtime(true);
        $up = $migrator->run([$fixture->path]);
        $duration = Experiment::ms($start);
        $after = $storage();
        $applied = $this->run->migrations['up:'.$ids[0]];
        Fixture::check(count($up) === 1 && $migrator->run([$fixture->path]) === [], 'Unexpected migration ledger');
        $current = $this->indexes();
        $added = array_diff_key($current, $prior);
        Fixture::check(count($added) === 2 && array_intersect_key($current, $prior) === $prior, 'Unexpected index difference');
        Fixture::check($this->fingerprints() === $fingerprints, 'Changed records on upgrade');

        $start = hrtime(true);
        $down = $migrator->rollback([$fixture->path], ['step' => 1]);
        $undo = Experiment::ms($start);
        Fixture::check(count($down) === 1 && $this->indexes() === $prior, 'Rollback did not restore original indexes');
        Fixture::check($this->fingerprints() === $fingerprints, 'Changed records on rollback');
        $start = hrtime(true);
        $reapplied = $migrator->run([$fixture->path]);
        $repeat = Experiment::ms($start);
        Fixture::check(count($reapplied) === 1 && $this->indexes() === $current, 'Incorrect reapplication');
        Fixture::check($this->fingerprints() === $fingerprints, 'Changed data on reapplication');

        return [
            'migration' => $ids[0], 'records' => $fingerprints, 'verified_at' => ['upgrade', 'rollback', 'reapply'],
            'index_count_before' => count($prior), 'index_count_after' => count($current), 'added' => array_keys($added),
            'bytes_before' => $before, 'bytes_after' => $after, 'temporary_bytes' => null,
            'duration_ms' => $duration, 'rollback_ms' => $undo, 'reapply_ms' => $repeat,
            'up' => $applied, 'down' => $this->run->migrations['down:'.$ids[0]],
            'peak_php_bytes' => memory_get_peak_usage(true),
        ];
    }
}
