<?php

/**
 * Destructive tests run only in fresh, FK-enabled, private memory databases.
 * Prints a checkpoint to stderr before each DROP and a result per line to stdout.
 * Example: php tests/Performance/Teardown/series.php 100 1000 10000
 */
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Events\MigrationEnded;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Foundation\Application;
use Illuminate\Support\Facades\Facade;
use Wirechat\Wirechat\Facades\Wirechat;
use Wirechat\Wirechat\Tests\Performance\Schema\Fixture;

require dirname(__DIR__, 3).'/vendor/autoload.php';

function milliseconds(int $start): float
{
    return round((hrtime(true) - $start) / 1e6, 3);
}

function cpuMs(): float
{
    $usage = getrusage();

    return 1000 * ($usage['ru_utime.tv_sec'] + $usage['ru_stime.tv_sec'])
        + ($usage['ru_utime.tv_usec'] + $usage['ru_stime.tv_usec']) / 1000;
}

/** Compare two transient indexes at the same point in a fresh SQLite teardown. */
function replyCost(Fixture $fixture, array $files, array $result): array
{
    $db = $fixture->db;
    $names = array_reverse($fixture->migrator->getRepository()->getRan());
    $steps = array_search('2024_11_01_000004_create_wirechat_messages_table', $names, true);
    Fixture::check(is_int($steps) && $steps > 0, 'Unknown rollback boundary');
    Fixture::check(count($fixture->migrator->rollback($files, ['step' => $steps])) === $steps, 'Wrong rollback boundary');
    $messages = Wirechat::messageModelTable();
    $table = $db->getQueryGrammar()->wrapTable($messages);
    $drop = 'drop table if exists '.$table;
    $pages = fn () => $db->scalar('pragma page_count') - $db->scalar('pragma freelist_count');
    $result['page_size'] = $db->scalar('pragma page_size');
    $result['live_pages'] = $pages();
    $result['unindexed_plan'] = array_column($db->select('explain query plan '.$drop), 'detail');
    // Alternate order. Roll back each DDL pair to restore the same rows and free space.
    foreach ([false, true, true, false, false, true] as $partial) {
        $sql = "create index trial_reply on {$table} (reply_id)".($partial ? ' where reply_id is not null' : '');
        $db->beginTransaction();
        $start = hrtime(true);
        $db->statement($sql);
        $trial = ['sql' => $sql, 'build_ms' => milliseconds($start), 'added_pages' => $pages() - $result['live_pages']];
        $trial['plan'] = array_column($db->select('explain query plan '.$drop), 'detail');
        Fixture::check(array_any($trial['plan'], fn ($node) => str_contains($node, 'SEARCH') && str_contains($node, 'reply_id=')),
            'Refusing a potentially quadratic DROP in the index comparison');
        $start = hrtime(true);
        $db->statement($drop);
        $trial['drop_ms'] = milliseconds($start);
        $start = hrtime(true);
        $db->rollBack();
        $trial['undo_ms'] = milliseconds($start);
        Fixture::check($db->transactionLevel() === 0 && $pages() === $result['live_pages']
            && ! $db->getSchemaBuilder()->hasIndex($messages, 'trial_reply')
            && $db->table($messages)->count() === $result['messages']
            && $db->table($messages)->whereNotNull('reply_id')->count() === $result['reply_count'], 'DDL rollback failed');
        $result['trials'][] = $trial;
    }
    $result['integrity'] = $db->scalar('pragma integrity_check');
    Fixture::check($db->scalar('pragma foreign_keys') === 1 && $db->select('pragma foreign_key_check') === []
        && $result['integrity'] === 'ok', 'Integrity failure after index comparisons');

    return $result;
}

function seriesRun(array $files, int $rows, string $mode): array
{
    $mixed = in_array($mode, ['mixed', 'compare-mixed'], true);
    $fixture = new Fixture;
    $db = $fixture->db;
    Fixture::check(config('app.env') === 'testing' && $db->getName() === 'fixture' && $db->getDriverName() === 'sqlite'
        && $db->getDatabaseName() === ':memory:' && $db->selectOne('pragma database_list')->file === ''
        && $db->getConfig('host') === null && $db->getTablePrefix() === '' && Wirechat::tablePrefix() === 'wirechat_'
        && config('cache.default') === null && config('queue.default') === null && config('filesystems.default') === null
        && $db->getSchemaBuilder()->getTableListing(schemaQualified: false) === ['migrations']
        && $db->table('migrations')->count() === 0 && $db->scalar('pragma foreign_keys') === 1,
        'Expected isolated memory fixture with only an empty migration ledger');
    Fixture::check(count($fixture->migrator->run($files)) === count($files), 'Missing migrations');
    if ($mode === 'transaction') {
        $db->beginTransaction();
    }
    $fixture->seedMessages($rows);
    $messages = Wirechat::messageModelTable();
    if ($mixed) {
        $db->table($messages)->whereRaw('id % 10 = 0')->update(['reply_id' => $db->raw('id - 1')]);
    } elseif ($mode === 'compare-dense') {
        $db->table($messages)->where('id', '>', 1)->update(['reply_id' => $db->raw('id - 1')]);
    }
    $analyze = $mixed || $mode === 'analyzed' || str_starts_with($mode, 'compare');
    if ($analyze) {
        $db->statement('analyze');
    }
    Fixture::check($db->select('pragma foreign_key_check') === [], 'Initial references');
    $result = ['messages' => $rows, 'sqlite' => $db->scalar('select sqlite_version()'), 'fk' => $db->scalar('pragma foreign_keys'),
        'reply_count' => $db->table($messages)->whereNotNull('reply_id')->count(), 'analyze' => $analyze,
        'php' => PHP_VERSION, 'laravel' => Application::VERSION];

    if (str_starts_with($mode, 'compare')) {
        return replyCost($fixture, $files, $result);
    }

    if ($mode === 'transaction') {
        $start = hrtime(true);
        $db->rollBack();
        $result['transaction_rollback_ms'] = milliseconds($start);
        $result['remaining_messages'] = $db->table($messages)->count();
        $result['remaining_participants'] = $db->table(Wirechat::participantModelTable())->count();
        $result['remaining_conversations'] = $db->table(Wirechat::conversationModelTable())->count();
        $result['migrations'] = $db->table('migrations')->count();
        $result['integrity'] = $db->scalar('pragma integrity_check');
        Fixture::check($db->transactionLevel() === 0 && $result['migrations'] === count($files)
            && $db->select('pragma foreign_key_check') === [], 'Rollback changed the schema or left invalid references');

        return $result;
    }

    // Independent control. Dispose of the populated memory fixture without running any down().
    if ($mode === 'release') {
        $result['integrity'] = $db->scalar('pragma integrity_check');
        $app = app();
        $references = array_map(WeakReference::create(...), [$app, $fixture, $db, $db->getPdo()]);
        $start = hrtime(true);
        $db->disconnect();
        $result['disconnect_ms'] = milliseconds($start);
        $start = hrtime(true);
        $app->flush();
        Model::unsetConnectionResolver();
        Model::unsetEventDispatcher();
        Facade::clearResolvedInstances();
        Facade::setFacadeApplication(null);
        Application::setInstance(null);
        unset($app, $fixture, $db);
        gc_collect_cycles();
        $result['object_release_ms'] = milliseconds($start);
        $result['collected'] = array_map(fn (WeakReference $ref) => $ref->get() === null, $references);

        return $result;
    }

    // Time only rollback of one ordinary DML change. The destructive migrator run starts later.
    $db->beginTransaction();
    $db->table($messages)->where('id', 1)->update(['type' => 'trial']);
    $start = hrtime(true);
    $db->rollBack();
    $result['transaction_rollback_ms'] = milliseconds($start);
    Fixture::check($db->transactionLevel() === 0 && $db->table($messages)->where('id', 1)->value('type') === 'text', 'DML rollback');

    app('events')->listen(MigrationEnded::class, function (MigrationEnded $event) use (&$result) {
        if ($event->method === 'down') {
            $result['down_ms'][$event->name] = $event->duration;
        }
    });
    $db->listen(function (QueryExecuted $query) use (&$result) {
        if (preg_match('/^(drop|alter|create|pragma foreign_keys =|insert into .*temp)/i', $query->sql)) {
            $result['ddl'][] = ['sql' => $query->sql, 'ms' => $query->time];
        }
    });
    // Inspect at statement execution, after any changes made inside down().
    $db->beforeExecuting(function (string $sql) use ($db, &$result, $messages) {
        if (strtolower($sql) === 'drop table if exists '.$db->getQueryGrammar()->wrapTable($messages)) {
            $result['drop_plan'] = array_column($db->select('explain query plan '.$sql), 'detail');
            $result['indexes_at_drop'] = array_column($db->getSchemaBuilder()->getIndexes($messages), 'name');
            $result['fk_at_drop'] = $db->scalar('pragma foreign_keys');
            $result['transaction_level_at_drop'] = $db->transactionLevel();
            fwrite(STDERR, json_encode($result, JSON_THROW_ON_ERROR).PHP_EOL);
        }
    });
    $cpu = cpuMs();
    $start = hrtime(true);
    $rolledBack = $fixture->migrator->rollback($files);
    $result['total_ms'] = milliseconds($start);
    $result['cpu_ms'] = round(cpuMs() - $cpu, 3);
    $result['remaining_tables'] = $db->getSchemaBuilder()->getTableListing(schemaQualified: false);
    $result['integrity'] = $db->scalar('pragma integrity_check');
    Fixture::check(count($rolledBack) === count($files) && $result['remaining_tables'] === ['migrations']
        && $db->table('migrations')->count() === 0 && $result['integrity'] === 'ok'
        && $db->select('pragma foreign_key_check') === [] && $result['fk_at_drop'] === 1
        && $db->scalar('pragma foreign_keys') === 1 && $db->transactionLevel() === 0, 'Unexpected rollback state');
    $start = hrtime(true);
    $db->disconnect();
    $result['disconnect_ms'] = milliseconds($start);

    return $result;
}

$files = glob(dirname(__DIR__, 3).'/database/migrations/*_*.php');
$arguments = array_slice($argv ?? [], 1);
Fixture::check($arguments !== [], 'Provide at least one benchmark size');
foreach ($arguments as $argument) {
    [$rows, $mode] = array_pad(explode(':', $argument, 2), 2, 'default');
    Fixture::check(in_array($rows, ['100', '1000', '10000', '50000', '100000', '200000'], true)
        && in_array($mode, ['default', 'mixed', 'analyzed', 'release', 'transaction', 'compare', 'compare-mixed', 'compare-dense'], true),
        'Expected a size with optional :mixed, :analyzed, :release, :transaction, :compare, :compare-mixed or :compare-dense');
    $result = seriesRun($files, (int) $rows, $mode);
    $start = hrtime(true);
    gc_collect_cycles();
    $result['collect_cycles_ms'] = milliseconds($start);
    echo json_encode($result, JSON_THROW_ON_ERROR).PHP_EOL;
    fflush(STDOUT);
}
