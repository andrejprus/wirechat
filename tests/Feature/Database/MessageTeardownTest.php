<?php

use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Database\QueryException;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Wirechat\Wirechat\Facades\Wirechat;

beforeEach(function () {
    config(['database.connections.teardown' => [
        'driver' => 'sqlite', 'database' => ':memory:', 'foreign_key_constraints' => true, 'prefix' => 'host_',
    ], 'wirechat.table_prefix' => 'chat_']);
    Wirechat::resetTableNameCache();
    DB::setDefaultConnection('teardown');
    expect(DB::scalar('pragma foreign_keys'))->toBe(1)
        ->and(Schema::getTables())->toBeEmpty();

    foreach (['000001_create_wirechat_conversations', '000003_create_wirechat_participants', '000004_create_wirechat_messages'] as $name) {
        $this->migration = require __DIR__.'/../../../database/migrations/2024_11_01_'.$name.'_table.php';
        $this->migration->up();
    }

    $this->messages = Wirechat::messageModelTable();
    DB::table(Wirechat::conversationModelTable())->insert(['type' => 'group']);
    DB::table(Wirechat::participantModelTable())->insert([
        'conversation_id' => 1, 'role' => 'participant', 'participantable_id' => 1, 'participantable_type' => 'reader',
    ]);
    DB::table($this->messages)->insert(array_fill(0, 250, ['conversation_id' => 1, 'participant_id' => 1]));
    DB::statement('analyze');
});

afterEach(function () {
    DB::setDefaultConnection('testbench');
    DB::purge('teardown');
    config(['wirechat.table_prefix' => 'wirechat_']);
    Wirechat::resetTableNameCache();
});

it('keeps the self-reference searchable until SQLite finishes dropping the message table', function () {
    $plans = [];
    $db = DB::connection();
    $table = $db->getQueryGrammar()->wrapTable($this->messages);
    $hostName = 'wc_drop_replies_'.hash('xxh3', $table);
    Schema::table(Wirechat::conversationModelTable(), fn (Blueprint $t) => $t->index('type', $hostName));
    $db->beforeExecuting(function (string $sql) use ($db, $table, &$plans) {
        if (str_starts_with($sql, 'drop table')) {
            $plans[] = array_column($db->select("explain query plan drop table if exists {$table}"), 'detail');
        }
    });
    $this->migration->down();

    expect($plans)->toHaveCount(1)
        ->and(implode("\n", $plans[0]))->toMatch('/SEARCH .*reply_id=\?/')
        ->and(Schema::hasTable($this->messages))->toBeFalse()
        ->and(Schema::hasIndex(Wirechat::conversationModelTable(), $hostName))->toBeTrue()
        ->and(DB::scalar('pragma foreign_keys'))->toBe(1)
        ->and(DB::select('pragma foreign_key_check'))->toBeEmpty();
});

it('rolls back the temporary lookup if a host constraint prevents the drop', function () {
    Schema::create('pins', function (Blueprint $t) {
        $t->foreignId('message_id')->constrained($this->messages)->restrictOnDelete();
    });
    DB::table('pins')->insert(['message_id' => 1]);
    $indexes = Schema::getIndexes($this->messages);
    $temporary = [];
    DB::listen(function (QueryExecuted $event) use (&$temporary) {
        if (str_starts_with($event->sql, 'create index')) {
            $temporary[] = $event->sql;
        }
    });

    expect(fn () => $this->migration->down())->toThrow(QueryException::class, 'FOREIGN KEY')
        ->and($temporary)->toHaveCount(1)
        ->and(Schema::getIndexes($this->messages))->toBe($indexes)
        ->and(DB::table($this->messages)->count())->toBe(250)
        ->and(DB::table('pins')->value('message_id'))->toBe(1)
        ->and(DB::select('pragma foreign_key_check'))->toBeEmpty();
});

it('restores SQLite after a deferred host constraint rejects the commit', function () {
    $db = DB::connection();
    $messages = $db->getQueryGrammar()->wrapTable($this->messages);
    DB::statement("create table host_pins(message_id integer references {$messages}(id) deferrable initially deferred)");
    DB::table('pins')->insert(['message_id' => 1]);
    $indexes = Schema::getIndexes($this->messages);

    expect(fn () => $this->migration->down())->toThrow(PDOException::class, 'FOREIGN KEY')
        ->and($db->transactionLevel())->toBe(0)
        ->and($db->getPdo()->inTransaction())->toBeFalse()
        ->and(Schema::getIndexes($this->messages))->toBe($indexes)
        ->and(DB::table($this->messages)->count())->toBe(250)
        ->and(DB::table('pins')->value('message_id'))->toBe(1)
        ->and(DB::select('pragma foreign_key_check'))->toBeEmpty();

    $db->transaction(fn () => DB::table('pins')->insert(['message_id' => 2]));
    expect(DB::table('pins')->count())->toBe(2);
});

it('keeps an outer host transaction active on a restrictive foreign key', function () {
    Schema::create('pins', function (Blueprint $t) {
        $t->foreignId('message_id')->constrained($this->messages)->restrictOnDelete();
    });
    $db = DB::connection();
    $db->beginTransaction();
    DB::table('pins')->insert(['message_id' => 2]);

    try {
        expect(fn () => $this->migration->down())->toThrow(QueryException::class, 'FOREIGN KEY')
            ->and($db->transactionLevel())->toBe(1)
            ->and($db->getPdo()->inTransaction())->toBeTrue()
            ->and(DB::table('pins')->count())->toBe(1)
            ->and(DB::table($this->messages)->count())->toBe(250)
            ->and(DB::select('pragma foreign_key_check'))->toBeEmpty();
    } finally {
        $db->rollBack();
    }
    expect(DB::table('pins')->count())->toBe(0);
});
