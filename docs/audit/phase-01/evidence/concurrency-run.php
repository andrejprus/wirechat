<?php

/**
 * Audit evidence (Phase 01): several OS processes writing to one file SQLite
 * database through the package API. Writes metrics/concurrency.json.
 *
 *   WIRECHAT_ROOT=<checkout with vendor> php concurrency-run.php <scratch dir> [out.json]
 *   (worker mode, used by the script itself: concurrency-run.php --worker <spec.json>)
 */

use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Wirechat\Wirechat\Facades\Wirechat;
use Wirechat\Wirechat\Jobs\DeleteConversationJob;
use Wirechat\Wirechat\Livewire\Chat\Chat;
use Wirechat\Wirechat\PanelRegistry;

require __DIR__.'/harness-boot.php';

const VARIANTS = [
    'stock' => [],
    'wal_busy5000' => ['journal_mode' => 'WAL', 'busy_timeout' => 5000],
];

function wait_for(Closure $ready): void
{
    $until = microtime(true) + 180;
    while (! $ready()) {
        if (microtime(true) > $until) {
            fwrite(STDERR, "barrier timeout\n");
            exit(3);
        }
        usleep(500);
        clearstatcache();
    }
}

function pragmas(): array
{
    $out = [];
    foreach (['busy_timeout', 'journal_mode', 'synchronous', 'foreign_keys'] as $name) {
        $out[$name] = array_values((array) DB::select("pragma $name")[0])[0];
    }

    return $out;
}

function error_key(Throwable $e): string
{
    $previous = $e instanceof PDOException ? $e : $e->getPrevious();
    $info = $previous instanceof PDOException && $previous->errorInfo ? ' ['.$previous->errorInfo[1].' '.$previous->errorInfo[2].']' : '';

    return class_basename($e).$info.($info === '' ? ': '.substr(preg_replace('#/\S+#', '<path>', $e->getMessage()), 0, 120) : '');
}

function chat_component(User $user, int $conversation)
{
    Auth::login($user);

    return Livewire::actingAs($user)->test(Chat::class, ['conversation' => $conversation, 'panel' => 'test']);
}

function worker(array $spec): void
{
    audit_boot($spec['db'], VARIANTS[$spec['variant']]);
    $w = $spec['worker'];
    $scenario = $spec['scenario'];
    $pragmas = pragmas();
    $ops = [];
    $returned = [];
    $component = null;
    $user = User::query()->findOrFail($spec['user']);
    Auth::login($user);
    $conversation = $spec['conversation'] ? Wirechat::conversationModelClass()::query()->findOrFail($spec['conversation']) : null;

    if (in_array($scenario, ['ui_send', 'react_distinct', 'react_same_user', 'pending_request_tabs'], true)) {
        $component = chat_component($user, $spec['conversation']);
    }

    touch("{$spec['dir']}/ready.$w");
    wait_for(fn () => file_exists("{$spec['dir']}/go"));

    $do = function (string $tag, Closure $act) use (&$ops) {
        $start = microtime(true);
        $error = null;
        try {
            $act();
        } catch (Throwable $e) {
            $error = error_key($e);
        }
        $ops[] = ['tag' => $tag, 'start' => $start, 'end' => microtime(true), 'error' => $error];
    };

    $call = function (string $method, array $args = [], array $set = []) use (&$component) {
        Cache::flush(); // the chat's 60 per minute limiter is not under test
        foreach ($set as $key => $value) {
            $component->set($key, $value);
        }
        $component->call($method, ...$args);
        $response = \Livewire\invade($component)->lastState->getResponse();
        if ($response->getStatusCode() >= 400) {
            throw $response->exception ?? new RuntimeException('HTTP '.$response->getStatusCode());
        }
    };

    switch ($scenario) {
        case 'send':
            foreach (range(1, 100) as $i) {
                $do("m-$w-$i", fn () => $user->sendMessageTo($conversation, "m-$w-$i"));
            }
            break;
        case 'ui_send':
            foreach (range(1, 25) as $i) {
                $do("m-$w-$i", fn () => $call('sendMessage', [], ['body' => "m-$w-$i"]));
            }
            break;
        case 'react_distinct':
            // Two passes with different emojis: the second replaces the first, nothing toggles off.
            foreach ([0, 1] as $pass) {
                foreach ($spec['messages'] as $n => $id) {
                    $do("r-$w-$pass-$n", fn () => $call('reactToMessage', [encrypt($id), AuditPanelProvider::EMOJIS[$pass]]));
                }
            }
            break;
        case 'react_same_user':
            foreach ($spec['messages'] as $n => $id) {
                wait_round($spec, "s$n");
                $do("r-$w-$n", fn () => $call('reactToMessage', [encrypt($id), AuditPanelProvider::EMOJIS[$w]]));
            }
            break;
        case 'send_and_read':
            foreach (range(1, 60) as $i) {
                $do("m-$w-$i", fn () => $user->sendMessageTo($conversation, "m-$w-$i"));
                $do("read-$w-$i", fn () => $conversation->markAsRead($user));
            }
            break;
        case 'create_private':
            foreach ($spec['pairs'] as $round => [$a, $b]) {
                [$from, $to] = $w % 2 === 0 ? [$a, $b] : [$b, $a];
                $from = User::query()->findOrFail($from);
                $to = User::query()->findOrFail($to);
                Auth::login($from);
                wait_round($spec, "c$round");
                $do("c-$w-$round", function () use ($from, $to, &$returned, $round) {
                    $returned[$round] = $from->createConversationWith($to)?->getKey();
                });
            }
            break;
        case 'pending_request_tabs':
            // One sender in several tabs, writing to a request the recipient has not answered.
            foreach (range(1, 4) as $i) {
                wait_round($spec, "p$i");
                $do("p-$w-$i", fn () => $call('sendMessage', [], ['body' => "p-$w-$i"]));
            }
            break;
        case 'delete_job_while_sending':
            // Worker 0 runs the queued delete job's handle(), the others keep sending elsewhere.
            if ($w === 0) {
                foreach ($spec['doomed'] as $i => $id) {
                    $doomed = Wirechat::conversationModelClass()::query()->withoutGlobalScopes()->findOrFail($id);
                    $do("d-$w-$i", fn () => (new DeleteConversationJob($doomed, 'test'))->handle());
                    usleep(20000);
                }
            } else {
                foreach (range(1, 100) as $i) {
                    $do("m-$w-$i", fn () => $user->sendMessageTo($conversation, "m-$w-$i"));
                }
            }
            break;
        case 'control_deferred':
            // Positive control, not package code: read, then write, in one deferred transaction.
            foreach (range(1, 100) as $i) {
                $do("x-$w-$i", fn () => DB::transaction(function () use ($i, $w) {
                    DB::table('audit_control')->count();
                    usleep(1000);
                    DB::table('audit_control')->insert(['tag' => "x-$w-$i"]);
                }));
            }
            break;
    }

    file_put_contents("{$spec['dir']}/result.$w.json", json_encode(['pragmas' => $pragmas, 'ops' => $ops, 'returned' => $returned]));
}

/** All processes start each round together. A process that fails still arrives at the next one. */
function wait_round(array $spec, string $round): void
{
    touch("{$spec['dir']}/$round.{$spec['worker']}");
    wait_for(fn () => count(glob("{$spec['dir']}/$round.*")) >= $spec['n']);
}

function run_one(string $scratch, string $variant, int $n, string $scenario): array
{
    $dir = "$scratch/run";
    exec('rm -rf '.escapeshellarg($dir));
    mkdir($dir, 0700, true);
    $db = "$dir/db.sqlite";
    touch($db);

    DB::purge('audit');
    config()->set('database.connections.audit.database', $db);
    config()->set('database.connections.audit.journal_mode', VARIANTS[$variant]['journal_mode'] ?? null);
    audit_users_table();
    audit_migrate(audit_root().'/database/migrations');
    DB::statement('create table audit_control (tag text)');

    $users = [];
    foreach (range(0, $n - 1) as $i) {
        $users[$i] = audit_user("u$i");
    }
    Auth::login($users[0]);
    $group = $users[0]->createGroup('load');
    foreach (array_slice($users, 1) as $user) {
        $group->addParticipant($user);
    }

    $messages = [];
    if (str_starts_with($scenario, 'react')) {
        foreach (range(1, $scenario === 'react_distinct' ? 20 : 30) as $i) {
            $messages[] = $users[0]->sendMessageTo($group, "seed-$i")->getKey();
        }
    }
    $doomed = [];
    if ($scenario === 'delete_job_while_sending') {
        foreach (range(1, 40) as $i) {
            $conversation = $users[0]->createGroup("doomed-$i");
            $users[0]->sendMessageTo($conversation, "doomed-$i");
            $doomed[] = $conversation->getKey();
        }
    }
    $target = $group;
    if ($scenario === 'pending_request_tabs') {
        $target = $users[0]->sendMessageRequestTo(audit_user('stranger'));
    }
    $pairs = [];
    if ($scenario === 'create_private') {
        foreach (range(0, 29) as $r) {
            $pairs[] = [audit_user("a$r")->getKey(), audit_user("b$r")->getKey()];
        }
    }
    DB::disconnect('audit');

    $processes = [];
    foreach (range(0, $n - 1) as $w) {
        $spec = [
            'db' => $db, 'dir' => $dir, 'variant' => $variant, 'scenario' => $scenario, 'worker' => $w, 'n' => $n,
            'user' => in_array($scenario, ['react_same_user', 'pending_request_tabs'], true) ? $users[0]->getKey() : $users[$w]->getKey(),
            'conversation' => $scenario === 'create_private' ? null : $target->getKey(),
            'messages' => $messages, 'pairs' => $pairs, 'doomed' => $doomed,
        ];
        file_put_contents("$dir/spec.$w.json", json_encode($spec));
        $processes[] = proc_open([PHP_BINARY, __FILE__, '--worker', "$dir/spec.$w.json"], [1 => ['file', "$dir/out.$w", 'w'], 2 => ['file', "$dir/out.$w", 'a']], $pipes);
    }
    wait_for(function () use ($dir, $n, $processes) {
        foreach ($processes as $w => $p) {
            if (! proc_get_status($p)['running'] && ! file_exists("$dir/ready.$w")) {
                fwrite(STDERR, file_get_contents("$dir/out.$w"));
                exit(2);
            }
        }

        return count(glob("$dir/ready.*")) === $n;
    });
    touch("$dir/go");
    $exit = array_map('proc_close', $processes);

    $ops = $returned = [];
    $pragmas = null;
    foreach (range(0, $n - 1) as $w) {
        if (! file_exists("$dir/result.$w.json")) {
            fwrite(STDERR, "worker $w failed: ".file_get_contents("$dir/out.$w"));
            exit(2);
        }
        $r = json_decode(file_get_contents("$dir/result.$w.json"), true);
        $pragmas = $r['pragmas'];
        $ops = array_merge($ops, $r['ops']);
        $returned[$w] = $r['returned'];
    }

    $failed = array_filter($ops, fn ($o) => $o['error'] !== null);
    $errors = array_count_values(array_column($failed, 'error'));
    $ms = array_map(fn ($o) => ($o['end'] - $o['start']) * 1000, $ops);
    sort($ms);
    $span = max(array_column($ops, 'end')) - min(array_column($ops, 'start'));
    $result = [
        'scenario' => $scenario, 'variant' => $variant, 'processes' => $n, 'pragmas' => $pragmas,
        'attempted' => count($ops), 'succeeded' => count($ops) - count($failed), 'failed' => count($failed),
        'lock_errors' => count(array_filter($failed, fn ($o) => str_contains($o['error'], 'locked') || str_contains($o['error'], 'busy'))),
        'errors' => $errors,
        'ops_per_second_noisy' => in_array($scenario, ['create_private', 'react_same_user', 'pending_request_tabs'], true) ? null : round((count($ops) - count($failed)) / $span, 1),
        'latency_ms_noisy' => ['p50' => round($ms[intdiv(count($ms), 2)], 1), 'p95' => round($ms[(int) floor(0.95 * (count($ms) - 1))], 1), 'max' => round(end($ms), 1)],
        'worker_exit_codes' => $exit,
    ];

    DB::purge('audit');
    $m = Wirechat::messageModelTable();
    if (in_array($scenario, ['send', 'ui_send', 'send_and_read'], true)) {
        $sends = array_filter($ops, fn ($o) => str_starts_with($o['tag'], 'm-'));
        // Bodies are stored as typed (encryption is off).
        $stored = array_count_values(DB::table($m)->where('body', 'like', 'm-%')->pluck('body')->all());
        $ok = array_filter($sends, fn ($o) => $o['error'] === null);
        $bad = array_filter($sends, fn ($o) => $o['error'] !== null);
        $result['integrity'] = [
            'rows_stored' => array_sum($stored),
            'lost_writes' => count(array_filter($ok, fn ($o) => ! isset($stored[$o['tag']]))),
            'duplicate_rows' => count(array_filter($stored, fn ($c) => $c > 1)),
            'stored_although_the_call_threw' => count(array_filter($bad, fn ($o) => isset($stored[$o['tag']]))),
        ];
    }
    if ($scenario === 'pending_request_tabs') {
        $result['integrity'] = [
            'message_limit' => app(PanelRegistry::class)->get('test')->getMaxPendingRequestMessages(),
            'messages_stored' => DB::table($m)->where('conversation_id', $target->getKey())->count(),
        ];
    }
    if ($scenario === 'delete_job_while_sending') {
        $deletes = array_filter($ops, fn ($o) => str_starts_with($o['tag'], 'd-'));
        $sends = array_filter($ops, fn ($o) => str_starts_with($o['tag'], 'm-'));
        $stored = DB::table($m)->where('body', 'like', 'm-%')->pluck('body')->flip();
        $result['integrity'] = [
            'deletes_attempted' => count($deletes),
            'deletes_failed' => count(array_filter($deletes, fn ($o) => $o['error'] !== null)),
            'conversations_left_undeleted' => DB::table(Wirechat::conversationModelTable())->whereIn('id', $doomed)->count(),
            'sends_attempted' => count($sends),
            'sends_failed' => count(array_filter($sends, fn ($o) => $o['error'] !== null)),
            'lost_writes' => count(array_filter($sends, fn ($o) => $o['error'] === null && ! $stored->has($o['tag']))),
        ];
    }
    if ($scenario === 'send_and_read') {
        $rows = DB::table(Wirechat::participantModelTable())->get();
        $result['integrity']['participants_without_conversation_read_at'] = $rows->whereNull('conversation_read_at')->count();
        $result['integrity']['participants_without_last_active_at'] = $rows->whereNull('last_active_at')->count();
    }
    if (str_starts_with($scenario, 'react')) {
        $rows = DB::table(Wirechat::messageReactionModelTable())->get();
        $expected = $scenario === 'react_distinct' ? count($messages) * $n : count($messages);
        $result['integrity'] = [
            'rows_expected_if_all_succeed' => $expected,
            'rows_stored' => $rows->count(),
            'duplicate_message_participant_rows' => $rows->count() - $rows->unique(fn ($r) => "$r->message_id:$r->participant_id")->count(),
        ];
        if ($scenario === 'react_distinct') {
            $byKey = $rows->keyBy(fn ($r) => "$r->message_id:$r->participant_id");
            $participants = DB::table(Wirechat::participantModelTable())->pluck('id', 'participantable_id');
            $lost = 0;
            foreach ($ops as $o) {
                [, $w, $pass, $i] = explode('-', $o['tag']);
                if ($o['error'] === null && $pass === '1') {
                    $row = $byKey->get($messages[$i].':'.$participants[$users[$w]->getKey()]);
                    $lost += $row?->emoji === AuditPanelProvider::EMOJIS[1] ? 0 : 1;
                }
            }
            $result['integrity']['lost_writes'] = $lost;
        }
    }
    if ($scenario === 'create_private') {
        $byPair = [];
        foreach (DB::table(Wirechat::participantModelTable().' as p')->join(Wirechat::conversationModelTable().' as c', 'c.id', '=', 'p.conversation_id')->where('c.type', 'private')->get(['p.conversation_id', 'p.participantable_id'])->groupBy('conversation_id') as $rows) {
            $ids = $rows->pluck('participantable_id')->map(fn ($i) => (int) $i)->sort()->implode('-');
            $byPair[$ids] = ($byPair[$ids] ?? 0) + 1;
        }
        $split = 0;
        foreach (array_keys($pairs) as $round) {
            $ids = array_filter(array_map(fn ($r) => $r[$round] ?? null, $returned));
            $split += count(array_unique($ids)) > 1 ? 1 : 0;
        }
        $result['integrity'] = [
            'pairs' => count($pairs),
            'private_conversations' => array_sum($byPair),
            'pairs_with_duplicates' => count(array_filter($byPair, fn ($c) => $c > 1)),
            'rounds_returning_different_ids' => $split,
        ];
    }
    if ($scenario === 'control_deferred') {
        $result['integrity'] = ['rows_stored' => DB::table('audit_control')->count()];
    }
    $result['integrity']['sqlite_integrity_check'] = array_values((array) DB::select('pragma integrity_check')[0])[0];
    DB::disconnect('audit');
    exec('rm -rf '.escapeshellarg($dir));

    return $result;
}

if (($argv[1] ?? null) === '--worker') {
    worker(json_decode(file_get_contents($argv[2]), true));
    exit(0);
}

$scratch = $argv[1] ?? exit("usage: concurrency-run.php <scratch dir> [out.json]\n");
$out = $argv[2] ?? dirname(__DIR__).'/metrics/concurrency.json';
$only = getenv('AUDIT_ONLY') ? explode(',', getenv('AUDIT_ONLY')) : null;
audit_boot(':memory:');
$results = [];
foreach (array_keys(VARIANTS) as $variant) {
    foreach (explode(',', getenv('AUDIT_N') ?: '2,4,8') as $n) {
        foreach ($only ?: ['send', 'ui_send', 'react_distinct', 'react_same_user', 'send_and_read', 'create_private', 'pending_request_tabs', 'delete_job_while_sending', 'control_deferred'] as $scenario) {
            $r = run_one($scratch, $variant, (int) $n, $scenario);
            $results[] = $r;
            fwrite(STDERR, json_encode([$variant, $n, $scenario, $r['succeeded'].'/'.$r['attempted'], $r['ops_per_second_noisy'], $r['latency_ms_noisy']['max'], $r['errors'], $r['integrity']], JSON_UNESCAPED_UNICODE)."\n");
        }
    }
}
file_put_contents($out, json_encode([
    'status' => 'VERIFIED_WITH_LIMITATIONS',
    'commit' => trim((string) shell_exec('git -C '.escapeshellarg(audit_root()).' rev-parse HEAD')),
    'sqlite' => SQLite3::version()['versionString'],
    'php' => PHP_VERSION,
    'results' => $results,
    'reproduce' => ['evidence/concurrency-run.php', 'evidence/harness-boot.php', 'evidence/harness-panel.php'],
    'limitations' => [
        'One machine, local APFS disk, load average high: throughput and latency are noisy.',
        'Each configuration ran once; error counts depend on scheduling and will differ between runs.',
        'Broadcasting null, queue sync, cache and session in memory per process. An application with database cache, session or queue on the same SQLite file adds writers that were not measured.',
        'ui_send and reactions drive the Chat component through Livewire::test (no HTTP server, no web middleware); its rate limiter was cleared before each call.',
        'Sending and marking read for one participant from two processes at once was not tested.',
        'The cross-process behaviour of the send retry lock was not tested (array cache).',
        'Attachments, group joins, join approvals and message request accept or dismiss under concurrency were not tested; deletion only through DeleteConversationJob::handle() called directly, without the queue retries (3 tries, backoff 10 and 60 s).',
    ],
], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)."\n");
