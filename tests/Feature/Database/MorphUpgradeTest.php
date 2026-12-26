<?php

use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Wirechat\Wirechat\Facades\Wirechat;

it('never changes the schema in preview or on an unsupported SQLite conversion', function (bool $preview) {
    $table = Wirechat::attachmentModelTable();
    Schema::table($table, fn (Blueprint $t) => $t->index('file_name', 'host_filename'));
    $version = DB::scalar('pragma schema_version');
    $writes = [];
    DB::listen(function (QueryExecuted $event) use (&$writes) {
        if (preg_match('/^\s*(create|alter|drop|insert|update|delete|replace)\b/i', $event->sql)) {
            $writes[] = $event->sql;
        }
    });

    $status = Artisan::call('wirechat:upgrade-morph-columns', ['--dry-run' => $preview]);

    expect($status)->toBe($preview ? 0 : 1)
        ->and(Artisan::output())->toContain('attachable_id')
        ->and($writes)->toBeEmpty()
        ->and(DB::scalar('pragma schema_version'))->toBe($version)
        ->and(Schema::hasIndex($table, 'host_filename'))->toBeTrue();
})->with([true, false]);

it('leaves string morphs and host indexes alone on repeated upgrades', function () {
    config(['wirechat.table_prefix' => 'host_']);
    Wirechat::resetTableNameCache();
    $table = Wirechat::actionModelTable();
    Schema::create($table, function (Blueprint $t) {
        $t->id();
        $t->string('actionable_id', 80);
        $t->string('actionable_type');
        $t->string('actor_id', 80);
        $t->string('actor_type');
        $t->string('type');
        $t->unique(['actor_id', 'actor_type'], 'custom_actor');
    });
    $version = DB::scalar('pragma schema_version');

    foreach ([1, 2] as $run) {
        expect(Artisan::call('wirechat:upgrade-morph-columns'))->toBe(0)
            ->and(DB::scalar('pragma schema_version'))->toBe($version)
            ->and(Schema::hasIndex($table, 'custom_actor', 'unique'))->toBeTrue();
    }
});
