<?php

namespace Wirechat\Wirechat\Support;

use Illuminate\Database\Connection;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Schema\Builder;
use LogicException;
use Throwable;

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

    /**
     * Six historical keys have fixed names. Keep them on first installation.
     * Resolve collisions inside the creation callback, before any DDL runs.
     */
    public function nameForCreate(string $table, string $legacy): string
    {
        if (! $this->nameTaken($table, $legacy)) {
            return $legacy;
        }

        $alternative = $this->name($legacy.'_'.hash('xxh3', $table));
        if ($this->nameTaken($table, $alternative)) {
            throw new LogicException("Index names {$legacy} and {$alternative} are in use. Review them before creating {$table}.");
        }

        return $alternative;
    }

    /** @param list<Lookup> $lookups */
    public function add(array $lookups): void
    {
        // Validate the entire batch before creating the first index.
        $missing = [];
        foreach ($lookups as [$table, $columns, $requested]) {
            if (! $this->schema->hasTable($table)) {
                continue;
            }

            $name = $this->name($requested);
            $definitions = $this->writerColumns($table);
            if ($missingColumns = array_diff($columns, array_column($definitions, 'name'))) {
                throw new LogicException("Missing columns for {$name} on {$table}: ".implode(', ', $missingColumns));
            }
            $indexes = $this->indexes($table, $definitions);
            $named = $indexes[$name] ?? null;
            if ($named === null) {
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
        // A second connection can replace an index between inspection and
        // DROP. Keep both in the same SQLite transaction. A stale WAL reader
        // must fail the write instead of dropping the replacement by name.
        $level = $this->db->transactionLevel();
        $this->db->beginTransaction();
        try {
            $this->removeOwned($lookups);
            $this->db->commit();
        } catch (Throwable $failure) {
            // A busy COMMIT can leave SQLite inside the transaction.
            $this->db->rollBack($level);

            throw $failure;
        }
    }

    /** @param list<Lookup> $lookups */
    private function removeOwned(array $lookups): void
    {
        foreach ($lookups as [$table, $columns, $requested]) {
            if (! $this->schema->hasTable($table)) {
                continue;
            }

            $name = $this->name($requested);
            $index = $this->indexes($table, $this->writerColumns($table))[$name] ?? null;
            if ($index && ! $index['unique'] && $index['columns'] === $columns && $this->covers($index, $columns)
                && $index['marker'] === $this->marker($table, $columns, $name)) {
                $this->schema->table($this->qualifiedTable($table), fn (Blueprint $t) => $t->dropIndex($name));
            }
        }
    }

    private function writerColumns(string $table): array
    {
        // SQLiteBuilder also reads CREATE TABLE to resolve collations. That
        // query must see the same schema as the index metadata and DDL.
        return $this->db->usingWritePdo(fn () => $this->schema->getColumns($table));
    }

    private function name(string $requested): string
    {
        // SQLite shares index names across tables within a schema.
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

    // SQLite resolves unqualified names in temp first. Target the same
    // schema we inspected, even if a host has a temporary table or index.
    private function qualifiedTable(string $table): string
    {
        return implode('.', $this->schema->parseSchemaAndTable($table, true));
    }

    private function create(string $table, array $columns, string $name): void
    {
        $blueprint = new Blueprint($this->db, $this->qualifiedTable($table));
        $blueprint->index($columns, $name);
        [$sql] = $blueprint->toSql();
        $marker = $this->marker($table, $columns, $name);
        // Keep ownership on the object itself. Any rebuild or replacement that
        // loses the marker leaves the index untouched on rollback.
        $this->db->statement($sql." /* {$marker} */");
    }

    private function nameTaken(string $table, string $name): bool
    {
        [$schema] = $this->schema->parseSchemaAndTable($table, true);

        return (bool) $this->db->scalar(
            'select 1 from '.$this->db->getQueryGrammar()->wrap($schema).'.sqlite_master where name = ? collate nocase', [$name], false
        );
    }

    private function covers(array $index, array $columns): bool
    {
        $count = count($columns);

        $parts = $index['columns'];
        $directions = $index['directions'];
        if ($index['implicit_id'] && count($parts) === $count - 1) {
            // The SQLite rowid can already supply the id tie-breaker.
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
     * Schema::hasIndex() omits filters, collations, sort directions and
     * expression slots. An unusable part breaks the left prefix at that point.
     *
     * @return array<string,array{columns:list<?string>,directions:list<int>,unique:bool,marker:?string,implicit_id:bool}>
     */
    private function indexes(string $table, array $definitions): array
    {
        [$schema, $local] = $this->schema->parseSchemaAndTable($table, true);
        $physical = $this->db->getTablePrefix().$local;
        $indexes = [];
        $parts = $this->sqliteParts($schema, $physical, $definitions);
        foreach ($parts as $part) {
            $indexes[$part->idx]['columns'][] = $part->usable ? $part->col : null;
            $indexes[$part->idx]['directions'][] = (int) $part->descending;
            $indexes[$part->idx]['unique'] = (bool) $part->is_unique;
            $indexes[$part->idx]['marker'] = $part->marker;
            $indexes[$part->idx]['implicit_id'] = (bool) ($part->implicit_id ?? false);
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
}
