# 30 · Database compatibility and server isolation

| Engine | Version | Connection settings | Integer assertions | UUID assertions |
| --- | --- | --- | --- | --- |
| sqlite | 3.45.2 | UTC, in memory | 48 | 48 |
| mysql | 8.4.13 | UTC, REPEATABLE READ, strict + full GROUP BY | 52 | 51 |
| mariadb | 11.8.9 | UTC, REPEATABLE READ, snapshot isolation ON, strict + full GROUP BY | 50 | 49 |
| pgsql | 17.2 | UTC, READ COMMITTED | 50 | 49 |

Each row ran twice, with the `chat_` package prefix alone and with the `host_` connection prefix as well. The 16 single-workflow tests passed 794 assertions. [compatibility-matrix.json](compatibility-matrix.json) records the settings. These are targeted server checks. The complete default Pest suite runs on Testbench SQLite.

A second series added five assertions per test for the active membership page. All 16 passed with 874 assertions, including unchanged refresh and exit on the next request. The additional section of the matrix uses the same settings. The commands in the guide run the latest version, including the subsequent checks below.

A third series in the shared checkout also verified a separate change to the list-marker SQL. The built-in list now branches on a nullable participant marker and lets a known date bound the history lookup. The public subqueries and custom-model path still use the original join. The [additional plans](execution-plans.json) are under `integrated_marker_lists` for the doubly prefixed fixture, apart from the primary comparison. Across all four engines, both key modes and both prefix modes, the extended run passed **16 tests with 1,066 assertions**. The expected counts were 22 with a null marker, 1 at the cutoff tied with post 20, 0 after reading and 0 without membership. Only a positive count returned 1 for the indicator. These are checks on the synthetic fixture and do not establish the cost of the new list query at deployment scale.

A fourth series after a separate update to history reads checked the actual older and newer page methods, both excluding and including the newer boundary. Imported post 24 appears at the end of the older page and invisible posts 22 and 23 remain absent. The new methods passed 1,114 assertions in 16 workflows, including both prefixes with MySQL. The proof covers correct selection. It does not measure the effect of MySQL's advisory index hint. The recorded history plans describe the underlying boundary query. The follow-up added a concrete MySqlConnection check before the driver-specific calls. An alternative Laravel connection can still run the plain Eloquent query. See `history_pages` in [compatibility-matrix.json](compatibility-matrix.json).

The test harness creates a new private data directory per process, disables TCP, checks the server data directory and verifies the socket, generated database name and empty schema. SQLite uses only `:memory:`. The checks include overlapping morph aliases, chronological history, soft and personal deletes, unread aliases and stale markers, mixed search with escaped characters, group and private reads, approvals, invitations, former members, pending counts and UUID dismissal. Server profiles include only structural labels and execution statistics for generated read queries.

* [SQLite 3.45.2](https://www.sqlite.org/releaselog/3_45_2.html) uses [EXPLAIN QUERY PLAN](https://www.sqlite.org/eqp.html).
* [MySQL 8.4 EXPLAIN](https://dev.mysql.com/doc/refman/8.4/en/explain.html) supplied JSON estimates and executed ANALYZE for the selected reads.
* [MariaDB ANALYZE FORMAT=JSON](https://mariadb.com/docs/server/reference/sql-statements/administrative-sql-statements/analyze-and-explain-statements/analyze-format-json) supplied query execution details.
* [PostgreSQL 17 EXPLAIN](https://www.postgresql.org/docs/17/using-explain.html) ran with ANALYZE, BUFFERS and JSON.

## Separate outer-transaction check

MySqlConversationSnapshotTest passed six assertions on MySQL. MariaDB with `innodb_snapshot_isolation=1` returned error 1020 after three assertions when the transaction attempted a locking read of a conversation committed after its original consistent read. [Phase 01](../phase-01/27-testing-baseline.md) already observed that case. A separate disposable server with the option off passed six assertions plus the two workflow tests. See [MariaDB system variables](https://mariadb.com/docs/server/server-usage/storage-engines/innodb/innodb-system-variables). No persistent server setting was changed. Do not silently relax isolation. A retry or ownership decision belongs at the outer transaction boundary.

Integer account and action keys remain separate from the conversation ID mode. Binary UUIDs, arbitrary string morph keys, other collations or time zones, read replicas, custom native UUID action schemas and cross-server relationship joins were not certified.

[Phase 06 contents](README.md)
