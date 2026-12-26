<?php

namespace Wirechat\Wirechat\Support;

use Illuminate\Database\Connection;
use Illuminate\Database\MySqlConnection;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Schema\Builder;
use LogicException;

/**
 * Used by published migrations. Keep the marker and public signatures stable.
 * The migration ledger alone cannot tell which individual indexes up() skipped.
 *
 * @phpstan-type Lookup array{string, list<string>, string}
 */
final readonly class LookupIndexes
{
    private Connection $db;

    public function __construct(private Builder $schema)
    {
        $this->db = $schema->getConnection();
    }

    /** @param list<Lookup> $lookups */
    public function add(array $lookups): void
    {
        // Check the whole batch first. MySQL may commit each ALTER separately.
        $missing = [];
        foreach ($lookups as [$table, $columns, $requested]) {
            if (! $this->schema->hasTable($table)) {
                continue;
            }

            $name = $this->name($requested);
            $definitions = $this->schema->getColumns($table);
            if ($missingColumns = array_diff($columns, array_column($definitions, 'name'))) {
                throw new LogicException("Missing columns for {$name} on {$table}: ".implode(', ', $missingColumns));
            }
            $indexes = $this->indexes($table, $definitions);
            $named = $indexes[$name] ?? null;
            if ($named === null && in_array($this->db->getDriverName(), ['mysql', 'mariadb', 'sqlite'], true)) {
                $named = array_find($indexes, fn ($index, $key) => strcasecmp((string) $key, $name) === 0);
            }
            if ($named !== null ? ! $this->covers($named, $columns) : $this->nameTaken($table, $name)) {
                throw new LogicException("Index name {$name} is already in use. Review it before migrating {$table}.");
            }

            if (! array_any($indexes, fn ($index) => $this->covers($index, $columns))) {
                $missing[] = [$table, $columns, $name];
            }
        }

        foreach ($missing as [$table, $columns, $name]) {
            $this->create($table, $columns, $name);
        }
    }

    /** @param list<Lookup> $lookups */
    public function remove(array $lookups): void
    {
        foreach ($lookups as [$table, $columns, $requested]) {
            if (! $this->schema->hasTable($table)) {
                continue;
            }

            $name = $this->name($requested);
            $index = $this->indexes($table, $this->schema->getColumns($table))[$name] ?? null;
            if ($index && ! $index['unique'] && $index['columns'] === $columns && $this->covers($index, $columns)
                && $index['marker'] === $this->marker($table, $columns, $name)) {
                $this->schema->table($table, fn (Blueprint $t) => $t->dropIndex($name));
            }
        }
    }

    private function name(string $requested): string
    {
        // The schema belongs to the table. Both PostgreSQL and SQLite share
        // index names across tables in that schema. Account for the host prefix.
        [, $local] = $this->schema->parseSchemaAndTable($requested);
        $name = $this->db->getTablePrefix().$local;

        return strlen($name) <= 63 && preg_match('/^[a-zA-Z0-9_]+$/D', $name)
            ? $name
            : 'wc_lookup_'.hash('xxh128', $name);
    }

    private function marker(string $table, array $columns, string $name): string
    {
        return 'wirechat:v1:'.hash('xxh128', implode("\0", [$table, $name, ...$columns]));
    }

    private function create(string $table, array $columns, string $name): void
    {
        $blueprint = new Blueprint($this->db, $table);
        $blueprint->index($columns, $name);
        [$sql] = $blueprint->toSql();
        $marker = $this->marker($table, $columns, $name);
        // Keep ownership on the object itself. Any rebuild or replacement that
        // loses the marker leaves the index untouched on rollback.
        switch ($this->db->getDriverName()) {
            case 'sqlite':
                $this->db->statement($sql." /* {$marker} */");
                break;
            case 'mysql':
            case 'mariadb':
                $this->db->statement($sql." comment '{$marker}'");
                break;
            case 'pgsql':
                [$schema] = $this->schema->parseSchemaAndTable($table, true);
                $grammar = $this->db->getQueryGrammar();
                $qualified = $grammar->wrap($schema).'.'.$grammar->wrap($name);
                $this->db->statement($sql);
                $this->db->statement("comment on index {$qualified} is '{$marker}'");
                break;
            default:
                // No ownership metadata for other drivers. Keep these on down().
                $this->db->statement($sql);
        }
    }

    private function nameTaken(string $table, string $name): bool
    {
        [$schema] = $this->schema->parseSchemaAndTable($table, true);

        return match ($this->db->getDriverName()) {
            'sqlite' => (bool) $this->db->scalar(
                'select 1 from '.$this->db->getQueryGrammar()->wrap($schema).'.sqlite_master where name = ? collate nocase', [$name], false
            ),
            'pgsql' => (bool) $this->db->scalar(
                'select 1 from pg_class c join pg_namespace s on s.oid = c.relnamespace where s.nspname = ? and c.relname = ?', [$schema, $name], false
            ),
            default => false,
        };
    }

    private function covers(array $index, array $columns): bool
    {
        $count = count($columns);

        $parts = $index['columns'];
        $directions = $index['directions'];
        if ($index['implicit_id'] && count($parts) === $count - 1) {
            // SQLite rowid and InnoDB extended keys may already supply the id tie-breaker.
            $parts[] = 'id';
            $directions[] = 0;
        }
        if (array_slice($parts, 0, $count) !== $columns) {
            return false;
        }

        // Equality columns can be scanned either way. Only the two date/id
        // sort keys have to run in the same direction for a single ordered scan.
        return array_slice($columns, -2) !== ['created_at', 'id']
            || $directions[$count - 2] === $directions[$count - 1];
    }

    /**
     * Schema::hasIndex() omits filters, key prefix lengths, visibility and
     * expression slots. An unusable part breaks the left prefix at that point.
     *
     * @return array<string,array{columns:list<?string>,directions:list<int>,unique:bool,marker:?string,implicit_id:bool}>
     */
    private function indexes(string $table, array $definitions): array
    {
        [$schema, $local] = $this->schema->parseSchemaAndTable($table, true);
        $physical = $this->db->getTablePrefix().$local;
        $indexes = [];
        $parts = match ($this->db->getDriverName()) {
            'sqlite' => $this->sqliteParts($schema, $physical, $definitions),
            'pgsql' => $this->postgresParts($schema, $physical),
            'mysql', 'mariadb' => $this->mysqlParts($schema, $physical),
            default => null,
        };
        if ($parts === null) {
            foreach ($this->schema->getIndexes($table) as $index) {
                $indexes[$index['name']] = [
                    'columns' => $index['columns'], 'directions' => array_fill(0, count($index['columns']), 0), 'unique' => $index['unique'], 'marker' => null, 'implicit_id' => false,
                ];
            }

            return $indexes;
        }

        foreach ($parts as $part) {
            $indexes[$part->idx]['columns'][] = $part->usable ? $part->col : null;
            $indexes[$part->idx]['directions'][] = (int) $part->descending;
            $indexes[$part->idx]['unique'] = (bool) $part->is_unique;
            $indexes[$part->idx]['marker'] = $part->marker;
            $indexes[$part->idx]['implicit_id'] = (bool) ($part->implicit_id ?? false);
        }
        if (($indexes['PRIMARY']['columns'] ?? null) === ['id'] && $indexes['PRIMARY']['directions'] === [0]
            && ($parts[0]->extended_keys ?? false)) {
            foreach ($indexes as $key => $index) {
                $indexes[$key]['implicit_id'] = ! in_array('id', $index['columns'], true);
            }
        }

        return $indexes;
    }

    private function sqliteParts(string $schema, string $table, array $definitions): array
    {
        $namespace = $this->db->getQueryGrammar()->wrap($schema);
        $parts = $this->db->select(<<<SQL
            select l.name as idx, x.name as col, l."unique" as is_unique, x."desc" as descending,
                   not l.partial as usable, x.coll, m.sql as marker
              from pragma_index_list(?, ?) l
              join pragma_index_xinfo(l.name, ?) x on x."key" = 1
              left join {$namespace}.sqlite_master m on m.name = l.name and m.type = 'index'
             order by l.name, x.seqno
            SQL, [$table, $schema, $schema], false);
        $columns = array_column($definitions, null, 'name');
        $rowid = ($columns['id']['auto_increment'] ?? false)
            && ! $this->db->scalar("select 1 from pragma_index_list(?, ?) where origin = 'pk'", [$table, $schema], false);
        foreach ($parts as $part) {
            $part->implicit_id = $rowid;
            $part->usable = $part->usable && $part->col !== null
                && strcasecmp($part->coll ?? '', $columns[$part->col]['collation'] ?? 'binary') === 0;
            $part->marker = preg_match('~/\* (wirechat:v1:[0-9a-f]{32}) \*/$~D', $part->marker ?? '', $match) ? $match[1] : null;
        }

        return $parts;
    }

    private function postgresParts(string $schema, string $table): array
    {
        // indnatts also exists on PostgreSQL 10. INCLUDE parts on newer
        // servers have no indclass entry, so cannot satisfy opcdefault.
        return $this->db->select(<<<'SQL'
            select i.relname as idx, a.attname as col, k.indisunique as is_unique,
                   (k.indoption[p.n - 1] & 1) as descending, obj_description(i.oid, 'pg_class') as marker,
                   (k.indisvalid and k.indisready and k.indpred is null and am.amname = 'btree'
                       and c.opcdefault and k.indcollation[p.n - 1] = a.attcollation
                       and (a.attname <> 'created_at' or a.attnotnull or (k.indoption[p.n - 1] & 3) in (0, 3))) as usable
              from pg_index k join pg_class t on t.oid = k.indrelid
              join pg_namespace s on s.oid = t.relnamespace
              join pg_class i on i.oid = k.indexrelid join pg_am am on am.oid = i.relam
              cross join generate_series(1, k.indnatts) as p(n)
              left join pg_attribute a on a.attrelid = t.oid and a.attnum = k.indkey[p.n - 1]
              left join pg_opclass c on c.oid = k.indclass[p.n - 1]
             where s.nspname = ? and t.relname = ?
             order by i.relname, p.n
            SQL, [$schema, $table], false);
    }

    private function mysqlParts(string $schema, string $table): array
    {
        $maria = $this->db instanceof MySqlConnection && $this->db->isMaria();
        $visible = match (true) {
            $maria && version_compare($this->db->getServerVersion(), '10.6', '>=') => "ignored = 'NO'",
            ! $maria && version_compare($this->db->getServerVersion(), '8.0', '>=') => "is_visible = 'YES'",
            default => '1 = 1',
        };

        $switch = $maria ? 'extended_keys=on' : 'use_index_extensions=on';

        return $this->db->select(<<<SQL
            select index_name as idx, column_name as col, non_unique = 0 as is_unique,
                   s.collation = 'D' as descending, index_comment as marker,
                   (index_type = 'BTREE' and sub_part is null and {$visible}) as usable,
                   (t.engine = 'InnoDB' and find_in_set('{$switch}', @@optimizer_switch) > 0) as extended_keys
              from information_schema.statistics s join information_schema.tables t
                on t.table_schema = s.table_schema and t.table_name = s.table_name
             where s.table_schema = ? and s.table_name = ?
             order by index_name, seq_in_index
            SQL, [$schema, $table], false);
    }
}
