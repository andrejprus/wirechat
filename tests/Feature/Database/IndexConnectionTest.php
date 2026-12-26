<?php

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Wirechat\Wirechat\Facades\Wirechat;
use Wirechat\Wirechat\Models\JoinRequest;
use Wirechat\Wirechat\Models\Participant;

final class ReviewQueueFixture extends JoinRequest
{
    public function getTable(): string
    {
        return Wirechat::formatTableName('reviews');
    }
}

final class RosterFixture extends Participant
{
    public function getTable(): string
    {
        return Wirechat::formatTableName('roster');
    }
}

it('uses the migrator connection, overridden tables, schema and both prefixes', function ($prefix, $namespace) {
    $default = DB::getDefaultConnection();
    $original = Schema::getIndexes(Wirechat::participantModelTable());
    $config = config('wirechat');
    config([
        'database.connections.group_index' => ['driver' => 'sqlite', 'database' => ':memory:', 'foreign_key_constraints' => true, 'prefix' => 'host_'],
        'wirechat.models.join_request' => ReviewQueueFixture::class,
        'wirechat.models.participant' => RosterFixture::class,
        'wirechat.table_prefix' => $namespace.$prefix,
        'wirechat.uses_uuid_for_conversations' => true,
    ]);
    Wirechat::resetTableNameCache();

    $migrator = app('migrator');
    $migrator->usingConnection('group_index', function () use ($migrator, $namespace, $prefix) {
        expect(DB::getDatabaseName())->toBe(':memory:')->and(DB::scalar('pragma foreign_keys'))->toBe(1)
            ->and(Schema::getTables())->toBeEmpty();
        if ($namespace !== '') {
            DB::statement("attach database ':memory:' as custom");
        }
        $migrator->getRepository()->createRepository();
        $roster = Wirechat::participantModelTable();
        $reviews = Wirechat::joinRequestModelTable();
        expect($roster)->toBe($namespace.$prefix.'roster')->and($reviews)->toBe($namespace.$prefix.'reviews');
        Schema::create($roster, function (Blueprint $t) {
            $t->id();
            $t->uuid('conversation_id');
            $t->timestamp('exited_at')->nullable();
        });
        Schema::create($reviews, function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('joinable_id');
            $t->string('joinable_type')->collation('NOCASE');
            $t->string('status');
            $t->timestamps();
        });
        $file = __DIR__.'/../../../database/migrations/2026_12_26_000002_add_wirechat_group_lookup_indexes.php';
        $original = [Schema::getIndexes($roster), Schema::getIndexes($reviews)];
        foreach (range(1, 2) as $attempt) {
            expect($migrator->run([$file]))->toHaveCount(1)
                ->and($migrator->run([$file]))->toBeEmpty();
            $names = [];
            foreach ([$roster => ['conversation_id', 'exited_at', 'id'], $reviews => ['joinable_id', 'joinable_type', 'status', 'created_at', 'id']] as $table => $columns) {
                $lookup = array_find(Schema::getIndexes($table), fn ($idx) => $idx['columns'] === $columns);
                expect($lookup)->not->toBeNull()->and(strlen($lookup['name']))->toBeLessThanOrEqual(63);
                $names[] = $lookup['name'];
            }
            expect(array_unique($names))->toHaveCount(2)
                ->and($migrator->rollback([$file], ['step' => 1]))->toHaveCount(1)
                ->and([Schema::getIndexes($roster), Schema::getIndexes($reviews)])->toBe($original);
        }
    });
    DB::purge('group_index');
    config(['wirechat' => $config]);
    Wirechat::resetTableNameCache();
    expect(DB::getDefaultConnection())->toBe($default)
        ->and(Schema::getIndexes('wirechat_participants'))->toBe($original);
})->with([
    ['chat_', ''],
    [str_repeat('long_', 11), ''],
    ['chat_', 'custom.'],
]);

it('accepts a subset installation without the review queue and without optional reactions', function () {
    config(['database.connections.group_partial' => ['driver' => 'sqlite', 'database' => ':memory:', 'foreign_key_constraints' => true]]);
    app('migrator')->usingConnection('group_partial', function () {
        expect(Schema::getTables())->toBeEmpty()->and(DB::scalar('pragma foreign_keys'))->toBe(1);
        Schema::create(Wirechat::participantModelTable(), function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('conversation_id');
            $table->timestamp('exited_at')->nullable();
        });
        foreach (['2026_12_25_000003_add_wirechat_lookup_indexes', '2026_12_26_000002_add_wirechat_group_lookup_indexes'] as $name) {
            $migration = require __DIR__.'/../../../database/migrations/'.$name.'.php';
            $migration->up();
            $migration->down();
        }
        expect(Schema::getIndexes(Wirechat::participantModelTable()))->toHaveCount(1)
            ->and(Schema::getTables())->toHaveCount(1);
    });
    DB::purge('group_partial');
});
