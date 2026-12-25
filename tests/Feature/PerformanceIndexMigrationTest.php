<?php

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Schema;
use Wirechat\Wirechat\Facades\Wirechat;

function performanceIndexMigration(): object
{
    return include __DIR__.'/../../database/migrations/2026_12_25_000002_add_wirechat_performance_indexes.php';
}

/** @return array<string, array{string, list<string>}> */
function performanceIndexes(): array
{
    return [
        'groups_conv_idx' => [Wirechat::groupModelTable(), ['conversation_id']],
        'participants_morph_idx' => [Wirechat::participantModelTable(), ['participantable_id', 'participantable_type']],
        'messages_conv_date_idx' => [Wirechat::messageModelTable(), ['conversation_id', 'created_at', 'id']],
        'messages_reply_idx' => [Wirechat::messageModelTable(), ['reply_id']],
    ];
}

it('adds the indexes, can run again and removes only them', function () {
    performanceIndexMigration()->up();

    foreach (performanceIndexes() as $name => [$table]) {
        expect(Schema::hasIndex($table, Wirechat::formatTableName($name)))->toBeTrue($name);
    }

    performanceIndexMigration()->down();

    foreach (performanceIndexes() as $name => [$table, $columns]) {
        expect(Schema::hasIndex($table, $columns))->toBeFalse($name);
    }

    expect(Schema::hasIndex(Wirechat::messageModelTable(), ['conversation_id']))->toBeTrue();
});

it('leaves an existing index on the same columns alone', function () {
    performanceIndexMigration()->down();
    Schema::table(Wirechat::groupModelTable(), fn (Blueprint $table) => $table->index('conversation_id', 'host_index'));

    performanceIndexMigration()->up();
    performanceIndexMigration()->down();

    expect(Schema::hasIndex(Wirechat::groupModelTable(), 'host_index'))->toBeTrue()
        ->and(Schema::hasIndex(Wirechat::groupModelTable(), Wirechat::formatTableName('groups_conv_idx')))->toBeFalse();
});

it('works with a table prefix and UUID conversations', function () {
    // Some index names of the older migrations are fixed, so the default tables must go first.
    Schema::disableForeignKeyConstraints();
    foreach (['participants', 'messages', 'conversations', 'groups'] as $table) {
        Schema::drop(Wirechat::formatTableName($table));
    }

    Config::set('wirechat.table_prefix', 'other_');
    Config::set('wirechat.uses_uuid_for_conversations', true);
    Wirechat::resetTableNameCache();

    foreach (['000001_create_wirechat_conversations', '000003_create_wirechat_participants', '000004_create_wirechat_messages', '000007_create_wirechat_groups'] as $migration) {
        (include __DIR__."/../../database/migrations/2024_11_01_{$migration}_table.php")->up();
    }

    performanceIndexMigration()->up();

    expect(Schema::getColumnType(Wirechat::messageModelTable(), 'conversation_id'))->toBe('varchar');

    foreach (performanceIndexes() as $name => [$table]) {
        expect($table)->toStartWith('other_')
            ->and(Schema::hasIndex($table, 'other_'.$name))->toBeTrue($name);
    }
});

afterEach(fn () => Wirechat::resetTableNameCache());
