<?php

/**
 * One file, one run. Examples: php tests/Performance/Teardown/writers.php delete 2
 * and php tests/Performance/Teardown/writers.php wal 8. No database argument.
 */
use App\Models\User;
use Illuminate\Auth\RequestGuard;
use Illuminate\Database\Connection;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Database\QueryException;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Application;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Translation\ArrayLoader;
use Illuminate\Translation\Translator;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Wirechat\Wirechat\Facades\Wirechat;
use Wirechat\Wirechat\Models\Conversation;
use Wirechat\Wirechat\Panel;
use Wirechat\Wirechat\PanelRegistry;
use Wirechat\Wirechat\Support\LiveUpdates;
use Wirechat\Wirechat\Support\WriteTransaction;
use Wirechat\Wirechat\Tests\Performance\Schema\Fixture;

require dirname(__DIR__, 3).'/vendor/autoload.php';

const HISTORY = 50000;
const PAST_MEMBERS = 20000;
const SENDS = 12;

/** Build a minimal Laravel container with no host bootstrap or inherited database settings. */
function connectWriters(string $dir, int $workers): array
{
    $path = $dir.'/test.sqlite';
    Fixture::check(realpath($path) === $path && (fileperms($dir) & 077) === 0, 'Expected a private database fixture');
    $fixture = new Fixture(prefix: 'trial_');
    config([
        'database.default' => 'writers',
        'database.connections.writers' => ['driver' => 'sqlite', 'database' => $path, 'foreign_key_constraints' => true],
        'queue.default' => 'sync', 'cache.default' => 'array', 'broadcasting.default' => 'null',
        'filesystems.default' => 'probe', 'filesystems.disks.probe' => ['driver' => 'local', 'root' => $dir],
        'wirechat.storage.disk' => 'probe', 'wirechat.encryption.enabled' => false,
    ]);
    $db = DB::connection();
    Fixture::check(config('app.env') === 'testing' && $db->getName() === 'writers' && $db->getDriverName() === 'sqlite'
        && $db->getDatabaseName() === $path && $db->getConfig('host') === null && $db->getTablePrefix() === ''
        && $db->selectOne('pragma database_list')->file === $path && Wirechat::tablePrefix() === 'trial_'
        && $db->scalar('pragma foreign_keys') === 1 && config('cache.default') === 'array' && config('queue.default') === 'sync'
        && config('filesystems.disks.probe.root') === $dir, 'Wrong database or service configuration');

    $panels = new PanelRegistry;
    $panels->register(Panel::make()->id('writers')->default()->broadcasting(false)->maxGroupMembers($workers + 1));
    app()->instance(PanelRegistry::class, $panels);
    app()->instance(LiveUpdates::class, new LiveUpdates);
    app()->instance('translator', new Translator(new ArrayLoader, 'en'));

    return [$db, $fixture];
}

/** Start at the 13-file schema so only the Phase 07 indexes compete with writers. */
function seedWriters(string $dir, int $workers, string $journal): void
{
    [$db, $fixture] = connectWriters($dir, $workers);
    Fixture::check($db->getSchemaBuilder()->getTables() === [], 'Database is not empty');
    if ($journal === 'wal') {
        $db->statement('pragma journal_mode = wal');
    }
    $fixture->migrator->getRepository()->createRepository();
    $files = $fixture->migrator->getMigrationFiles($fixture->path);
    $fixture->migrator->run(array_filter($files, fn ($name) => $name < '2026_12_26_000002', ARRAY_FILTER_USE_KEY));
    $db->getSchemaBuilder()->create('users', fn (Blueprint $table) => $table->id());
    $db->getSchemaBuilder()->create('control', fn (Blueprint $table) => $table->id());
    $db->statement('with recursive n(i) as (select 1 union all select i+1 from n where i < ?)
        insert into users (id) select i from n', [2 * $workers + PAST_MEMBERS]);

    // 1 receives messages. 2 has one place left. 3 holds the participants to delete.
    foreach ([1, 2, 3] as $chat) {
        $db->table(Wirechat::conversationModelTable())->insert(['id' => $chat, 'type' => 'group']);
        $db->table(Wirechat::groupModelTable())->insert(['id' => $chat, 'conversation_id' => $chat]);
        foreach (range(1, $workers + (int) ($chat === 3)) as $user) {
            $id = $db->table(Wirechat::participantModelTable())->insertGetId([
                'conversation_id' => $chat, 'participantable_type' => (new User)->getMorphClass(),
                'participantable_id' => $user, 'role' => $user === ($chat === 3 ? $workers + 1 : 1) ? 'owner' : 'participant',
            ]);
            if ($chat === 3 && $user <= $workers) {
                $message = $db->table(Wirechat::messageModelTable())->insertGetId(['participant_id' => $id, 'conversation_id' => 3]);
                $db->table(Wirechat::messageReactionModelTable())->insert(['message_id' => $message, 'participant_id' => $id, 'emoji' => '✨']);
            }
        }
    }
    // A long membership history with requests to rejoin. All identities exist.
    $type = (new User)->getMorphClass();
    $past = $db->table('users')->where('id', '>', 2 * $workers);
    $db->table(Wirechat::participantModelTable())->insertUsing(
        ['conversation_id', 'participantable_id', 'participantable_type', 'role', 'exited_at'],
        (clone $past)->selectRaw("1, id, ?, 'participant', '2025-01-01 00:00:00'", [$type])
    );
    $db->table(Wirechat::joinRequestModelTable())->insertUsing(
        ['joinable_id', 'joinable_type', 'requester_id', 'requester_type', 'created_at'],
        $past->selectRaw("1, ?, id, ?, '2026-01-01 00:00:00'", [Wirechat::groupModel()->getMorphClass(), $type])
    );
    $messages = $db->getQueryGrammar()->wrapTable(Wirechat::messageModelTable());
    $db->statement("with recursive n(i) as (select 1 union all select i+1 from n where i < ?)
        insert into {$messages} (conversation_id, participant_id, created_at)
        select 1, 1, '2026-01-01 00:00:00' from n", [HISTORY]);
    Fixture::check($db->select('pragma foreign_key_check') === [], 'Invalid references before writing');
}

function barrier(string $dir, string $label, int $worker, int $workers): void
{
    touch("$dir/$label-$worker");
    $deadline = hrtime(true) + 30_000_000_000;
    while (count(glob("$dir/$label-*")) < $workers) {
        Fixture::check(hrtime(true) < $deadline, 'Writer barrier timeout');
        usleep(300);
    }
}

function writerPragmas(Connection $db): array
{
    $values = [];
    foreach (['foreign_keys', 'journal_mode', 'synchronous', 'busy_timeout', 'page_size'] as $name) {
        $values[$name] = $db->scalar("pragma $name");
    }

    return $values;
}

function writer(string $dir, int $worker, int $workers, string $journal): array
{
    [$db, $fixture] = connectWriters($dir, $workers);
    $pragmas = writerPragmas($db);
    Fixture::check($pragmas['journal_mode'] === $journal && $db->table('migrations')->count() === 13, 'Wrong start state');
    $user = User::query()->findOrFail($worker);
    $candidate = User::query()->findOrFail($workers + $worker);
    app()->instance('auth', new RequestGuard(fn () => $user, Request::create('/')));
    [$chat, $capacity, $remove] = Conversation::query()->orderBy('id')->get()->all();
    $member = $remove->participant($user);
    $starts = 0;
    $locks = $operations = $ddl = [];
    $ddlStart = null;
    // Count outer transaction attempts only. Nested calls use savepoints.
    $db->beforeStartingTransaction(function (Connection $db) use (&$starts) {
        $starts += (int) ($db->transactionLevel() === 0);
    });
    $db->beforeExecuting(function (string $sql) use (&$ddlStart) {
        if (str_starts_with($sql, 'create index ')) {
            $ddlStart = hrtime(true);
        }
    });
    $db->listen(function (QueryExecuted $query) use (&$locks, &$ddl, &$ddlStart) {
        if (str_starts_with($query->sql, 'update ') && str_contains($query->sql, '1 = 0') && $query->connection->transactionLevel() === 1) {
            $locks[] = $query->time;
        }
        if (preg_match('/^create index "([^"]+)"/i', $query->sql, $match)) {
            $ddl[$match[1]] = [$query->time, $ddlStart, hrtime(true)];
            $ddlStart = null;
        }
    });
    $measure = function (string $stage, Closure $run) use (&$operations, &$starts, &$locks, $db): void {
        $attempt = $starts;
        $first = count($locks);
        $start = hrtime(true);
        $status = 'ok';
        try {
            $run();
        } catch (HttpException $e) {
            Fixture::check($stage === 'capacity' && $e->getStatusCode() === 422
                && str_contains($e->getMessage(), 'members_limit_error'), 'Unexpected operation refusal');
            $status = 'full';
        } catch (QueryException $e) {
            if (($e->errorInfo[1] & 255) !== 5) {
                throw $e;
            }
            $status = 'busy';
        }
        $stop = hrtime(true);
        Fixture::check($db->transactionLevel() === 0, 'Leaked transaction');
        $operations[] = [$stage, $status, $start, $stop, $starts - $attempt, $locks[$first] ?? null];
    };

    barrier($dir, 'start', $worker, $workers);
    if ($worker === 1) {
        $measure('migrate', fn () => $fixture->install());
    } else {
        for ($i = 1; $i <= SENDS; $i++) {
            $measure('building', fn () => WriteTransaction::run($chat, fn () => $user->sendMessageTo($chat, "build-$worker-$i")));
        }
    }
    barrier($dir, 'built', $worker, $workers);
    if ($worker !== 1) {
        for ($i = 1; $i <= SENDS; $i++) {
            $measure('steady', fn () => WriteTransaction::run($chat, fn () => $user->sendMessageTo($chat, "steady-$worker-$i")));
        }
    }
    barrier($dir, 'capacity', $worker, $workers);
    $measure('capacity', fn () => $capacity->addParticipant($candidate));
    barrier($dir, 'messages', $worker, $workers);
    for ($i = 1; $i <= SENDS; $i++) {
        $measure('send', fn () => $user->sendMessageTo($chat, "send-$worker-$i"));
        $measure('media', fn () => WriteTransaction::run($chat, function () use ($chat, $user, $worker, $i) {
            $tag = "file-$worker-$i";
            $message = $user->sendMessageTo($chat, $tag);
            $message->attachment()->create([
                'file_name' => $tag, 'file_path' => $tag, 'original_name' => $tag,
                'url' => '/'.$tag, 'mime_type' => 'image/png', 'meta' => ['width' => 100],
            ]);
            $chat->markAsRead($user);
        }));
    }

    barrier($dir, 'remove', $worker, $workers);
    $measure('remove', fn () => WriteTransaction::run($remove, fn () => $member->delete()));

    // Positive control. Every reader holds the same snapshot before attempting a write.
    barrier($dir, 'control', $worker, $workers);
    $measure('control', fn () => $db->transaction(function () use ($db, $dir, $worker, $workers) {
        $db->table('control')->count();
        barrier($dir, 'read', $worker, $workers);
        $db->table('control')->insert(['id' => $worker]);
    }));

    return compact('pragmas', 'operations', 'ddl');
}

/** Reserve a writer on a separate connection until the first attempt times out. */
function checkRetry(Connection $db): array
{
    config(['database.connections.holder' => config('database.connections.writers')]);
    $holder = DB::connection('holder');
    $parent = Conversation::query()->findOrFail(1);
    $holder->beginTransaction();
    $holder->table(Wirechat::conversationModelTable())->whereRaw('1 = 0')->update(['type' => 'private']);
    $db->statement('pragma busy_timeout = 25');
    $attempts = 0;
    $db->beforeStartingTransaction(function () use ($holder, &$attempts) {
        if (++$attempts === 2) {
            $holder->rollBack();
        }
    });
    $start = hrtime(true);
    WriteTransaction::run($parent, fn () => $db->table('control')->insert(['id' => 100]));
    $duration = round((hrtime(true) - $start) / 1e6, 3);
    Fixture::check($attempts === 2 && $db->table('control')->where('id', 100)->count() === 1, 'Retry failed');

    return ['attempts' => $attempts, 'ms' => $duration];
}

function verifyWriters(string $dir, int $workers): array
{
    [$db, $fixture] = connectWriters($dir, $workers);
    $messages = Wirechat::messageModelTable();
    $people = Wirechat::participantModelTable();
    $files = Wirechat::attachmentModelTable();
    $requests = Wirechat::joinRequestModelTable();
    $pragmas = writerPragmas($db);
    $integrity = [
        'messages' => $db->table($messages)->where('conversation_id', 1)->count(),
        'tags' => $db->table($messages)->distinct()->count('body'),
        'attachments' => $db->table($files)->count(),
        'linked_files' => $db->table("$files as f")->join("$messages as m", 'm.id', '=', 'f.attachable_id')
            ->where('f.attachable_type', Wirechat::messageModel()->getMorphClass())
            ->whereColumn('f.file_name', 'm.body')->where('f.meta->width', 100)->count(),
        'read_markers' => $db->table($people)->where('conversation_id', 1)->whereNotNull('conversation_read_at')->count(),
        'past_members' => $db->table($people)->whereNotNull('exited_at')->count(),
        'rejoin_requests' => $db->table("$requests as r")->join("$people as p", 'r.requester_id', '=', 'p.participantable_id')
            ->whereColumn('r.requester_type', 'p.participantable_type')->whereNotNull('p.exited_at')
            ->where('p.conversation_id', 1)->where('r.joinable_id', 1)->where('r.joinable_type', Wirechat::groupModel()->getMorphClass())->count(),
        'members' => $db->table($people)->where('conversation_id', 2)->count(),
        'remaining_participants' => $db->table($people)->where('conversation_id', 3)->count(),
        'remaining_messages' => $db->table($messages)->where('conversation_id', 3)->count(),
        'remaining_reactions' => $db->table(Wirechat::messageReactionModelTable())->count(),
        'control_writes' => $db->table('control')->count(),
        'pending_migrations' => array_values(array_diff(array_keys($fixture->migrator->getMigrationFiles($fixture->path)),
            $fixture->migrator->getRepository()->getRan())),
    ];
    $retry = checkRetry($db);
    $integrity['orphans'] = count($db->select('pragma foreign_key_check'));
    $integrity['sqlite'] = $db->scalar('pragma integrity_check');

    return compact('pragmas', 'integrity', 'retry') + [
        'sqlite' => $db->scalar('select sqlite_version()'), 'laravel' => Application::VERSION,
        'migrations' => $fixture->migrator->getRepository()->getRan(),
    ];
}

$journal = $argv[1] ?? '';
$workers = $argv[2] ?? '';
Fixture::check(in_array($journal, ['delete', 'wal'], true) && in_array($workers, ['2', '4', '8'], true), 'Expected delete|wal and 2|4|8');
$workers = (int) $workers;
Fixture::check(function_exists('pcntl_fork') && function_exists('posix_kill'), 'Requires CLI pcntl and posix');
$tmp = realpath(sys_get_temp_dir());
Fixture::check($tmp !== false && is_writable($tmp), 'Expected a writable temporary directory');
$dir = $tmp.'/wirechat-p7-'.bin2hex(random_bytes(12));
Fixture::check(mkdir($dir, 0700), 'Cannot create private fixture directory');
$children = [];
try {
    fclose(fopen($dir.'/test.sqlite', 'x'));
    seedWriters($dir, $workers, $journal);
    // Never fork with a live SQLite connection.
    DB::purge('fixture');
    DB::purge('writers');
    Fixture::check(DB::getConnections() === [], 'Connection still cached at fork');
    gc_collect_cycles();
    for ($i = 1; $i <= $workers; $i++) {
        $pid = pcntl_fork();
        Fixture::check($pid !== -1, 'Could not fork worker');
        if ($pid === 0) {
            try {
                pcntl_alarm(90);
                $data = writer($dir, $i, $workers, $journal);
                file_put_contents("$dir/$i.json", json_encode($data, JSON_THROW_ON_ERROR));
                exit(0);
            } catch (Throwable $e) {
                fwrite(STDERR, $e.PHP_EOL);
                exit(1);
            }
        }
        $children[$pid] = $i;
    }

    $samples = [];
    foreach ($children as $pid => $i) {
        Fixture::check(pcntl_waitpid($pid, $status) === $pid, 'Could not reap worker');
        unset($children[$pid]);
        Fixture::check(pcntl_wifexited($status) && pcntl_wexitstatus($status) === 0, 'Worker failed');
        $samples[] = json_decode(file_get_contents("$dir/$i.json"), true, flags: JSON_THROW_ON_ERROR);
    }
    $result = verifyWriters($dir, $workers);
    Fixture::check(array_all($samples, fn (array $sample) => $sample['pragmas'] === $result['pragmas']), 'Inconsistent worker settings');
    DB::purge('holder');
    DB::purge('writers');
    echo json_encode(compact('workers', 'samples') + $result + ['php' => PHP_VERSION, 'history' => HISTORY, 'past_members' => PAST_MEMBERS,
        'sends' => SENDS], JSON_THROW_ON_ERROR).PHP_EOL;
} finally {
    foreach ($children as $pid => $i) {
        posix_kill($pid, SIGTERM);
        pcntl_waitpid($pid, $status);
    }
    foreach (glob($dir.'/*') as $file) {
        unlink($file);
    }
    rmdir($dir);
}
