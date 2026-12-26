<?php

namespace Wirechat\Wirechat\Tests\Performance\Phase07;

use App\Models\User;
use Closure;
use Illuminate\Auth\RequestGuard;
use Illuminate\Database\Connection;
use Illuminate\Database\Events\MigrationEnded;
use Illuminate\Database\Events\MigrationStarted;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\Request;
use LogicException;
use Wirechat\Wirechat\Tests\Performance\Schema\Fixture;

/** Never boots the host. A Fixture owns the in-memory database or checks a new socket-only instance. */
final class Experiment
{
    public readonly Connection $db;

    public readonly array $baseline;

    public readonly array $additional;

    public array $migrations = [];

    private ?string $current = null;

    public function __construct(public readonly Fixture $fixture)
    {
        $this->db = $fixture->db;
        $files = $fixture->migrator->getMigrationFiles([$fixture->path]);
        $this->baseline = array_filter($files, fn ($file) => basename($file) < '2026_12_25_000004');
        $this->additional = array_diff($files, $this->baseline);
        Fixture::check(config('app.env') === 'testing' && $this->db->getName() === 'fixture'
            && ! $fixture->migrator->getRepository()->getRan() && count($this->baseline) === 13, 'Unexpected fixture');
        app('events')->listen(MigrationStarted::class, function ($event) {
            $this->current = $event->method.':'.$event->name;
            $this->migrations[$this->current] = ['ddl' => [], 'transaction_level' => $this->db->transactionLevel()];
        });
        $this->db->listen(function (QueryExecuted $query) {
            if ($this->current !== null && preg_match('/^(create|alter|drop|comment) /i', $query->sql)) {
                $this->migrations[$this->current]['ddl'][] = ['sql' => $query->sql, 'ms' => $query->time, 'transaction_level' => $this->db->transactionLevel()];
            }
        });
        app('events')->listen(MigrationEnded::class, function ($event) {
            $this->migrations[$this->current]['duration_ms'] = $event->duration;
            $this->current = null;
        });
        $fixture->migrator->run($this->baseline);
    }

    public function viewer(int $id): User
    {
        $user = (new User)->newFromBuilder(['id' => $id]);
        app()->instance('auth', new RequestGuard(fn () => $user, Request::create('/')));

        return $user;
    }

    public function insert(string $table, int $count, Closure $make): void
    {
        $batch = [];
        for ($i = 1; $i <= $count; $i++) {
            $batch[] = $make($i);
            if ($i % 500 === 0 || $i === $count) {
                $this->db->table($table)->insert($batch);
                $batch = [];
            }
        }
    }

    public static function ms(int $start): float
    {
        return round((hrtime(true) - $start) / 1e6, 5);
    }

    /** User and kernel time help identify substantial scheduling delays on a busy machine. */
    private static function cpu(): int
    {
        $r = getrusage();

        return ($r['ru_utime.tv_sec'] + $r['ru_stime.tv_sec']) * 1000000
            + $r['ru_utime.tv_usec'] + $r['ru_stime.tv_usec'];
    }

    /** Bindings stay in process. Read timings include driver fetches and exclude EXPLAIN and model hydration. */
    public function read(object $builder, int $samples = 9): array
    {
        $query = $builder instanceof Builder ? $builder : $builder->toBase();

        return $this->select($query->toSql(), $query->getBindings(), $samples);
    }

    /** Capture the actual retrieval SQL, including columns supplied only at get(). */
    public function window(Closure $load, array $expected): array
    {
        $this->db->flushQueryLog();
        $this->db->enableQueryLog();
        try {
            $ids = $load()->modelKeys();
            $log = $this->db->getQueryLog();
        } finally {
            $this->db->disableQueryLog();
            $this->db->flushQueryLog();
        }
        Fixture::check($ids === $expected && count($log) === 1, 'Expected one ordered keyset window');

        return $this->select($log[0]['query'], $log[0]['bindings'], 5);
    }

    private function select(string $sql, array $bindings, int $samples): array
    {
        Fixture::check(str_starts_with($sql, 'select '), 'Only SELECT may be replayed');
        $read = fn () => $this->db->select($sql, $bindings);
        $rows = $read();
        $times = $cpu = [];
        for ($i = 0; $i < $samples; $i++) {
            $ticks = self::cpu();
            $start = hrtime(true);
            $result = $read();
            $times[] = self::ms($start);
            $cpu[] = (self::cpu() - $ticks) / 1000;
            Fixture::check($rows == $result, 'Result drift on identical read');
        }
        $plan = match ($this->db->getDriverName()) {
            'sqlite' => array_column($this->db->select('explain query plan '.$sql, $bindings), 'detail'),
            'pgsql' => json_decode($this->db->scalar('explain (analyze, buffers, format json) '.$sql, $bindings), true, flags: JSON_THROW_ON_ERROR)[0],
            'mysql' => [
                'explain' => $this->db->select('explain '.$sql, $bindings),
                'json' => json_decode($this->db->scalar('explain format=json '.$sql, $bindings), true, flags: JSON_THROW_ON_ERROR),
                'actual' => $this->db->scalar('explain analyze '.$sql, $bindings),
            ],
            'mariadb' => [
                'explain' => $this->db->select('explain '.$sql, $bindings),
                'actual' => json_decode($this->db->scalar('analyze format=json '.$sql, $bindings), true, flags: JSON_THROW_ON_ERROR),
            ],
            default => throw new LogicException('Unsupported plan driver'),
        };
        sort($times);
        sort($cpu);

        return [
            'sql' => preg_replace('/\s+/', ' ', $sql),
            'plan' => $plan,
            'rows' => count($rows),
            'value' => $rows[0]->aggregate ?? null,
            'result_digest' => hash('sha256', json_encode($rows, JSON_THROW_ON_ERROR)),
            'median_ms' => $times[intdiv($samples, 2)], 'cpu_ms' => $cpu[intdiv($samples, 2)],
            'samples_ms' => $times,
        ];
    }

    /** The rollback is measured separately and excluded from the write duration. */
    public function write(Closure $operation, int $samples = 9): array
    {
        $times = $rollbacks = $transactions = $cpu = [];
        $affected = 0;
        for ($i = 0; $i <= $samples; $i++) {
            $begin = hrtime(true);
            $this->db->beginTransaction();
            try {
                $ticks = self::cpu();
                $start = hrtime(true);
                $affected = $operation();
                $elapsed = self::ms($start);
                $cost = (self::cpu() - $ticks) / 1000;
                Fixture::check($affected > 0, 'Write did not affect a fixture row');
            } finally {
                $rollback = hrtime(true);
                $this->db->rollBack();
            }
            if ($i !== 0) {
                $times[] = $elapsed;
                $cpu[] = $cost;
                $rollbacks[] = self::ms($rollback);
                $transactions[] = self::ms($begin);
            }
        }
        sort($times);
        sort($cpu);
        sort($rollbacks);
        sort($transactions);
        $middle = intdiv($samples, 2);

        return [
            'affected' => $affected, 'median_ms' => $times[$middle], 'cpu_ms' => $cpu[$middle], 'samples_ms' => $times,
            'rollback_ms' => $rollbacks[$middle], 'begin_through_rollback_ms' => $transactions[$middle],
        ];
    }

    public function allocatedBytes(): int
    {
        return ($this->db->scalar('pragma page_count') - $this->db->scalar('pragma freelist_count'))
            * $this->db->scalar('pragma page_size');
    }

    public function checkSqlite(): void
    {
        Fixture::check($this->db->scalar('pragma foreign_keys') === 1 && ! $this->db->select('pragma foreign_key_check')
            && $this->db->scalar('pragma integrity_check') === 'ok', 'SQLite integrity check failed');
    }
}
