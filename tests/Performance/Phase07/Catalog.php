<?php

namespace Wirechat\Wirechat\Tests\Performance\Phase07;

use Illuminate\Database\Connection;
use Wirechat\Wirechat\Facades\Wirechat;
use Wirechat\Wirechat\Tests\Performance\Schema\Fixture;

/** Only accepts an isolated experiment. Query native catalogs as well as Laravel's normalized metadata. */
final readonly class Catalog
{
    private Connection $db;

    public function __construct(private Experiment $run)
    {
        $this->db = $run->db;
    }

    public function environment(): array
    {
        $driver = $this->db->getDriverName();
        $extra = match ($driver) {
            'sqlite' => $this->pragmas(),
            'pgsql' => (array) $this->db->selectOne(<<<'SQL'
                select current_setting('search_path') as search_path,
                       current_setting('max_identifier_length') as max_identifier_length,
                       current_setting('server_encoding') as encoding,
                       current_setting('transaction_isolation') as isolation,
                       current_setting('session_replication_role') as fk_role,
                       current_setting('block_size') as block_size, datcollate, datctype
                from pg_database where datname = current_database()
                SQL),
            default => (array) $this->db->selectOne(<<<'SQL'
                select @@character_set_database as db_charset, @@collation_database as db_collation,
                       @@character_set_connection as connection_charset, @@collation_connection as connection_collation,
                       @@default_storage_engine as storage_engine, @@sql_mode as sql_mode, @@foreign_key_checks as fk,
                       @@innodb_page_size as page_size, @@innodb_default_row_format as row_format,
                       @@innodb_online_alter_log_max_size as alter_log_limit, @@transaction_isolation as isolation_level
                SQL),
        };

        if ($driver === 'mariadb') {
            $extra['snapshot_isolation'] = $this->db->scalar('select @@innodb_snapshot_isolation');
        }

        return [
            'driver' => $driver, 'version' => $this->db->getServerVersion(),
            'php' => PHP_VERSION, 'laravel' => app()->version(),
            'environment' => config('app.env'), 'connection' => $this->db->getName(),
            'database' => $driver === 'sqlite' ? ':memory:' : 'new randomized wirechat_probe_*',
            'host' => $driver === 'sqlite' ? null : 'verified private socket, networking off',
            'connection_prefix' => $this->db->getTablePrefix(), 'package_prefix' => Wirechat::tablePrefix(),
            'migration_repository' => 'migrations', 'queue_cache_storage' => 'not booted',
            'ddl_transactions' => $this->db->getSchemaGrammar()->supportsSchemaTransactions(),
            'settings' => $extra,
        ];
    }

    public function pragmas(): array
    {
        $out = [];
        foreach (['foreign_keys', 'journal_mode', 'synchronous', 'busy_timeout', 'page_size', 'page_count', 'freelist_count', 'encoding', 'auto_vacuum', 'temp_store'] as $name) {
            $out[$name] = $this->db->scalar('pragma '.$name);
        }
        $out['foreign_key_check'] = $this->db->select('pragma foreign_key_check');
        $out['statistics'] = (bool) $this->db->scalar("select 1 from sqlite_master where name = 'sqlite_stat1'");

        return $out;
    }

    /** Refresh planner statistics exclusively inside the private experiment. */
    public function analyze(): void
    {
        $db = $this->db;
        if ($db->getDriverName() === 'sqlite') {
            $db->statement('analyze');

            return;
        }
        foreach ((new UpgradeCycle($this->run))->names() as $name) {
            $table = $db->getQueryGrammar()->wrapTable($name);
            if ($db->getDriverName() === 'pgsql') {
                $db->statement('analyze '.$table);

                continue;
            }
            $status = $db->select('analyze table '.$table);
            Fixture::check(end($status)->Msg_text === 'OK', 'ANALYZE failed');
        }
    }

    /** Bytes for the 11 tables and non-primary indexes. Keep each engine's accounting separate. */
    public function sizes(): array
    {
        $db = $this->db;
        $driver = $db->getDriverName();
        $tables = $keys = [];
        if ($driver === 'sqlite') {
            $initial = $this->run->allocatedBytes();
            $sql = "select name from sqlite_master where type='index' and sql is not null order by name";
            foreach ($db->select($sql) as $index) {
                $db->beginTransaction();
                try {
                    $db->statement('drop index '.$db->getQueryGrammar()->wrap($index->name));
                    $keys[$index->name] = $initial - $this->run->allocatedBytes();
                } finally {
                    $db->rollBack();
                }
                Fixture::check($initial === $this->run->allocatedBytes(), 'Index measurement leaked a change');
            }

            return ['method' => 'live pages, database includes migration ledger and planner statistics',
                'bytes' => $initial, 'tables' => null, 'index_bytes' => $keys, 'index_total' => array_sum($keys)];
        }

        foreach ((new UpgradeCycle($this->run))->names() as $table) {
            if ($driver === 'pgsql') {
                $tables[$table] = $db->scalar('select pg_total_relation_size(to_regclass(?))', [$table]);
                $indexes = $db->select('select i.relname as name, pg_relation_size(i.oid) as bytes
                    from pg_index x join pg_class i on i.oid = x.indexrelid where x.indrelid = to_regclass(?) and not x.indisprimary', [$table]);
            } else {
                $parts = $db->select("select index_name as name, stat_value * @@innodb_page_size as bytes
                    from mysql.innodb_index_stats where database_name = database() and table_name = ? and stat_name = 'size'", [$table]);
                $tables[$table] = array_sum(array_column($parts, 'bytes'));
                $indexes = array_filter($parts, fn ($index) => $index->name !== 'PRIMARY');
            }
            foreach ($indexes as $key) {
                Fixture::check(! isset($keys[$key->name]) && $key->bytes > 0, 'Ambiguous index allocation');
                $keys[$key->name] = (int) $key->bytes;
            }
        }
        ksort($keys);
        Fixture::check(in_array(count($keys), [41, 43], true), 'Missing storage statistics');

        return [
            'method' => $driver === 'pgsql' ? 'total relations, secondary index main forks' : 'InnoDB size estimates in pages, including clustered PRIMARY',
            'bytes' => array_sum($tables), 'tables' => $tables, 'index_bytes' => $keys, 'index_total' => array_sum($keys),
        ];
    }

    public function read(): array
    {
        $db = $this->db;
        $schema = $db->getSchemaBuilder();
        $tables = [];
        $entries = $schema->getTables($schema->getCurrentSchemaName());
        foreach ($entries as $entry) {
            $name = $entry['name'];
            if (! str_starts_with($name, Wirechat::tablePrefix())) {
                continue;
            }

            $columns = $schema->getColumns($name);
            $indexes = $schema->getIndexes($name);
            $native = match ($db->getDriverName()) {
                'sqlite' => $this->sqlite($name),
                'pgsql' => $this->postgres($name),
                default => $this->innodb($name),
            };
            $tables[$name] = [
                'table' => $entry,
                'rows' => $db->table($name)->count(),
                'columns' => $columns, 'indexes' => $indexes,
                'foreign_keys' => $schema->getForeignKeys($name), 'native' => $native,
            ];
        }
        ksort($tables);
        Fixture::check(count($tables) === 11, 'Expected exactly eleven package tables');

        return $tables;
    }

    private function sqlite(string $table): array
    {
        $db = $this->db;
        $indexes = [];
        foreach ($db->select('select * from pragma_index_list(?)', [$table]) as $index) {
            $indexes[$index->name] = [
                'definition' => $index,
                'sql' => $db->scalar("select sql from sqlite_master where type = 'index' and name = ?", [$index->name]),
                'keys' => $db->select('select * from pragma_index_info(?)', [$index->name]),
                'parts' => $db->select('select * from pragma_index_xinfo(?)', [$index->name]),
            ];
        }
        ksort($indexes);

        return [
            'sql' => $db->scalar("select sql from sqlite_master where type = 'table' and name = ?", [$table]),
            'table_info' => $db->select('select * from pragma_table_info(?)', [$table]),
            'table_xinfo' => $db->select('select * from pragma_table_xinfo(?)', [$table]),
            'foreign_keys' => $db->select('select * from pragma_foreign_key_list(?)', [$table]),
            'indexes' => $indexes,
        ];
    }

    private function postgres(string $table): array
    {
        $db = $this->db;

        return [
            'columns' => $db->select('select column_name, data_type, character_maximum_length, datetime_precision, numeric_precision, collation_name, is_nullable, column_default, is_generated from information_schema.columns where table_schema = current_schema() and table_name = ? order by ordinal_position', [$table]),
            'constraints' => $db->select('select conname, contype, pg_get_constraintdef(oid) as sql, convalidated from pg_constraint where conrelid = to_regclass(?) order by conname', [$table]),
            'indexes' => $db->select(<<<'SQL'
                select i.relname as name, pg_get_indexdef(i.oid) as sql, am.amname,
                       x.indisprimary, x.indisunique, x.indisvalid, x.indisready, x.indnkeyatts, x.indnatts,
                       pg_get_expr(x.indpred, x.indrelid) as filter, pg_get_expr(x.indexprs, x.indrelid) as expression,
                       i.reltuples as estimated_rows, pg_relation_size(i.oid) as bytes
                  from pg_index x join pg_class i on i.oid = x.indexrelid join pg_am am on am.oid = i.relam
                 where x.indrelid = to_regclass(?) order by i.relname
                SQL, [$table]),
        ];
    }

    private function innodb(string $table): array
    {
        $db = $this->db;
        $wrapped = $db->getQueryGrammar()->wrapTable($table);

        return [
            'sql' => array_values((array) $db->selectOne('show create table '.$wrapped))[1],
            'columns' => $db->select('select column_name, column_type, character_maximum_length, character_set_name, collation_name, datetime_precision, is_nullable, column_default, extra from information_schema.columns where table_schema = database() and table_name = ? order by ordinal_position', [$table]),
            'indexes' => $db->select('show index from '.$wrapped),
        ];
    }
}
