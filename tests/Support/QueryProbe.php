<?php

namespace Wirechat\Wirechat\Tests\Support;

use Closure;
use Illuminate\Container\Attributes\Singleton;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Support\Facades\DB;
use LogicException;

/**
 * One pair of passive listeners per Testbench application. Detailed traces and
 * the extra SELECTs for row counts and plans run only in a diagnostic pass.
 */
#[Singleton]
final class QueryProbe
{
    private bool $active = false;

    private bool $profile = false;

    private ?Closure $capture = null;

    private int $queries = 0;

    private int $models = 0;

    private float $sqlMs = 0;

    private array $statements = [];

    private array $seen = [];

    private array $hydration = [];

    private array $identities = [];

    public function __construct()
    {
        DB::listen($this->onQuery(...));

        app('events')->listen('eloquent.retrieved: *', function (string $event, array $payload): void {
            if (! $this->active) {
                return;
            }

            $this->models++;
            if ($this->profile) {
                $this->recordModel($payload[0]);
            }
        });
    }

    /**
     * Keep selected fixture queries in memory only for the plan tests. Do not
     * install a new listener or include any plan queries in a timed request.
     *
     * @return array{mixed, list<QueryExecuted>}
     */
    public function captureSelects(Closure $operation, string $contains = '', int $limit = 1): array
    {
        if ($this->active || $this->capture) {
            throw new LogicException('A query measurement is already in progress.');
        }

        PerformanceFixtures::guard();
        $queries = [];
        $this->capture = static function (QueryExecuted $query) use (&$queries, $contains, $limit): void {
            if (count($queries) < $limit && str_starts_with($query->sql, 'select') && str_contains($query->sql, $contains)) {
                $queries[] = $query;
            }
        };
        try {
            $result = $operation();

            return [$result, $queries];
        } finally {
            $this->capture = null;
        }
    }

    /** @return array{mixed, array} The result and the measurements, respectively. */
    public function measure(callable $action, bool $profile = false): array
    {
        if ($this->active || $this->capture) {
            throw new LogicException('A query measurement is already in progress.');
        }

        $this->queries = $this->models = 0;
        $this->sqlMs = 0;
        $this->statements = $this->seen = $this->hydration = $this->identities = [];
        $this->profile = $profile;
        gc_collect_cycles();
        memory_reset_peak_usage();
        $before = memory_get_usage();
        $this->active = true;
        $start = hrtime(true);
        try {
            $result = $action();
            $ms = (hrtime(true) - $start) / 1e6;
            $peak = memory_get_peak_usage() - $before;
        } finally {
            $this->active = false;
            $this->seen = $this->identities = [];
        }

        $metrics = ['queries' => $this->queries, 'models' => $this->models, 'sql_ms' => round($this->sqlMs, 3)];
        if ($profile) {
            return [$result, $metrics + [
                'rows' => array_sum(array_column($this->statements, 'rows')),
                'statements' => $this->statements,
                'hydration' => $this->hydration,
            ]];
        }

        return [$result, $metrics + ['ms' => round($ms, 3), 'peak_kb' => (int) round($peak / 1024)]];
    }

    private function recordModel(Model $model): void
    {
        $class = $model::class;
        $this->hydration[$class] ??= ['count' => 0, 'repeated' => 0, 'by_query' => []];
        $stats = &$this->hydration[$class];
        $stats['count']++;
        $stats['by_query'][$this->queries] = 1 + ($stats['by_query'][$this->queries] ?? 0);
        $key = $model->getAttributes()[$model->getKeyName()] ?? null;
        if ($key !== null) {
            $id = $model->getConnectionName().'/'.$class.'/'.$key;
            $stats['repeated'] += (int) isset($this->identities[$id]);
            $this->identities[$id] = true;
        }
    }

    private function onQuery(QueryExecuted $query): void
    {
        if (! $this->active) {
            if ($this->capture) {
                ($this->capture)($query);
            }

            return;
        }

        $this->queries++;
        $this->sqlMs += $query->time;
        if (! $this->profile) {
            return;
        }

        $this->active = false;
        try {
            $this->recordQuery($query);
        } finally {
            $this->active = true;
        }
    }

    private function recordQuery(QueryExecuted $query): void
    {
        $connection = $query->connection;
        if ($connection->getDriverName() !== 'sqlite' || $connection->getDatabaseName() !== ':memory:') {
            throw new LogicException('Diagnostic replays require disposable SQLite fixtures.');
        }

        $rows = null;
        $plan = [];
        if (preg_match('/^\s*select\b/i', $query->sql)) {
            $rows = (int) $connection->scalar("select count(*) from ({$query->sql}) as perf_rows", $query->bindings);
            $plan = array_column($connection->select('explain query plan '.$query->sql, $query->bindings), 'detail');
        }

        // Equivalence is local to this operation. Persist neither values nor digests of bindings.
        $id = hash('sha256', serialize([$query->connectionName, $query->sql, $connection->prepareBindings($query->bindings)]));
        $repeat = $this->seen[$id] ?? null;
        $this->seen[$id] ??= $this->queries;

        $sql = preg_replace("/'(?:[^']|'')*'/", '?', $query->sql);
        $sql = trim(preg_replace('/\s+/', ' ', preg_replace('/\b\d+\b/', '?', $sql)));
        $shape = preg_replace('/\(\?(?:, \?)+\)/', '(?...)', $sql);
        $this->statements[] = [
            'connection' => $query->connectionName,
            'sql' => $sql,
            'shape' => substr(hash('sha256', $shape), 0, 16),
            'bindings' => count($query->bindings),
            'repeat_of' => $repeat,
            'ms' => $query->time,
            'rows' => $rows,
            'plan' => $plan,
        ] + $this->origin();
    }

    private function origin(): array
    {
        $app = dirname(__DIR__, 2).'/app/';
        $origin = null;
        $phase = 'framework';
        foreach (debug_backtrace(DEBUG_BACKTRACE_IGNORE_ARGS, 90) as $frame) {
            $file = $frame['file'] ?? '';
            if (str_starts_with($file, $app)) {
                $origin ??= 'app/'.substr($file, strlen($app)).':'.$frame['line'];
                if (str_contains($file, '/View/Composers/')) {
                    $phase = 'composer';
                } elseif ($phase === 'framework') {
                    $phase = 'application';
                }
            }
            if (str_contains($file, '/SupportModels/')) {
                $phase = 'restoration';
            }
        }

        return ['origin' => $origin, 'phase' => $phase];
    }
}
