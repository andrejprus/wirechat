<?php

namespace Wirechat\Wirechat\Tests\Performance\Teardown;

use Illuminate\Database\Events\MigrationEnded;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Wirechat\Wirechat\Facades\Wirechat;
use Wirechat\Wirechat\Tests\TestCase;

/** Optional Testbench teardown trace. Only runs when called by path. */
final class FrameworkTest extends TestCase
{
    private array $timings = [];

    #[\Override]
    protected function defineEnvironment($app): void
    {
        parent::defineEnvironment($app);
        $app['config']->set('database.connections.testbench.foreign_key_constraints', true);
    }

    #[\Override]
    protected function defineDatabaseMigrations(): void
    {
        $db = DB::connection();
        $this->assertTrue(app()->environment('testing'));
        $this->assertSame('testbench', $db->getName());
        $this->assertSame('sqlite', $db->getDriverName());
        $this->assertSame(':memory:', $db->getDatabaseName());
        $this->assertSame('', $db->selectOne('pragma database_list')->file);
        $this->assertNull($db->getConfig('host'));
        $this->assertSame('', $db->getTablePrefix());
        $this->assertSame('wirechat_', Wirechat::tablePrefix());
        $this->assertSame(1, $db->scalar('pragma foreign_keys'));
        $this->assertSame([], $db->getSchemaBuilder()->getTables());
        $this->assertSame('array', config('cache.default'));
        $this->assertSame('sync', config('queue.default'));
        $this->assertSame('public', config('filesystems.default'));
        $this->assertStringStartsWith(dirname(__DIR__, 3).'/vendor/', storage_path());
        parent::defineDatabaseMigrations();
    }

    public function test_teardown_trace(): void
    {
        $rows = (int) (getenv('WIRECHAT_TEARDOWN_ROWS') ?: 1000);
        $this->assertContains($rows, [100, 1000, 10000, 50000, 100000, 200000]);
        DB::table(Wirechat::conversationModelTable())->insert(['id' => 1, 'type' => 'group']);
        DB::table(Wirechat::participantModelTable())->insert([
            'id' => 1, 'conversation_id' => 1, 'role' => 'owner', 'participantable_type' => 'x', 'participantable_id' => 1,
        ]);
        $table = DB::connection()->getQueryGrammar()->wrapTable(Wirechat::messageModelTable());
        DB::statement("with recursive n(i) as (select 1 union all select i+1 from n where i < ?)
            insert into {$table} (conversation_id, participant_id, type, body) select 1, 1, 'text', 'x' from n", [$rows]);
        $this->assertSame($rows, DB::table(Wirechat::messageModelTable())->count());
        $this->assertSame([], DB::select('pragma foreign_key_check'));
        $this->timings = ['rows' => $rows, 'foreign_keys' => DB::scalar('pragma foreign_keys')];
        Event::listen(MigrationEnded::class, function (MigrationEnded $event) {
            if ($event->method === 'down') {
                $this->timings['down_ms'][$event->name] = $event->duration;
            }
        });
        DB::listen(function (QueryExecuted $query) use ($table) {
            if ($query->sql === 'drop table if exists '.$table) {
                $this->timings['drop_ms'] = $query->time;
            }
        });
    }

    #[\Override]
    protected function callBeforeApplicationDestroyedCallbacks(): void
    {
        $start = hrtime(true);
        parent::callBeforeApplicationDestroyedCallbacks();
        $this->timings['callbacks_ms'] = round((hrtime(true) - $start) / 1e6, 3);
    }

    #[\Override]
    protected function tearDownInteractsWithMigrations(): void
    {
        $start = hrtime(true);
        parent::tearDownInteractsWithMigrations();
        $this->timings['migrators_ms'] = round((hrtime(true) - $start) / 1e6, 3);
        $this->timings['migrations_left'] = DB::table('migrations')->count();
        $this->timings['integrity'] = DB::scalar('pragma integrity_check');
        $this->timings['violations'] = count(DB::select('pragma foreign_key_check'));
    }

    #[\Override]
    protected function tearDown(): void
    {
        $start = hrtime(true);
        parent::tearDown();
        $this->timings['teardown_ms'] = round((hrtime(true) - $start) / 1e6, 3);
        fwrite(STDERR, 'TEARDOWN '.json_encode($this->timings, JSON_THROW_ON_ERROR).PHP_EOL);
        $this->assertArrayHasKey('drop_ms', $this->timings);
        $this->assertSame(0, $this->timings['migrations_left']);
        $this->assertSame('ok', $this->timings['integrity']);
        $this->assertSame(0, $this->timings['violations']);
    }
}
