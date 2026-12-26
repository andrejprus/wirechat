# Schema, indexes and SQLite rollback

**2026-12-26 · Investigation status COMPLETE_WITH_LIMITATIONS**

Three findings affect upgrade decisions.

1. **Check index ownership before rolling back.** Both index migrations can remove a pre-existing, same-named host index, including a standalone unique index. A successful migration log entry does not establish who created an index.
2. **Check the actual list of migrations to reverse.** On SQLite with 200,000 messages, dropping the messages table took 14 minutes 52.82 seconds. Rolling back just the two index migrations took 6.30 ms in a separate run. A third step also removed reactions.
3. **Inspect participant identifiers separately from conversation UUIDs.** The default participant morph ID rejected UUIDs on all three server engines. Even `wirechat:upgrade-morph-columns --dry-run` created four duplicate indexes on every engine.

No historical migration, published host migration or application database was changed by these experiments. All destructive operations below ran on newly generated fixtures. The findings still apply to the code under test.

## Scope and evidence

The reference is `58c9b821`, three commits and 197 changed files after `b93676d8`. The current checkout moved the package into `app/`. The 13 files under [database/migrations](../../../database/migrations) and `config/wirechat.php` still matched the reference. The migration tree ID was `299ff9e34c859c4a29ef2a509e1f80ad569a8f63`. The workload used the current [Conversation model](../../../app/Models/Conversation.php). Other ORM and locale work was in progress in this checkout.

The [Phase 01 schema](../phase-01/08-database-schema.md), [v0.6.0 upgrade](../phase-01/42-upgrade-path.md) and [index-scale.json](../phase-01/metrics/index-scale.json) describe earlier code and remain historical evidence. Phase 01 retains its recorded status of `complete_with_limitations`. This investigation covers the database questions below. It does not certify the whole of Phase 07 or repeat the old-release upgrade.

| Evidence | Contents |
| --- | --- |
| [schema.json](metrics/schema.json) | Eight migration runs, column types, nullability, ordered keys, FK actions, host conflicts, UUID probes, DDL and morph command results |
| [rollback.json](metrics/rollback.json) | Statement timings, plans, row counts, step boundaries and integrity checks |
| [ownership.json](metrics/ownership.json) | All seven target indexes in nine SQLite installation states |
| [participant.json](metrics/participant.json) | Deletion medians and individual samples with and without authored messages |
| [overlaps.json](metrics/overlaps.json) | Index pages, read plans before and after statistics, insert samples and FK lookup plans |
| [server-overlaps.json](metrics/server-overlaps.json) | PostgreSQL, MySQL and MariaDB plans, allocated index space, selected IDs and insert samples |

## Rebuilt schema

PHP 8.6.0, Laravel 13.49.0. Each engine ran once with integer conversation IDs and prefix `wirechat_`, then with UUIDv7 IDs and prefix `probe_`. The [schema probe](../../../tests/Performance/Schema/schema.php) executed the package migrations with Laravel's migrator, read the catalog, exercised references, reset all 13 migrations and reinstalled. Every run left only the migrations table after reset and reproduced its original schema on reinstall.

All eight installations had **11 tables, 122 columns, 11 primary keys, 41 secondary indexes including four unique indexes, and seven foreign keys**. The JSON uses a trailing `?` for nullable columns and reports primary keys separately. An in-place, read-only comparison of local SQLite metadata and the migration ledger matched the integer fixture for all 13 migration names, table columns and nullability, ordered indexes and uniqueness, and foreign keys with their actions. No message bodies or identities were required.

| Table | Columns | Secondary indexes | Unique columns, excluding the primary key |
| --- | ---: | ---: | --- |
| actions | 9 | 4 | |
| attachments | 11 | 1 | |
| conversations | 7 | 1 | |
| groups | 15 | 1 | |
| invites | 17 | 7 | token |
| join_requests | 13 | 6 | |
| message_reactions | 6 | 2 | message_id, participant_id |
| message_requests | 13 | 6 | |
| messages | 11 | 4 | |
| participants | 14 | 7 | conversation_id, participantable_id, participantable_type |
| settings | 6 | 2 | owner_type, owner_id |

### Foreign keys

A child lookup counts as covered when the full FK column list starts an index in the same order. For example, the unique reaction pair covers searches by message. It needs a separate lookup for searches by participant.

| Child | Parent | On delete | Leading columns of supporting indexes |
| --- | --- | --- | --- |
| participants.conversation_id | conversations.id | CASCADE | conversation_id, participantable_id, participantable_type |
| messages.conversation_id | conversations.id | CASCADE | conversation_id alone and (conversation_id, created_at, id) |
| messages.participant_id | participants.id | CASCADE | participant_id |
| messages.reply_id | messages.id | SET NULL | reply_id |
| message_reactions.message_id | messages.id | CASCADE | message_id, participant_id |
| message_reactions.participant_id | participants.id | CASCADE | participant_id |
| message_requests.conversation_id | conversations.id | SET NULL | conversation_id, status |

SQLite and PostgreSQL had three uncovered children after `2026_12_25_000001`. Migration `000002` covered `messages.reply_id` and `000003` covered the two `participant_id` columns. InnoDB supplied child indexes in MySQL and MariaDB from the outset. The names therefore differ across engines. All seven keys were covered at the end. See [SQLite child indexes](https://www.sqlite.org/foreignkeys.html#fk_indexes), [PostgreSQL foreign keys](https://www.postgresql.org/docs/17/ddl-constraints.html#DDL-CONSTRAINTS-FK) and [MySQL foreign key rules](https://dev.mysql.com/doc/refman/8.4/en/create-table-foreign-keys.html).

Direct SQL deletion of a conversation left the group row on every engine. `groups.conversation_id` has an index but no FK. `join_requests.invite_id` also has no FK. These results concern database enforcement. Model-level cleanup can have additional effects.

## Why SQLite appeared to hang

[The old upgrade report](../phase-01/42-upgrade-path.md) stopped a full teardown at about 12 minutes. [The new trace](metrics/rollback.json) completed on SQLite 3.45.2, in memory, with FK enforcement enabled, one batch of 13 migrations, one conversation, two participants, one author, 200,000 messages and zero replies. The timer excludes installation and seeding.

| Run with 200,000 messages | Total elapsed | Time in DROP messages | Result |
| --- | ---: | ---: | --- |
| Last two migrations | 6.296 ms | — | All messages and the seeded reaction survived reinstallation |
| Last three migrations | 7.052 ms | — | Messages survived. The reactions table returned empty |
| Entire batch, package indexes | 892,928.83 ms | 892,822.77 ms | Only the migration log remained |
| Entire batch, retained reply lookup | 1,349.384 ms | 1,213.41 ms | No replies, no planner statistics |
| Entire batch, retained reply lookup | 792.983 ms | 700.61 ms | 20,000 replies, after ANALYZE |
| Entire batch, retained non-null reply lookup | 573.489 ms | 489.65 ms | No replies, after ANALYZE |
| Entire batch, retained non-null reply lookup | 715.067 ms | 626.65 ms | 20,000 replies, after ANALYZE |

**The single statement `DROP TABLE IF EXISTS "wirechat_messages"` accounted for 99.99% of elapsed time.** In that same full run the two index migrations themselves took 2.37 ms and 4.86 ms to reverse. Removing the settings migration took 93.13 ms.

With FKs enabled, [SQLite performs an implicit delete before dropping a table](https://www.sqlite.org/lang_droptable.html). By that point `000002` has already removed the reply index. The self-reference `messages.reply_id → messages.id ON DELETE SET NULL` still needs to find children for each parent. Even when every reply is null, the plan shows two scans of messages. Retaining an independently named reply lookup changed the second scan to `SEARCH ... (reply_id=?)`.

The size controls support repeated scanning. The stock DROP took 16.17 ms for 500 rows, 61.29 ms for 1,000, 1,284.80 ms for 4,000 and 4,832.27 ms for 8,000. At 4,000 rows, retaining a participant lookup still took 1,141.61 ms. Retaining the reply lookup reduced this to 14.62 ms. After `ANALYZE` on all-null replies, SQLite scanned the ordinary reply index instead of seeking and took 698.87 ms. A partial lookup with `WHERE reply_id IS NOT NULL` restored the seek and took 9.08 ms. Each trial passed `foreign_key_check` and `integrity_check`.

**Operational decision.** Read the migration ledger and the installed files before selecting rollback steps. The historical v0.6.0 trial ended with `000001` and `000002`. The current clean installation ends with `000002` and `000003`. Application migrations and batch boundaries can change either result. Reapplying a create-table migration cannot restore removed rows. For an intentional full SQLite teardown, test a separately named reply lookup that survives until the table goes away, inspect the actual DROP plan and keep FK enforcement enabled. The measurements exclude the cost of building an experimental index and collecting statistics. They do not justify adding a second index to every installation.

## Index ownership during rollback

Both [000002](../../../database/migrations/2026_12_25_000002_add_wirechat_performance_indexes.php) and [000003](../../../database/migrations/2026_12_25_000003_add_wirechat_lookup_indexes.php) check an ordered column list in `up()` and an index name in `down()`. Laravel's `Schema::hasIndex` checks the supplied name or exact column list. These calls establish neither provenance nor the predicate of a partial index. The migration log records the migration as a whole.

The [63-case SQLite matrix](metrics/ownership.json) used a fresh database for every cell. Each row below applied to all seven names.

| Host state | Up | Down |
| --- | --- | --- |
| Absent | Creates package index | Restores initial definitions |
| Same columns, another name | Skips | Preserves host index |
| Same name and columns | Skips | **Drops host index** |
| Same name and columns, standalone UNIQUE | Skips | **Drops host uniqueness** |
| Same name, different columns | Fails | No log entry. Earlier indexes in the same migration can remain |
| Same name, different columns, plus equivalent under another name | Skips | Drops the unrelated namesake. The equivalent survives |
| Same name on another SQLite table | Fails | No log entry |
| Different name with a partial predicate `id < 10` | Skips despite limited coverage | Preserves partial index |
| Host replaces a package index under its original name after up | Initially creates | Drops the host replacement |

On SQLite, failed creation left zero to three earlier indexes depending on position. PostgreSQL, MySQL and MariaDB also lost same-named host indexes for `groups_conv_idx` and `actions_target_type_idx`. The two engine variants exercised ordinary and standalone unique indexes respectively. Constraint-backed unique indexes and engine-specific name collisions on other tables require separate checks.

### Preflight for published migrations

1. Read the host's prefix, resolved model tables, published files and migration log. Index names below include the configured prefix at runtime.
2. Inspect both the name and ordered columns. Include uniqueness, constraints, sort order, expressions and partial predicates from the engine catalog. Check the schema-wide name namespace where applicable.
3. Establish provenance from installation history before reversal. Resolve conflicts before applying changes. If provenance is unknown, avoid a blind `down()` and review each proposed change with the owner. An exact match on both name and columns can still belong to the host.
4. For future migrations, record which indexes the installer created and compare current definitions before removing any. Preserve unowned or replaced objects. Existing migration records alone cannot identify historical ownership.

| Migration | Name suffix | Table and ordered columns |
| --- | --- | --- |
| 000002 | groups_conv_idx | groups (conversation_id) |
| 000002 | participants_morph_idx | participants (participantable_id, participantable_type) |
| 000002 | messages_conv_date_idx | messages (conversation_id, created_at, id) |
| 000002 | messages_reply_idx | messages (reply_id) |
| 000003 | actions_target_type_idx | actions (actionable_id, actionable_type, type) |
| 000003 | messages_participant_idx | messages (participant_id) |
| 000003 | reactions_participant_idx | message_reactions (participant_id) |

This read-only Laravel check prints the current catalog for the affected package tables on the configured connection. Run it in the intended host context. A missing table can be normal before installation.

```php
use Illuminate\Support\Facades\Schema;
use Wirechat\Wirechat\Facades\Wirechat;

foreach ([
    Wirechat::groupModelTable(),
    Wirechat::participantModelTable(),
    Wirechat::messageModelTable(),
    Wirechat::actionModelTable(),
    Wirechat::messageReactionModelTable(),
] as $table) {
    if (Schema::hasTable($table)) {
        dump($table, Schema::getIndexes($table), Schema::getForeignKeys($table));
    }
}
```

For full definitions check `sqlite_schema.sql` on SQLite, `pg_get_indexdef` and `pg_index` on PostgreSQL, or `SHOW CREATE TABLE` on MySQL and MariaDB. Catalog output alone cannot establish index ownership.

## Overlaps, read plans and write cost

[SQLite trials](metrics/overlaps.json) used 2,000 conversations, 4,000 participants, 200,000 messages and 20,000 rows each in actions, join requests and settings. The test identified non-unique leading column lists covered by another index. It temporarily removed one candidate at a time inside a transaction on generated data, then rolled back. The unique settings index stayed in place for every read and write trial.

| Short index | Alternative | Size in KiB, short / alternative | 5,000 inserts in ms, both / without short |
| --- | --- | ---: | ---: |
| actions (actionable_id, actionable_type) | Add type | 988 / 1,164 | 7.105 / 5.300 |
| join_requests (joinable_id, joinable_type) | Add status | 344 / 536 | 9.429 / 7.579 |
| messages (conversation_id) | Add created_at, id | 2,420 / 7,768 | 8.141 / 6.833 |
| settings (owner_type, owner_id) | Same columns, UNIQUE | 340 / 340 | 2.084 / 1.600 |

Size estimates use the change in free pages at 4,096 bytes per page with auto-vacuum off. Inserts are medians of 11 alternating runs after warm-up, including SQL row generation and excluding schema setup, rollback and durable commits. Read medians use 21 executions after warm-up. These estimates describe an in-memory workload on this machine.

- The authenticated `withLastMessageId()` query used the ordered message index with the action lookup. For 30 conversations, six newest messages were deleted for the viewer. Tied timestamps resolved by ID and all 30 selected IDs matched expectations. After `ANALYZE`, median reads took 135.9 µs with both message indexes and 135.8 µs with the longer one alone. The regular feature tests also exercise `loadLastMessages()`, custom `lastMessage()` relations, message visibility and unread agreement.
- Counts and the FK check on conversation deletion used the short message index when present and could use the longer one when absent. History ordered by date and ID used the longer index. A separate synthetic ID-only ordering needed a temporary sort without the short index, moving from 10.7 to 21.4 µs. This query illustrates a possible host dependency.
- The measured action and join lookups used the longer indexes after statistics. Settings lookup preferred the unique index. All compared query results matched with and without each shorter index.

### Server comparison

The [server workload](../../../tests/Performance/Schema/server-overlaps.php) used the same [lookup queries](../../../tests/Performance/Schema/OverlapWorkload.php) and row counts. Each engine had two independently generated integer-key databases. One contained all package indexes. The other omitted all four short non-unique indexes before seeding. Both retained the three message FKs and the unique owner index. Every measured lookup returned the same IDs or counts across variants, including all 30 expected latest messages.

| Engine | Index pair | Allocated KiB, short / alternative | 5,000 inserts in ms, both / without short |
| --- | --- | ---: | ---: |
| PostgreSQL | actions | 1,344 / 1,512 | 14.877 / 12.060 |
| PostgreSQL | join_requests | 264 / 416 | 17.382 / 18.562 |
| PostgreSQL | messages | 1,352 / 8,048 | 25.790 / 26.433 |
| PostgreSQL | settings | 632 / 632 | 8.170 / 7.007 |
| MySQL | actions | 1,552 / 1,552 | 28.884 / 29.884 |
| MySQL | join_requests | 1,552 / 1,552 | 33.255 / 30.555 |
| MySQL | messages | 4,624 / 5,648 | 30.602 / 28.037 |
| MySQL | settings | 1,552 / 1,552 | 33.605 / 29.182 |
| MariaDB | actions | 1,552 / 1,552 | 13.912 / 12.217 |
| MariaDB | join_requests | 1,552 / 1,552 | 17.425 / 16.509 |
| MariaDB | messages | 4,624 / 5,648 | 17.774 / 15.384 |
| MariaDB | settings | 1,552 / 1,552 | 7.629 / 5.001 |

PostgreSQL sizes use `pg_relation_size`. InnoDB sizes use the `size` entry in `mysql.innodb_index_stats` multiplied by the page size after table analysis. Allocation granularity can give different indexes the same size. Each server batch used a new ID range, one warm-up and 11 timed INSERTs, each followed by a rollback outside the timer. The two installations ran sequentially. Cache state, background cleanup, logging and row generation contribute to variability. Avoid ranking engines or inferring a reliable gain from these small differences.

In the recorded plans, all three engines used the short message index for counting when available and the ordered index for dated history. PostgreSQL and MariaDB chose the ordered index for the latest visible message. MySQL chose the short index with a filesort, then the longer index with a filesort in the second database. MySQL and MariaDB used the shorter action lookup even for the three-column point query in the first database. PostgreSQL used both action indexes within the full list query. All three chose the unique settings index for owner lookup.

The table gives the first run. A second set of six fresh databases reproduced every captured plan node, result ID and count. The `repeat` fields preserve the second series of write timings and sizes. The MySQL message comparison changed from 30.602 / 28.037 ms to 28.414 / 28.938 ms. The apparent benefit reversed for MySQL actions and join requests and for PostgreSQL join requests as well.

**Decision.** Keep all indexes. The non-unique settings lookup is the clearest candidate for further study. Check index ownership, real host queries, FK dependencies, disk writes and plans on each target installation before any change. Retain the uniqueness constraint.

### Latest visible message and unread agreement

[ConversationProbe](../../../tests/Performance/Schema/ConversationProbe.php) used the real Eloquent models with an authenticated reader, two participants and three messages. IDs 1 and 2 have identical timestamps. ID 3 is an older import. On all eight engine and conversation-key combinations, history, lazy and eager `lastMessage()`, and `withLastMessageId()` followed by `loadLastMessages()` agreed. Sender resolution returned the expected account. The list count, count method, unread collection and total count also agreed, and the existence flag matched the count.

| Reader state | Latest visible ID | Unread |
| --- | ---: | ---: |
| Initial tie | 2 | 3 |
| Participant deletes message 2 for themselves | 1 | 2 |
| Read marker set at the older import | 1 | 1 |
| Clear marker set at the tied timestamp | None | 0 |

These are 32 checks of reader state across the four engines. The `conversation` entries in [schema.json](metrics/schema.json) retain the result per query path.

## Participant deletion under different distributions

[Historical timings](../phase-01/metrics/index-scale.json) for a participant with no authored messages were 30.92 ms before, 0.05 ms with an experimental index and 0.18 ms after `000003`. The first and last differ by about 172× on that fixture. [New measurements](metrics/participant.json) used a different fixture with 200,000 messages and zero reactions. Values below are medians of 11 timed DELETE statements after warm-up. Each trial checked row counts and rolled back.

| SQLite distribution and statistics | Zero messages by target | 1,000 messages by target |
| --- | ---: | ---: |
| Before 000003 | 6.2834 ms | 9.6684 ms |
| After 000003 | 0.0157 ms | 2.4790 ms |
| Statistics collected with one author and all replies null | 5.9336 ms | 6,033.5490 ms |
| Same distribution plus non-null reply lookup | 5.3430 ms | 7.1105 ms |
| Fresh fixture with 200 authors and 20,000 replies, after ANALYZE | 0.0150 ms | 2.4814 ms |

In the deliberately skewed fixture, 1,000 messages were reassigned **after** collecting statistics for a single author. The plan scanned the participant index, then repeatedly scanned the reply index on cascading deletes. The partial reply lookup restored reply seeks. The separately generated mixed fixture used indexed searches for both keys. The extreme timing depends on skew and stale statistics. Treat it as a diagnostic case. The results do not predict production performance.

## UUIDs and the morph upgrade command

[Engine probes](metrics/schema.json) round-tripped an integer or a model-generated UUIDv7 through conversations, participants, messages, groups and message requests. Both modes exercised reply and request nulling and cascade deletion. Separate updates tested one UUID in each of 13 polymorphic identifiers under Laravel's default numeric morph configuration. Each write used its own transaction.

| Engine | Conversation ID, integer / UUID mode | UUID in default morph ID columns |
| --- | --- | --- |
| SQLite 3.45.2 | integer / varchar | All 13 round-tripped as text under integer affinity |
| PostgreSQL 17.2 | bigint / uuid | All 13 rejected, SQLSTATE 22P02 |
| MySQL 8.4.13 | bigint unsigned / char(36) | All 13 rejected, HY000, code 1366 |
| MariaDB 11.8.9 | bigint unsigned / uuid | All 13 rejected, 22007, code 1366 |

`uses_uuid_for_conversations` controls conversation references. The default `participants.participantable_id` remains numeric, as do the other polymorphic IDs in the tested schema. Inspect every participating model and its related actions, attachments, settings, invitations, join requests and message requests before choosing UUID identity types. A successful SQLite insert alone cannot establish portability.

**Preview writes to the schema.** The [morph upgrade command](../../../app/Console/Commands/UpgradeMorphColumns.php) skips column conversion during `--dry-run` but still reaches its index block. On a fresh installation on each engine, preview returned 0 and added four indexes with existing equivalents, taking the secondary index count from 41 to 45. Their names were `actions_actionable_idx`, `actions_actor_idx`, `actions_type_idx` and `attachments_attachable_idx`. These names do not include the table prefix. Avoid using this command for read-only inspection.

A separate fresh installation tested the actual command. SQLite returned 1 and added the same four indexes without converting any columns. The three server engines returned 0 and accepted UUIDs in exactly three fields afterwards, `actions.actionable_id`, `actions.actor_id` and `attachments.attachable_id`. MySQL and MariaDB also made those columns nullable. PostgreSQL retained their non-null constraint. None converted the participant identifier. These trials used empty tables for conversion, followed by inserts and update probes. They do not establish that conversion of existing application records is safe.

## Building indexes with less disruption

The isolated server probe created and removed an ordinary index on `groups(type)` through Laravel, outside a transaction. The database accepted each statement and returned the index through catalog inspection. These are capabilities of the tested engines. The two published migrations use plain `index()`.

- PostgreSQL accepted `->online()` as `CREATE INDEX CONCURRENTLY`. It requires execution outside a transaction block. A future Laravel migration using it needs `$withinTransaction = false`. Plan for waits and review invalid indexes if the build fails. See [PostgreSQL concurrent builds](https://www.postgresql.org/docs/17/sql-createindex.html#SQL-CREATEINDEX-CONCURRENTLY).
- MySQL and MariaDB accepted `->inplace()->lock('none')` as `ALGORITHM=INPLACE, LOCK=NONE` for this secondary index. Confirm support for the exact table and operation. Allow for metadata locks, storage and concurrent writes. See [MySQL InnoDB online DDL](https://dev.mysql.com/doc/refman/8.4/en/innodb-online-ddl-operations.html) and [Laravel schema operations](https://laravel.com/docs/13.x/migrations).
- SQLite needs a write window. In the participant experiment `000003` took 22.828 ms for all three indexes on generated in-memory data. That measurement excludes disk contention and competing writers.

The `held_write` probes in [schema.json](metrics/schema.json) repeated the server builds with an uncommitted update on a second connection. PostgreSQL exhausted a 500 ms lock timeout with SQLSTATE `55P03` and left an invalid index in both key modes. MySQL and MariaDB exhausted a one-second metadata lock timeout with code 1205 and left no index. The limits were deliberately short. These times measure the configured wait, not normal build duration. Before retrying, inspect the blocking transaction, catalog state and, on PostgreSQL, `pg_index.indisvalid`. A name alone cannot establish that a failed build produced a usable index.

## Reproduction and limits

The focused suite passed 65 tests with 402 assertions. A full Pest run passed 2,002 tests with 21,744 assertions, including the opt-in MySQL transaction test using a disposable socket. The legacy UUID case in `tests/Unit/Models/ConversationTest.php` has an explicit skip. The five new feature tests ran. Larastan passed for the application and separately for the investigation code. Pint passed on the investigation files. Repository-wide Pint also found formatting issues in unrelated in-progress edits.

Run from the repository root with the project's PHP dependencies installed. [Fixture.php](../../../tests/Performance/Schema/Fixture.php) builds an isolated Laravel container with in-memory SQLite and FK enforcement. [DatabaseSchemaTest.php](../../../tests/Feature/DatabaseSchemaTest.php) exercises Testbench with a custom prefix, UUID conversations, integer participants, message attachment and action morphs, indexed latest-message selection, a rejected invalid FK, cascade and SET NULL behavior, and preservation of a host reply lookup under a different name.

The quick checks below replay local probes and validate the captured results. They deliberately skip the long full-size teardown. The verifier compares engine results and plans to this particular audit. A changed migration, fixed defect, or different SQLite planner can require a review of that evidence.

```sh
php vendor/bin/pest tests/Feature/DatabaseSchemaTest.php tests/Feature/MigrationsUuidTest.php tests/Feature/PerformanceIndexMigrationTest.php tests/Feature/LookupIndexTest.php tests/Feature/LastMessageTest.php tests/Feature/MessageVisibilityTest.php tests/Feature/UnreadAgreementTest.php tests/Feature/Chat/MessageActionsUuidTest.php
php tests/Performance/Schema/verify.php schema
php tests/Performance/Schema/verify.php ownership
php tests/Performance/Schema/verify.php rollback
php tests/Performance/Schema/verify.php overlaps
php tests/Performance/Schema/verify.php report
```

[Schema](../../../tests/Performance/Schema/schema.php), [ownership](../../../tests/Performance/Schema/ownership.php), [overlap](../../../tests/Performance/Schema/overlaps.php), [participant](../../../tests/Performance/Schema/participant.php) and [rollback](../../../tests/Performance/Schema/rollback.php) scripts print JSON to standard output. Run each trial in a new process. The last command took about 15 minutes on the test machine.

```sh
php tests/Performance/Schema/schema.php integer
php tests/Performance/Schema/schema.php uuid
php tests/Performance/Schema/ownership.php
php tests/Performance/Schema/overlaps.php
php tests/Performance/Schema/participant.php
php tests/Performance/Schema/rollback.php full 4000
php tests/Performance/Schema/rollback.php participant-index 4000
php tests/Performance/Schema/rollback.php reply-analyzed 4000
php tests/Performance/Schema/rollback.php step-2 200000
php tests/Performance/Schema/rollback.php step-3 200000
php tests/Performance/Schema/rollback.php reply-index 200000
php tests/Performance/Schema/rollback.php reply-mixed 200000
php tests/Performance/Schema/rollback.php partial-analyzed 200000
php tests/Performance/Schema/rollback.php partial-mixed 200000
php tests/Performance/Schema/rollback.php full 200000
```

[servers.py](../../../tests/Performance/Schema/servers.py) requires a non-root account, Python 3, the relevant PHP PDO driver and the directory holding local server and client binaries. Each invocation initializes a new private data directory, disables TCP, verifies the socket and data directory, creates one empty database per mode, and shuts down the instance before removing its temporary files. It accepts no existing connection string. Replace the sample binary paths with the installed directories.

```sh
python3 tests/Performance/Schema/servers.py pgsql /path/to/postgresql/bin
python3 tests/Performance/Schema/servers.py mysql /path/to/mysql/bin
python3 tests/Performance/Schema/servers.py mariadb /path/to/mariadb/bin
python3 tests/Performance/Schema/servers.py pgsql /path/to/postgresql/bin --overlaps
python3 tests/Performance/Schema/servers.py mysql /path/to/mysql/bin --overlaps
python3 tests/Performance/Schema/servers.py mariadb /path/to/mariadb/bin --overlaps
```

**LIMITATIONS.** All engines used generated data. The server checks combine small schema and contention probes with separate 200,000-message plan, allocation and write experiments. The large rollback, participant-deletion distribution controls, detailed nine-case ownership matrix and repeated read timings are SQLite-specific. Real lock duration, replication, disk growth, concurrent production workloads, alternate morph defaults, custom migrations and engine upgrades were outside these measurements. Any change to ownership tracking, command behavior, UUID storage or rollback ordering needs its own compatibility review.
