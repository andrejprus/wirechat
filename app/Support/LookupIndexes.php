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
 * @internal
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
            $indexes = $this->indexes($table);
            $named = $indexes[$name] ?? null;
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
            $index = $this->indexes($table)[$name] ?? null;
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

        return array_slice($index['columns'], 0, $count) === $columns
            && count(array_unique(array_slice($index['directions'], 0, $count))) === 1;
    }

    /**
     * Schema::hasIndex() omits filters, key prefix lengths, visibility and
     * expression slots. An unusable part breaks the left prefix at that point.
     *
     * @return array<string,array{columns:list<?string>,directions:list<int>,unique:bool,marker:?string}>
     */
    private function indexes(string $table): array
    {
        [$schema, $local] = $this->schema->parseSchemaAndTable($table, true);
        $physical = $this->db->getTablePrefix().$local;
        $indexes = [];
        $parts = match ($this->db->getDriverName()) {
            'sqlite' => $this->sqliteParts($schema, $physical),
            'pgsql' => $this->postgresParts($schema, $physical),
            'mysql', 'mariadb' => $this->mysqlParts($schema, $physical),
            default => null,
        };
        if ($parts === null) {
            foreach ($this->schema->getIndexes($table) as $index) {
                $indexes[$index['name']] = [
                    'columns' => $index['columns'], 'directions' => [0], 'unique' => $index['unique'], 'marker' => null,
                ];
            }

            return $indexes;
        }

        foreach ($parts as $part) {
            $indexes[$part->idx]['columns'][] = $part->usable ? $part->col : null;
            $indexes[$part->idx]['directions'][] = (int) $part->descending;
            $indexes[$part->idx]['unique'] = (bool) $part->is_unique;
            $indexes[$part->idx]['marker'] = $part->marker;
        }

        return $indexes;
    }

    private function sqliteParts(string $schema, string $table): array
    {
        $namespace = $this->db->getQueryGrammar()->wrap($schema);
        $parts = $this->db->select(<<<SQL
            select l.name as idx, x.name as col, l."unique" as is_unique, x."desc" as descending,
                   (not l.partial and x.coll = 'BINARY') as usable, m.sql as marker
              from pragma_index_list(?, ?) l
              join pragma_index_xinfo(l.name, ?) x on x."key" = 1
              left join {$namespace}.sqlite_master m on m.name = l.name and m.type = 'index'
             order by l.name, x.seqno
            SQL, [$table, $schema, $schema], false);
        foreach ($parts as $part) {
            $part->marker = preg_match('~/\* (wirechat:v1:[0-9a-f]{32}) \*/$~D', $part->marker ?? '', $match) ? $match[1] : null;
        }

        return $parts;
    }

    private function postgresParts(string $schema, string $table): array
    {
        return $this->db->select(<<<'SQL'
            select i.relname as idx, a.attname as col, k.indisunique as is_unique,
                   (k.indoption[p.n - 1] & 1) as descending, obj_description(i.oid, 'pg_class') as marker,
                   (k.indisvalid and k.indisready and k.indpred is null and am.amname = 'btree'
                       and c.opcdefault and k.indcollation[p.n - 1] = a.attcollation) as usable
              from pg_index k join pg_class t on t.oid = k.indrelid
              join pg_namespace s on s.oid = t.relnamespace
              join pg_class i on i.oid = k.indexrelid join pg_am am on am.oid = i.relam
              cross join generate_series(1, k.indnkeyatts) as p(n)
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

        return $this->db->select(<<<SQL
            select index_name as idx, column_name as col, non_unique = 0 as is_unique,
                   collation = 'D' as descending, index_comment as marker,
                   (index_type = 'BTREE' and sub_part is null and {$visible}) as usable
              from information_schema.statistics
             where table_schema = ? and table_name = ?
             order by index_name, seq_in_index
            SQL, [$schema, $table], false);
    }
}
