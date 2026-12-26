<?php

/**
 * Audit evidence (Phase 01): shared recorder and seeders for QueryWorkflowsTest,
 * GrowthTest and ConsistencyProbesTest. Not part of the suite; copy the
 * directory's *.php to tests/Audit/ of a disposable copy and require this file.
 *
 * Bindings are kept in memory only, to run EXPLAIN QUERY PLAN; they are never written.
 */

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Events\TransactionBeginning;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Wirechat\Wirechat\Enums\MessageType;
use Wirechat\Wirechat\Facades\Wirechat;
use Wirechat\Wirechat\Tests\TestCase;

class QueryAuditCase extends TestCase
{
    protected function defineEnvironment($app)
    {
        parent::defineEnvironment($app);
        $app['config']->set('database.connections.testbench.foreign_key_constraints', true);
        $app['config']->set('broadcasting.default', 'null');
    }
}

class Rec
{
    public static bool $on = false;

    public static array $log = [];       // [sql, bindings, inTransaction]

    public static array $models = [];    // class => n

    public static array $lazy = [];      // Model.relation => n

    public static int $tx = 0;

    public static array $plans = [];     // normalised sql => plan lines

    public static function boot(): void
    {
        self::$plans = self::$plans ?: [];
        DB::listen(function ($q) {
            if (self::$on) {
                self::$log[] = [$q->sql, $q->bindings, $q->connection->transactionLevel() > 0];
            }
        });
        app('events')->listen('eloquent.retrieved: *', function ($event, $payload) {
            if (self::$on) {
                $c = class_basename($payload[0]);
                self::$models[$c] = (self::$models[$c] ?? 0) + 1;
            }
        });
        app('events')->listen(TransactionBeginning::class, function () {
            self::$on && self::$tx++;
        });
    }

    public static function normalise(string $sql): string
    {
        return preg_replace(['/in \(\?(, \?)*\)/', '/in \(\d+(, \d+)*\)/'], ['in (?+)', 'in (N+)'], $sql);
    }

    /** Measure one action. Lazy loads are recorded, not thrown. */
    public static function run(Closure $act, bool $explain = true): array
    {
        self::$log = self::$models = self::$lazy = [];
        self::$tx = 0;
        Model::preventLazyLoading(true);
        Model::handleLazyLoadingViolationUsing(function ($model, $relation) {
            $k = class_basename($model).'.'.$relation;
            self::$lazy[$k] = (self::$lazy[$k] ?? 0) + 1;
        });
        self::$on = true;
        $error = null;
        $start = hrtime(true);
        try {
            $act();
        } catch (Throwable $e) {
            $error = get_class($e).': '.substr($e->getMessage(), 0, 200);
        }
        $ms = round((hrtime(true) - $start) / 1e6, 1);
        self::$on = false;
        Model::preventLazyLoading(false);

        $grouped = [];
        foreach (self::$log as [$sql, $bindings, $inTx]) {
            $n = self::normalise($sql);
            $grouped[$n] ??= ['count' => 0, 'in_tx' => 0, 'bindings' => [], 'sql' => $sql];
            $grouped[$n]['count']++;
            $grouped[$n]['in_tx'] += (int) $inTx;
            $grouped[$n]['bindings'][md5(serialize($bindings))] = true;
            if ($explain && ! isset(self::$plans[$n]) && preg_match('/^\s*(select|update|delete)/i', $sql)) {
                try {
                    self::$plans[$n] = array_map(fn ($r) => $r->detail, DB::select('explain query plan '.$sql, $bindings));
                } catch (Throwable) {
                }
            }
        }
        $writes = array_filter(self::$log, fn ($l) => preg_match('/^\s*(insert|update|delete)/i', $l[0]) && ! str_contains($l[0], '1 = 0'));

        return [
            'queries' => count(self::$log),
            'distinct_shapes' => count($grouped),
            'repeated' => array_values(array_map(
                fn ($sql, $g) => ['count' => $g['count'], 'identical_bindings' => $g['count'] - count($g['bindings']), 'sql' => $sql],
                array_keys(array_filter($grouped, fn ($g) => $g['count'] > 1)),
                array_filter($grouped, fn ($g) => $g['count'] > 1),
            )),
            'writes' => count($writes),
            'writes_outside_tx' => count(array_filter($writes, fn ($l) => ! $l[2])),
            'transactions_begun' => self::$tx,
            'models' => array_sum(self::$models),
            'models_by_class' => self::$models,
            'lazy_loads' => self::$lazy,
            'ms_noisy' => $ms,
            'error' => $error,
            'shapes' => array_keys($grouped),
        ];
    }
}

/* ---------- synthetic data ---------- */

function au(string $name): User
{
    static $i = 0;
    $i++;

    return User::factory()->create(['name' => $name, 'email' => "audit{$i}_".bin2hex(random_bytes(3)).'@example.test']);
}

function amsg($conversation, int $participantId, Carbon $at, array $extra = [])
{
    return Wirechat::messageModelClass()::forceCreate($extra + [
        'conversation_id' => $conversation->getKey(), 'participant_id' => $participantId,
        'body' => 'm '.$at->getTimestamp(), 'type' => MessageType::TEXT, 'created_at' => $at, 'updated_at' => $at,
    ]);
}

function aattach($message, int $n): void
{
    Storage::disk(Wirechat::storage()->disk())->put("attachments/a$n.txt", 'x');
    $message->attachment()->create([
        'file_path' => "attachments/a$n.txt", 'file_name' => "a$n.txt", 'original_name' => "a$n.txt",
        'mime_type' => 'text/plain', 'url' => "/storage/attachments/a$n.txt",
    ]);
}

/**
 * me + $chats private chats (3 messages each), one group with $members members and
 * $messages messages (1 in 10 attachment, 1 in 5 reply, 1 in 4 reacted), $past removed members.
 */
function aseed(int $chats = 10, int $members = 10, int $messages = 40, int $past = 3): array
{
    Carbon::setTestNow('2026-01-01 00:00:00');
    $me = au('Audit Me');
    auth()->login($me);
    $peers = [];
    $private = null;
    foreach (range(1, max(1, $chats)) as $i) {
        Carbon::setTestNow(Carbon::parse('2026-02-01')->addMinutes($i));
        $peer = au("Peer $i");
        $peers[] = $peer;
        $c = $me->createConversationWith($peer);
        $mine = $c->participant($me)->id;
        $theirs = $c->participant($peer)->id;
        foreach (range(1, 3) as $n) {
            amsg($c, $n % 2 ? $theirs : $mine, now()->addSeconds($n));
        }
        $private ??= $c;
    }

    Carbon::setTestNow('2026-03-01');
    $group = $me->createGroup('Audit group');
    $people = [];
    $participants = [$group->participant($me)->id];
    foreach (range(1, max(1, $members - 1)) as $i) {
        $u = au("Member $i");
        $people[] = $u;
        $participants[] = $group->addParticipant($u)->id;
    }
    foreach (range(1, max(0, $past)) as $i) {
        if ($past > 0) {
            $p = $group->addParticipant(au("Past $i"));
            $i % 2 ? $p->removeByAdmin($me) : $p->banByAdmin($me);
        }
    }
    $prev = $firstAttachment = null;
    foreach (range(0, $messages - 1) as $n) {
        $at = Carbon::parse('2026-03-02')->addMinutes($n * 7);
        $sender = $participants[$n % min(count($participants), 7)];
        $extra = [];
        if ($n % 10 === 3) {
            $extra = ['body' => null, 'type' => MessageType::ATTACHMENT];
        } elseif ($n % 5 === 0 && $prev) {
            $extra = ['reply_id' => $prev->id];
        }
        $prev = amsg($group, $sender, $at, $extra);
        if ($n % 10 === 3) {
            aattach($prev, $n);
            $firstAttachment ??= $prev->load('attachment')->attachment;
        }
        if ($n % 4 === 0) {
            Wirechat::messageReactionModelClass()::create(['message_id' => $prev->id, 'participant_id' => $participants[($n + 1) % count($participants)], 'emoji' => '👍']);
        }
    }
    Carbon::setTestNow('2026-04-01 12:00:00');
    $group->touch();
    auth()->logout();

    return ['me' => User::findOrFail($me->id), 'peers' => $peers, 'people' => $people, 'private' => $private->fresh(), 'group' => $group->fresh(), 'attachment' => $firstAttachment, 'participants' => $participants];
}
