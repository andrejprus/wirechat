<?php

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Wirechat\Wirechat\Facades\Wirechat;

function phaseSevenMigration(string $file = '2026_12_26_000002_add_wirechat_group_lookup_indexes'): object
{
    return require __DIR__.'/../../../database/migrations/'.$file.'.php';
}

function phaseSevenHostIndexes(): array
{
    return DB::table('sqlite_master')->where('type', 'index')->whereNotNull('sql')
        ->orderBy('name')->pluck('sql', 'name')->all();
}

it('leaves equivalent same-name and replacement indexes with their owner', function ($file, $table, $name, $column) {
    $migration = phaseSevenMigration($file);
    $migration->down();
    $table = Wirechat::formatTableName($table);
    $name = Wirechat::formatTableName($name);
    foreach (['index', 'unique'] as $method) {
        Schema::table($table, fn (Blueprint $t) => $t->{$method}($column, $name));
        $original = phaseSevenHostIndexes();
        $migration->up();
        $migration->down();
        expect(phaseSevenHostIndexes())->toBe($original);
        Schema::table($table, fn (Blueprint $t) => $t->dropIndex($name));
    }

    $migration->up();
    Schema::table($table, function (Blueprint $t) use ($column, $name) {
        $t->dropIndex($name);
        $t->index($column, $name);
    });
    $original = phaseSevenHostIndexes()[$name];
    $migration->down();
    expect(phaseSevenHostIndexes()[$name])->toBe($original);
})->with([
    ['2026_12_25_000002_add_wirechat_performance_indexes', 'messages', 'messages_reply_idx', ['reply_id']],
    ['2026_12_25_000003_add_wirechat_lookup_indexes', 'messages', 'messages_participant_idx', ['participant_id']],
    ['2026_12_26_000002_add_wirechat_group_lookup_indexes', 'participants', 'participants_active_idx', ['conversation_id', 'exited_at', 'id']],
]);

it('preflights all names before creating the first index', function (string $ddl) {
    $this->withoutDeprecationHandling();
    $migration = phaseSevenMigration();
    $migration->down();
    DB::statement($ddl);
    $before = phaseSevenHostIndexes();

    expect(fn () => $migration->up())->toThrow(LogicException::class, 'wirechat_join_requests_page_idx');
    expect(phaseSevenHostIndexes())->toBe($before);
    $migration->down();
    expect(phaseSevenHostIndexes())->toBe($before);
})->with([
    'wrong columns' => 'create index wirechat_join_requests_page_idx on wirechat_join_requests (status)',
    'wrong table' => 'create index wirechat_join_requests_page_idx on wirechat_groups (id)',
    'filtered' => 'create index wirechat_join_requests_page_idx on wirechat_join_requests (joinable_id,joinable_type,status,created_at,id) where id < 3',
    'expression' => 'create index wirechat_join_requests_page_idx on wirechat_join_requests (joinable_id,lower(joinable_type),status,created_at,id)',
    'direction' => 'create index wirechat_join_requests_page_idx on wirechat_join_requests (joinable_id,joinable_type,status,created_at desc,id asc)',
    'collation' => 'create index wirechat_join_requests_page_idx on wirechat_join_requests (joinable_id,joinable_type collate nocase,status,created_at,id)',
]);

it('covers full indexes only and skips a longer equivalent host path', function () {
    $migration = phaseSevenMigration();
    $migration->down();
    DB::statement('create index host_partial on wirechat_participants (conversation_id,exited_at,id) where id < 3');
    DB::statement('create index host_order on wirechat_join_requests (joinable_id,joinable_type,status,created_at,id,requester_id)');
    $before = phaseSevenHostIndexes();
    $migration->up();
    expect(array_keys(array_diff_key(phaseSevenHostIndexes(), $before)))->toBe(['wirechat_participants_active_idx']);
    $migration->down();
    expect(phaseSevenHostIndexes())->toBe($before);
});

it('treats a differently named expression as a distinct access path without PHP notices', function () {
    $this->withoutDeprecationHandling();
    $migration = phaseSevenMigration();
    $migration->down();
    DB::statement('create index host_function on wirechat_join_requests (joinable_id, lower(joinable_type), status, created_at, id)');
    $before = phaseSevenHostIndexes();
    $migration->up();
    expect(phaseSevenHostIndexes())->toHaveKeys(['host_function', 'wirechat_join_requests_page_idx']);
    $migration->down();
    expect(phaseSevenHostIndexes())->toBe($before);
});

it('can retry a partially completed build and leave host columns, uniqueness and triggers intact', function () {
    $migration = phaseSevenMigration();
    $migration->down();
    Schema::table('wirechat_join_requests', function (Blueprint $t) {
        $t->string('external_ref')->nullable()->unique('owned_ref');
    });
    DB::statement('create trigger host_touch after insert on wirechat_join_requests begin select 1; end');
    DB::table('wirechat_join_requests')->insert([
        'joinable_id' => 1, 'joinable_type' => 'group', 'requester_id' => 2, 'requester_type' => 'person',
        'external_ref' => 'host', 'data' => '{"original":true}',
    ]);
    $state = fn () => [
        DB::table('sqlite_master')->where('name', 'not like', 'sqlite_%')->orderBy('name')->pluck('sql')->all(),
        DB::table('wirechat_join_requests')->get()->map(fn ($row) => (array) $row)->all(),
    ];
    $before = $state();
    $migration->up();
    $after = $state();
    Schema::table('wirechat_join_requests', fn (Blueprint $t) => $t->dropIndex('wirechat_join_requests_page_idx'));
    $migration->up();
    expect($state())->toBe($after);
    $migration->down();
    expect($state())->toBe($before);
    $migration->up();
    expect($state())->toBe($after);
});

it('uses SQLite integer rowid suffixes and ignores direction on equality parts', function () {
    $migration = phaseSevenMigration();
    $migration->down();
    DB::statement('create index host_roster on wirechat_participants (conversation_id desc,exited_at)');
    DB::statement('create index host_page on wirechat_join_requests (joinable_id,joinable_type desc,status,created_at)');
    $original = phaseSevenHostIndexes();

    $migration->up();
    expect(phaseSevenHostIndexes())->toBe($original);
    $migration->down();
    expect(phaseSevenHostIndexes())->toBe($original);

    $plan = DB::select('explain query plan select id from wirechat_join_requests
        where joinable_id = ? and joinable_type = ? and status = ? order by created_at desc, id desc limit 6', [1, 'group', 'pending']);
    expect(implode("\n", array_column($plan, 'detail')))->toContain('host_page')->not->toContain('TEMP B-TREE');
});
