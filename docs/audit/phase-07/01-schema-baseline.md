# 01 · Baseline and isolation

The supplied comparison point was `58c9b821`. Work began on `main` at `80e83ec158a10ae5fd16bd390bebbd3e00c1fc3e`, five commits later. The index was initially clean. The working tree contained edits to the Phase 06 change record and `tests/Performance/ScaleTest.php` (four insertions and two deletions combined), plus untracked Phase 06 recommendations, repeat measurements and a verifier. Other application, ORM and Livewire work continued in the same checkout during measurement. [Changes and boundaries](changes.json) distinguishes those moving files from the database change.

The [first physical inventory](schema-before.json) is a new installation through the original 13 filenames. The [second](schema-after.json) adds the group lookup migration, rolls it back and reapplies it. Original runtime behavior was separately captured before editing the old files. Reconstructing the starting column/index set on final code includes the safer ownership markers. It cannot reproduce the old unsafe rollback by itself. Compare [ownership outcomes](ownership.json) and the [historical study](metrics/ownership.json).

| Boundary | Verified before writes |
| --- | --- |
| Testbench | `testing`, connection `testbench`, SQLite `:memory:`, no host, empty table list, empty connection prefix, `wirechat_`, repository `migrations`, array cache, sync queue and Testbench public disk. Ordinary Testbench had FK enforcement **off**. Dedicated tests verify it on before opening transactions. |
| Schema and performance probes | Minimal Laravel container, `testing`, connection `fixture`, fresh repository, no cache, queue or disks registered. SQLite uses an independent memory database with FKs on. Server runs require newly initialized private data directories, local sockets, networking off, exact database names and empty schemas. |
| Laravel hosts | New private directories, application keys, local storage, array cache and session, sync queue, testing config and migration ledger checked before each command. SQLite checks the exact file and inode. Server cases additionally verify the selected driver, database, data directory and FK enforcement. |
| Concurrent writers | New private SQLite files per trial. [Separate writer matrix](sqlite-writers.md) records the journal, contention and integrity checks. |

## Physical diff

All four drivers produced 11 tables, 122 columns, 11 primary keys, seven foreign keys, four unique secondary keys and **41 → 43** secondary indexes on ordinary integer-key installs. The SQLite integer primary key is a rowid alias, so a count of physical `sqlite_schema` index rows excludes it. The server primary access paths are likewise separate from the 41 / 43 totals. No type conversion, timestamp change, new FK, constraint removal or table rebuild is part of the additive migration.

[Catalog](../../../tests/Performance/Phase07/Catalog.php) uses Laravel's table, column, index and FK APIs alongside SQLite extended metadata, InnoDB SHOW statements and PostgreSQL catalogs. See [Laravel's database inspection APIs](https://laravel.com/docs/13.x/database#inspecting-your-databases), [SQLite pragmas](https://www.sqlite.org/pragma.html), [MySQL statistics](https://dev.mysql.com/doc/refman/8.4/en/information-schema-statistics-table.html) and [PostgreSQL pg_index](https://www.postgresql.org/docs/17/catalog-pg-index.html). All rows were generated. No existing application or user database was read, copied or changed.
