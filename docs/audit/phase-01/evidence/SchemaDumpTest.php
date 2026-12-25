<?php

/**
 * Audit evidence (Phase 01). Not part of the suite. Run in a disposable copy of the
 * repository: copy to tests/Audit/ and run
 *   AUDIT_OUT=<dir> vendor/bin/pest tests/Audit/SchemaDumpTest.php
 * AUDIT_UUID=1 dumps the schema with uses_uuid_for_conversations=true.
 * Writes schema-<int|uuid>.json from PRAGMA / sqlite_master of a fresh in-memory SQLite database.
 */

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Artisan;
use Wirechat\Wirechat\Tests\TestCase;

class AuditSchemaCase extends TestCase
{
    protected function defineEnvironment($app)
    {
        parent::defineEnvironment($app);
        $app['config']->set('database.connections.testbench.foreign_key_constraints', true);
        if (getenv('AUDIT_UUID')) {
            $app['config']->set('wirechat.uses_uuid_for_conversations', true);
        }
    }
}

uses(AuditSchemaCase::class);

function auditDump(): array
{
    $tables = [];
    $rows = DB::select("select name, sql from sqlite_master where type='table' and name like 'wirechat\\_%' escape '\\' order by name");
    foreach ($rows as $t) {
        $n = $t->name;
        $indexes = [];
        foreach (DB::select("PRAGMA index_list('$n')") as $i) {
            $indexes[] = [
                'name' => $i->name, 'unique' => (bool) $i->unique, 'origin' => $i->origin,
                'columns' => array_map(fn ($c) => $c->name, DB::select("PRAGMA index_info('{$i->name}')")),
            ];
        }
        usort($indexes, fn ($a, $b) => strcmp($a['name'], $b['name']));
        $tables[$n] = [
            'columns' => array_map(fn ($c) => ['name' => $c->name, 'type' => $c->type, 'nullable' => ! $c->notnull && ! $c->pk, 'default' => $c->dflt_value, 'pk' => (bool) $c->pk], DB::select("PRAGMA table_info('$n')")),
            'foreign_keys' => array_map(fn ($f) => ['column' => $f->from, 'references' => $f->table.'.'.$f->to, 'on_delete' => $f->on_delete], DB::select("PRAGMA foreign_key_list('$n')")),
            'indexes' => $indexes,
        ];
    }

    return $tables;
}

it('dumps the schema and checks rollback', function () {
    $mode = getenv('AUDIT_UUID') ? 'uuid' : 'int';
    $out = ['sqlite' => DB::selectOne('select sqlite_version() v')->v, 'mode' => $mode, 'tables' => auditDump()];

    // Roll back every package migration and apply it again.
    $path = realpath(__DIR__.'/../../database/migrations');
    $migrator = app('migrator');
    $files = $migrator->getMigrationFiles([$path]);
    $migrator->requireFiles($files);
    $rollback = ['down_error' => null, 'left_after_down' => null, 'up_again_equal' => null];
    try {
        foreach (array_reverse($files) as $file) {
            (require $file)->down();
        }
        $rollback['left_after_down'] = array_keys(auditDump());
        foreach ($files as $file) {
            (require $file)->up();
        }
        $rollback['up_again_equal'] = json_encode(auditDump()) === json_encode($out['tables']);
    } catch (Throwable $e) {
        $rollback['down_error'] = get_class($e).': '.$e->getMessage();
    }
    $out['rollback'] = $rollback;

    file_put_contents(getenv('AUDIT_OUT')."/schema-$mode.json", json_encode($out, JSON_PRETTY_PRINT)."\n");
    expect($out['tables'])->not->toBeEmpty();
});
