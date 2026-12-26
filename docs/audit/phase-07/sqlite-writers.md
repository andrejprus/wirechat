# SQLite writers during the group index migration

The migration completed in all 18 trials. Every send reached the database, but writers sometimes waited longer while the two indexes were built. Schedule the change during low activity and allow for other writers to delay index creation. [WAL still permits only one writer at a time](https://www.sqlite.org/wal.html#concurrency).

## What ran

[Raw per-run results](concurrency.json) cover SQLite 3.45.2, PHP 8.6.0 and Laravel 13.49.0. Each combination of journal and process count ran three times. Every run started with an empty private SQLite file, 13 package migrations, 50,000 messages in one group, 20,000 former members and 20,000 pending rejoin requests. Two other groups provided the last-place race and physical deletes. The connection had no table prefix. The package used `trial_`.

All processes checked the actual database path and used `foreign_keys=1`, `synchronous=2`, `busy_timeout=60000` ms, 4,096-byte pages and Laravel's default `DEFERRED` transactions. Only the WAL fixtures set their journal explicitly. The harness used an array cache, synchronous queue, disabled broadcasting, local scratch disk and synthetic identities. It closed connections before forking, opened each worker's connection independently and reaped all children. The run left no fixture directories.

## Migration and send latency

In the first stage one process ran [the new migration](../../../database/migrations/2026_12_26_000002_add_wirechat_group_lookup_indexes.php). Each other process sent 12 messages under [WriteTransaction](../../../app/Support/WriteTransaction.php). The same senders repeated those writes once the migration completed. Of the 792 first-stage calls, 545 overlapped the migrator and 530 overlapped at least one `CREATE INDEX` call. Overlap compares monotonic API intervals, including time waiting on the scheduler.

| Journal | Processes | Migration ms | Sends overlapping CREATE / first stage | Send p95 ms during / after | Reservation p95 ms during / after | Sends per second during / after |
| --- | ---: | ---: | ---: | ---: | ---: | ---: |
| DELETE | 2 | 63.041 | 15 / 36 | 36.670 / 2.439 | 34.92 / 0.05 | 162.86 / 594.55 |
| DELETE | 4 | 134.910 | 53 / 108 | 81.273 / 41.514 | 56.14 / 39.07 | 196.92 / 417.80 |
| DELETE | 8 | 130.536 | 139 / 252 | 144.779 / 83.975 | 135.01 / 82.11 | 123.29 / 272.23 |
| WAL | 2 | 117.116 | 26 / 36 | 27.197 / 1.847 | 0.13 / 0.24 | 237.70 / 942.01 |
| WAL | 4 | 169.958 | 89 / 108 | 73.309 / 21.427 | 44.12 / 19.63 | 196.34 / 663.42 |
| WAL | 8 | 505.419 | 208 / 252 | 104.590 / 43.619 | 83.69 / 41.08 | 155.57 / 533.53 |

Counts are sums. Timings and rates are medians of the three run-level metrics. Each run uses nearest-rank p95 and divides successful operations by the interval from the first start to the last finish. Index SQL times in the JSON include contention. Migration time includes preflight and ledger work. Send times exclude process launch and seeding. The reservation measures the successful zero-row `UPDATE` that acquires the SQLite write lock before reading. It includes statement execution. Exact lock wait is unknown.

The build stage always ran first and includes connection warmup. The shared machine's load varied. These observations show exposure to delay. They cannot isolate the migration's incremental cost, predict production latency or establish a preferred journal mode.

## Correctness under contention

All processes participated after migration. Direct `sendMessageTo` calls alternated with transactions containing another send, an Eloquent attachment row and `markAsRead`. The two rates below include the interleaved work. The attachment probe checked relationships, filenames and JSON metadata. It performed no physical media uploads.

| Journal | Processes | Direct send p50 / p95 ms | Direct sends per second | Attachment transaction p50 / p95 ms | Attachment transactions per second | Participant deletion p95 ms |
| --- | ---: | ---: | ---: | ---: | ---: | ---: |
| DELETE | 2 | 1.552 / 7.535 | 169.39 | 2.314 / 4.269 | 168.39 | 4.200 |
| DELETE | 4 | 1.753 / 84.080 | 156.95 | 2.539 / 12.396 | 156.95 | 22.591 |
| DELETE | 8 | 2.824 / 257.746 | 74.40 | 4.105 / 60.108 | 75.13 | 155.219 |
| WAL | 2 | 1.078 / 3.823 | 238.09 | 2.037 / 5.723 | 238.77 | 2.200 |
| WAL | 4 | 1.443 / 34.419 | 311.64 | 1.792 / 21.531 | 303.41 | 9.556 |
| WAL | 8 | 0.975 / 88.430 | 269.52 | 1.517 / 13.671 | 269.11 | 84.152 |

- Each `Conversation::addParticipant` race admitted exactly one candidate. The other 66 attempts returned the expected group limit error (422).
- All 3,600 sends had distinct tags within their fixture. The 1,008 attachments matched their messages. Every sending participant had a read marker. Each fixture retained all 20,000 historical memberships and their requests.
- Each process physically deleted a different participant via Eloquent inside `WriteTransaction`. All 84 deletions succeeded. The affected group in each trial retained one participant and zero messages or reactions.
- No package operation exhausted a lock timeout or retried. The counter tracks outer transaction starts beyond the first. Every database had an empty `foreign_key_check`, `integrity_check` returned `ok` and no package migration remained pending.

Two positive controls checked contention and retry detection. In an ordinary [deferred transaction](https://www.sqlite.org/lang_transaction.html), readers synchronized before upgrading to writers. Only one succeeded per trial. The other 66 operations returned SQLite busy errors. Separately, a second connection held a write reservation while the first tried `WriteTransaction` with a local [25 ms busy timeout](https://www.sqlite.org/pragma.html#pragma_busy_timeout). Releasing the reservation before attempt two led to exactly one retry and one inserted row on each of 18 runs (30.777–49.658 ms total per call). Neither control changes package settings.

The [Phase 01 deletion job race](../phase-01/41-concurrency-sqlite.md) concerns a different transaction. These results cover participant deletion and the tested write paths. Queue retries, filesystem cleanup, concurrent tabs of one account and transaction redesign remain separate work.

## Reproduction

Run from the checkout with Python 3 and PHP CLI with PDO SQLite, pcntl and posix. The [runner](../../../tests/Performance/Teardown/writers.py) alternates journal order between repetitions. The [PHP fixture](../../../tests/Performance/Teardown/writers.php) takes only a journal and process count, with a 90-second alarm per worker. The Python runner limits each fixture to 150 seconds.

```sh
php tests/Performance/Teardown/writers.php delete 2
python3 tests/Performance/Teardown/writers.py > "$(mktemp)"
python3 tests/Performance/Teardown/verify.py
```

The verifier checks both recorded reports and repeats a small in-memory rollback and a two-process DELETE trial.
