# SQLite writers during the group index migration

The migration completed in all 18 trials in the main series. Every send reached the database, but writers sometimes waited longer while the two indexes were built. Schedule the change during low activity and allow for other writers to delay index creation. [WAL still permits only one writer at a time](https://www.sqlite.org/wal.html#concurrency).

## What ran

[Raw per-run results](concurrency.json) cover SQLite 3.45.2, PHP 8.6.0 and Laravel 13.49.0. Each combination of journal and process count ran three times. Each trial installed 13 package migrations in an empty private SQLite file and generated 50,000 messages in one group, 20,000 former members and 20,000 pending rejoin requests. Two other groups provided the last-place race and physical deletes. The connection had no table prefix. The package used `trial_`.

All processes checked the actual database path and used `foreign_keys=1`, `synchronous=2`, `busy_timeout=60000` ms, 4,096-byte pages and Laravel's default `DEFERRED` transactions. Only the WAL fixtures set their journal explicitly. The harness used an array cache, synchronous queue, disabled broadcasting, local scratch disk and synthetic identities. It closed connections before forking, opened each worker's connection independently and reaped all children. The run left no fixture directories.

## Migration and send latency

In the first stage one process ran [the new migration](../../../database/migrations/2026_12_26_000002_add_wirechat_group_lookup_indexes.php). Each other process sent 12 messages under [WriteTransaction](../../../app/Support/WriteTransaction.php). The same senders repeated those writes once the migration completed. Of the 792 first-stage calls, 698 overlapped both the migrator and at least one `CREATE INDEX` call. Overlap compares monotonic API intervals, including time waiting on the scheduler.

| Journal | Processes | Migration ms | Sends overlapping CREATE / first stage | Send p95 ms during / after | Reservation p95 ms during / after | Sends per second during / after |
| --- | ---: | ---: | ---: | ---: | ---: | ---: |
| DELETE | 2 | 59.164 | 26 / 36 | 38.569 / 2.074 | 36.18 / 0.07 | 160.16 / 621.89 |
| DELETE | 4 | 216.416 | 108 / 108 | 77.465 / 37.381 | 56.90 / 34.94 | 242.77 / 335.89 |
| DELETE | 8 | 471.285 | 226 / 252 | 158.096 / 84.240 | 133.32 / 81.98 | 145.08 / 321.59 |
| WAL | 2 | 67.928 | 36 / 36 | 24.719 / 1.806 | 0.06 / 0.29 | 320.33 / 786.81 |
| WAL | 4 | 220.898 | 108 / 108 | 83.118 / 22.234 | 63.66 / 20.38 | 247.42 / 694.65 |
| WAL | 8 | 510.636 | 194 / 252 | 172.566 / 37.458 | 136.22 / 35.87 | 168.81 / 563.54 |

Counts are sums. Timings and rates are medians of the three run-level metrics. Each run uses nearest-rank p95 and divides successful operations by the interval from the first start to the last finish. Index SQL times in the JSON include contention. Migration time includes preflight and ledger work. Send times exclude process launch and seeding. The reservation measures the successful zero-row `UPDATE` that acquires the SQLite write lock before reading. It includes statement execution. Exact lock wait is unknown.

The build stage always ran first and includes connection warmup. The shared machine's load varied. The JSON retains 18 more trials under `earlier`, before additional migration checks for column definitions, collations and implicit row IDs. Both series passed the same integrity checks. In the earlier series, 530 of 792 sends overlapped index creation. With eight processes, send p95 during the build was 144.779 ms in DELETE and 104.590 ms in WAL. Timing differences cannot isolate the preflight or index cost, predict production latency or establish a preferred journal mode.

## Correctness under contention

All processes participated after migration. Direct `sendMessageTo` calls alternated with transactions containing another send, an Eloquent attachment row and `markAsRead`. The two rates below include the interleaved work. The attachment probe checked relationships, filenames and JSON metadata. It performed no physical media uploads. With one deletion per worker, the deletion p95 in each trial equals its maximum.

| Journal | Processes | Direct send p50 / p95 ms | Direct sends per second | Attachment transaction p50 / p95 ms | Attachment transactions per second | Participant deletion p95 ms |
| --- | ---: | ---: | ---: | ---: | ---: | ---: |
| DELETE | 2 | 1.528 / 3.062 | 228.37 | 2.462 / 3.672 | 229.34 | 5.692 |
| DELETE | 4 | 1.638 / 58.222 | 201.51 | 2.432 / 4.338 | 201.09 | 22.139 |
| DELETE | 8 | 1.832 / 136.087 | 191.99 | 2.720 / 21.990 | 192.58 | 111.335 |
| WAL | 2 | 0.980 / 1.904 | 272.83 | 1.753 / 3.788 | 272.77 | 2.176 |
| WAL | 4 | 0.900 / 36.302 | 328.23 | 1.628 / 12.613 | 327.31 | 11.881 |
| WAL | 8 | 1.176 / 37.318 | 243.32 | 2.061 / 83.504 | 242.89 | 84.783 |

- Each `Conversation::addParticipant` race admitted exactly one candidate. The other 66 attempts returned the expected group limit error (422).
- All 3,600 sends had distinct tags within their fixture. The 1,008 attachments matched their messages. Every sending participant had a read marker. Each fixture retained all 20,000 historical memberships and their requests.
- Each process physically deleted a different participant via Eloquent inside `WriteTransaction`. All 84 deletions succeeded. The affected group in each trial retained one participant and zero messages or reactions.
- No package operation exhausted a lock timeout or retried. The counter tracks outer transaction starts beyond the first. Every database had an empty `foreign_key_check`, `integrity_check` returned `ok` and no package migration remained pending.

Two positive controls checked contention and retry detection. In an ordinary [deferred transaction](https://www.sqlite.org/lang_transaction.html), readers synchronized before upgrading to writers. Only one succeeded per trial. The other 66 operations returned SQLite busy errors. Separately, a second connection held a write reservation while the first tried `WriteTransaction` with a local [25 ms busy timeout](https://www.sqlite.org/pragma.html#pragma_busy_timeout). Releasing the reservation before attempt two led to exactly one retry and one inserted row on each of 18 runs (30.953–33.629 ms total per call). Neither control changes package settings.

After further checks for conflicting index names and a [rollback correction for failed commits](30-rollback.md), two fresh runs with two processes in DELETE and eight in WAL passed the same checks. The JSON records them separately under `spot_checks`. The timing tables and totals above use the main series alone.

The [Phase 01 deletion job race](../phase-01/41-concurrency-sqlite.md) concerns a different transaction. These results cover participant deletion and the tested write paths. Queue retries, filesystem cleanup, concurrent tabs of one account and transaction redesign remain separate work.

## Reproduction

Run from the checkout with Python 3 and PHP CLI with PDO SQLite, pcntl and posix. The [runner](../../../tests/Performance/Teardown/writers.py) alternates journal order between repetitions. The [PHP fixture](../../../tests/Performance/Teardown/writers.php) takes only a journal and process count, with a 90-second alarm per worker. The Python runner limits each fixture to 150 seconds.

```sh
php tests/Performance/Teardown/writers.php delete 2
result=$(mktemp)
python3 tests/Performance/Teardown/writers.py > "$result" &&
    python3 tests/Performance/Teardown/verify.py "$result"
```

The verifier checks both recorded reports and repeats small in-memory rollbacks and a two-process DELETE trial. Providing a result path checks that newly generated series as well.
