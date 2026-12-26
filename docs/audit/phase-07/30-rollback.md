# SQLite rollback boundaries and timings

**Keep the database intact when reverting compatible application code.** If the schema itself must change, inspect the host's migration ledger, published files and ownership markers before selecting any rollback. Laravel [selects migrations by batch or step](https://laravel.com/docs/13.x/migrations#rolling-back-migrations). Other host migrations can sit between package files. Require a verified restore path before any destructive operation. See the [deployment runbook](36-deployment-runbook.md).

On a shared test machine, the original 13-file rollback on 200,000 messages took 63 minutes 50 seconds. The final 14-file median was 726.540 ms. The key change was keeping the reply self-reference searchable until the messages table disappears. Each full rollback destroyed all package data on a fresh in-memory fixture.

## Which data survives

The [step-by-step trials](rollback-times.json) each used a newly generated SQLite database with 200,000 messages, one synthetic reaction and foreign keys enabled. Each run preserved the message count, passed SQLite integrity checks and reapplied the selected files.

| Steps in this fixture | Earliest file reversed | Rollback ms | Reactions after reapplication |
| ---: | --- | ---: | ---: |
| 1 | 2026_12_26_000002 group lookups | 2.249 | 1 |
| 2 | 2026_12_25_000003 action and participant lookups | 5.365 | 1 |
| 3 | 2026_12_25_000002 performance indexes | 9.657 | 1 |
| 4 | 2026_12_25_000001 reactions table | 10.410 | 0 |

- Index-only reversals preserve rows. Keep the matching package with [LookupIndexes](../../../app/Support/LookupIndexes.php) available while executing the revised migrations. The helper leaves unmarked objects alone. Earlier published copies can remove a same-named host index, even a unique one.
- [Reversing reactions](../../../database/migrations/2026_12_25_000001_create_wirechat_message_reactions_table.php) drops the table. Disable dependent features first. Reapplying creates an empty table. In the 13-file controls this boundary was **step 3**, with 15.159 ms measured for rollback. Reversing two files took 18.821 ms and kept the reaction. The [consumer tests](29-upgrade-path.md) also compare stored data and host customizations.
- Going back farther removes settings, metadata columns on six tables and a group invitation flag. A full package teardown removes every package table. Never use these fixture step counts as a general recovery command.

## What made a full rollback slow

[SQLite performs an implicit delete during DROP TABLE](https://www.sqlite.org/lang_droptable.html) when foreign keys are enabled. By the time the messages migration reverses, the performance migration has removed the reply index. The self-reference `messages.reply_id → messages.id ON DELETE SET NULL` still requires a [child lookup](https://www.sqlite.org/foreignkeys.html#fk_indexes) for every parent, including histories without replies.

On the original 200,000-row run, `DROP TABLE IF EXISTS "wirechat_messages"` took 3,830,149.41 ms, or 99.999% of the full rollback. The two index reversals together took 4.50 ms. Reversing settings took 60.32 ms. The SQL trace shows native `ALTER TABLE ... DROP COLUMN` calls, which can [rewrite stored rows](https://www.sqlite.org/lang_altertable.html#altertabdropcol). Laravel emitted no table-copy sequence or FK changes.

The original [query plan](https://www.sqlite.org/eqp.html) showed two scans of messages. Independent controls on 10,000 rows isolated the missing key. Each elapsed time below covers only DROP, excluding setup of the experimental index.

| Index deliberately retained through DROP | Statistics | Child lookup | DROP ms |
| --- | --- | --- | ---: |
| None | Fresh | Table scan | 8,766.04 |
| Participant | Fresh | Table scan | 8,041.37 |
| Reply | Fresh | Index search | 53.23 |
| Reply, all values null | ANALYZE | Covering index scan | 10,025.11 |

At 200,000 rows, retaining a [partial index](https://www.sqlite.org/partialindex.html) on `reply_id WHERE reply_id IS NOT NULL` restored `SEARCH ... (reply_id=?)` after ANALYZE. DROP took 856.41 ms without replies and 1,278.88 ms with 20,000 replies.

The [corrected messages down method](../../../database/migrations/2024_11_01_000004_create_wirechat_messages_table.php) builds that partial index immediately before an intentional SQLite DROP when enforcement is active and the column exists. The first table scan remains necessary. The second becomes a search. The index exists only during teardown. It consumes build time and space, then disappears with its table. The transaction reverses the build if a host constraint blocks DROP. A [regression test](../../../tests/Feature/Database/MessageTeardownTest.php) covers this failure and an unrelated same-named host index.

A normal upgrade leaves existing published files unchanged. Compare the installed `down()` locally before planning an intentional teardown. Avoid forcing publication or relying on this optimization for old copies.

## When COMMIT fails

SQLite can [reject a deferred foreign key at COMMIT](https://www.sqlite.org/foreignkeys.html#fk_deferred) and leave its transaction open. In a 25-message test, a host pin referenced one message with `DEFERRABLE INITIALLY DEFERRED`. The initial Phase 07 fix used Laravel's transaction callback and threw SQLSTATE 23000. Laravel reported level zero while PDO still had an open transaction. On that connection the table was absent until the probe explicitly rolled back.

The corrected method records the incoming transaction depth and rolls back to it on failure, including a failed commit. The same constraint error surfaced. This time PDO closed the transaction, all 25 messages and the pin survived, and `foreign_key_check` was empty. An immediate restriction also restored the table. Running that restriction inside a host transaction preserved the outer level and both pins until the caller rolled back.

Two file tests held a reader transaction over 25 messages on a second connection. With DELETE journaling and a local 25 ms writer timeout, the [commit returned SQLITE_BUSY](https://www.sqlite.org/lang_transaction.html) after DROP. All messages and indexes survived. Retrying after the reader released its transaction succeeded. In WAL mode the writer committed and the existing reader still saw 25 messages until its transaction ended. Both tests finished with clean integrity checks. This protects the failed step only. Earlier destructive migrations can already have committed.

## Space needed during teardown

In the statistics controls above, the experimental index existed during ANALYZE. For a closer comparison, two alternatives were built **after ANALYZE**, immediately before DROP on the 14-file schema. Both fresh indexes allowed a search. These are medians of three trials per index on 200,000 messages. Each cell lists the unfiltered index first and the partial index second.

| Replies | Additional live pages, full / partial | Build ms, full / partial | DROP ms, full / partial |
| ---: | ---: | ---: | ---: |
| 0 | 435 / 1 | 169.278 / 17.305 | 1,037.970 / 530.610 |
| 20,000 | 449 / 59 | 143.153 / 18.434 | 1,264.532 / 916.818 |
| 199,999 | 575 / 575 | 87.397 / 186.044 | 2,794.582 / 1,938.983 |

Each pair alternated order on the same generated database. The harness rolled back each CREATE and DROP pair, checking restored page, message and reply counts. The page delta uses [total pages](https://www.sqlite.org/pragma.html#pragma_page_count) minus [free pages](https://www.sqlite.org/pragma.html#pragma_freelist_count), with 4,096 bytes per page. It includes any catalog growth and excludes sort files and journal space. Excluding nulls saved substantial space in sparse histories. With every message after the first replying to its predecessor, both occupied the same number of pages and the partial build took longer in this sample.

## Isolating the change

The [series probe](../../../tests/Performance/Teardown/series.php) used PHP 8.6.0, Laravel 13.49.0 and in-memory SQLite 3.45.2 with `foreign_keys=1`. Each database had one conversation, two participants, one author and no replies or statistics. Before used the 13-file migration tree at `80e83ec`. After matched the 13-file tree at `5461be7`, differing only in the messages rollback. The original process resolved its file list and loaded the original anonymous migrations before editing. The trace verifies the order, transaction level and plan at DROP. Initial pilot runs hit a 300-second timeout at 50,000 rows and a manual stop to avoid concurrent heavy runs at 200,000. The serial baseline used a 14,000-second wall limit and a 3,900-second CPU soft limit.

Times below are milliseconds. Before and bulk DML rollback are single samples. After is the median of three independent installations per size. Each column has its own median. Bulk DML rolls back the initial inserts in a separate transaction and leaves the schema intact.

| Messages | Full before | Full after | CPU before | CPU after | DROP before | DROP after | Build after | Bulk DML rollback |
| ---: | ---: | ---: | ---: | ---: | ---: | ---: | ---: | ---: |
| 100 | 44.115 | 160.336 | 21.201 | 17.618 | 0.98 | 0.31 | 0.06 | 0.899 |
| 1,000 | 521.386 | 39.077 | 81.706 | 19.094 | 488.44 | 4.23 | 0.11 | 0.093 |
| 10,000 | 45,558.577 | 160.913 | 5,877.842 | 49.955 | 45,531.28 | 77.53 | 10.63 | 3.985 |
| 50,000 | 2,122,967.972 | 636.937 | 152,140.702 | 188.952 | 2,122,531.03 | 512.87 | 3.32 | 11.916 |
| 100,000 | 609,616.371 | 1,776.866 | 333,025.656 | 373.523 | 607,872.80 | 1,421.73 | 13.09 | 274.917 |
| 200,000 | 3,830,201.534 | 2,967.052 | 1,710,814.784 | 714.231 | 3,830,149.41 | 2,177.73 | 26.07 | 228.115 |

The host was busy enough for 50,000 rows to take longer on the clock than 100,000. Process CPU excludes time descheduled. From 10,000 to 50,000 messages, CPU rose 25.9× before and 3.8× after. The corrected 200,000-row wall times ranged from 1,869.501 to 3,822.605 ms. With 20,000 replies and ANALYZE, the corrected median was 5,587.795 ms. Size, data distribution and scheduling matter. The [earlier investigation](metrics/rollback.json) remains separate historical evidence.

The JSON pairs `ddl_sql` with per-run SQL durations. `down_ms` records Laravel migration events. `beforeExecuting` captures the plan immediately before DROP, after any transient index creation and before Laravel starts its SQL timer. Total wall and CPU durations include observers. They exclude installation, seeding, statistics, connection disposal and cycle collection. Laravel uses a wall clock for SQL, while the probe uses monotonic elapsed time for full rollback. The intervals can drift slightly on long runs. Use the share of time in DROP as an approximation.

## Full 14-file verification and Testbench

The **final 14-file series** includes the new group indexes, revised ownership checks and the failed-commit correction. Each row gives medians of three fresh installations. All 24 runs used an indexed child lookup and left only the empty migration repository. The JSON separates this series under `final` from earlier controls.

| Messages | ANALYZE | Replies | Full rollback ms | CPU ms | Build ms | DROP ms |
| ---: | --- | ---: | ---: | ---: | ---: | ---: |
| 100 | No | 0 | 17.305 | 14.797 | 0.05 | 0.32 |
| 1,000 | No | 0 | 19.941 | 17.686 | 0.12 | 3.82 |
| 10,000 | No | 0 | 55.274 | 45.058 | 0.61 | 32.16 |
| 50,000 | No | 0 | 180.582 | 160.820 | 2.16 | 143.43 |
| 100,000 | No | 0 | 356.029 | 303.652 | 4.38 | 296.01 |
| 200,000 | No | 0 | 726.540 | 612.155 | 10.74 | 600.20 |
| 200,000 | Yes | 0 | 665.442 | 596.106 | 9.07 | 558.13 |
| 200,000 | Yes | 20,000 | 883.311 | 743.457 | 14.58 | 760.35 |

During development, three independent [14-file runs without statistics](rollback-current.json) had median rollback 555.963 ms at 200,000 messages. Three after ANALYZE with no replies had median 484.422 ms. Both sets preceded the failed-commit correction. Do not mix their timings with the final series.

The separate [Testbench probe](../../../tests/Performance/Teardown/FrameworkTest.php) enables enforcement before connecting and includes four application migrations in addition to the package. The final row uses the failed-commit correction. Each interval below contains the one to its right. All passed with an empty ledger, no FK violations and `integrity_check` returning `ok`.

| Messages | Package files | Teardown ms | Destruction callbacks ms | Migrators ms | DROP messages ms |
| ---: | ---: | ---: | ---: | ---: | ---: |
| 1,000 | 13 | 380.332 | 336.433 | 336.280 | 8.07 |
| 200,000 | 13 | 2,320.125 | 2,282.555 | 2,282.330 | 1,951.28 |
| 200,000 | 14 | 521.097 | 507.842 | 507.713 | 431.27 |
| 200,000 | 14 | 818.321 | 798.319 | 798.165 | 649.50 |

A populated 200,000-message fixture disconnected in 20.891 ms without calling `down()`. Explicit release and cycle collection took another 2.397 ms. Weak references confirmed release of the application, fixture, connection and PDO. The slow operation also occurred in the standalone migrator, independently of Testbench cleanup.

## Reproduction

These development commands exercise the currently installed migrations on newly generated databases. The original two-scan comparison and controls are preserved in the JSON. No existing database path is accepted.

```sh
php tests/Performance/Teardown/series.php 100 1000 10000 50000 100000 200000
php tests/Performance/Teardown/series.php 200000:analyzed 200000:mixed 200000:transaction 200000:release
php tests/Performance/Teardown/series.php 200000:compare 200000:compare-mixed 200000:compare-dense
php tests/Performance/Schema/rollback.php step-1 200000
php tests/Performance/Schema/rollback.php step-4 200000
APP_ENV=testing DB_DATABASE=:memory: QUEUE_CONNECTION=sync CACHE_STORE=array WIRECHAT_TEARDOWN_ROWS=200000 php vendor/bin/pest --do-not-record-test-run-history tests/Performance/Teardown/FrameworkTest.php
python3 tests/Performance/Teardown/verify.py
```

The verifier also checks [file-backed writer evidence](sqlite-writers.md) and repeats a two-process writer trial.
