# 41. Concurrent writers on SQLite

Commit `b7e36f4`. SQLite 3.45.2, PHP 8.6.0, real database file, 2, 4 and 8 OS processes. Data: `metrics/concurrency.json`. Script: `evidence/concurrency-run.php`. Timings are noisy (loaded machine, one run per configuration).

## Settings compared

| Variant | journal_mode | busy_timeout | synchronous | foreign_keys | transaction |
| --- | --- | --- | --- | --- | --- |
| `stock` (Laravel `sqlite` defaults; the package sets none) | delete | 60000 ms (PDO default) | 2 | 1 | DEFERRED |
| `wal_busy5000` | wal | 5000 ms | 2 | 1 | DEFERRED |

The second variant *shortens* the wait. Its sends were faster with 4 and 8 processes; with 2 the runs were inconclusive.

## Facts

VERIFIED_WITH_LIMITATIONS. In both variants, every package call outside the delete job (9772) completed without an exception or lock error. Calls the request limit refused count as completed.

| Scenario | What was checked | Result |
| --- | --- | --- |
| `send` (`sendMessageTo`, one group, 100 per process) | rows against successful calls | 0 lost, 0 duplicate |
| `ui_send` (`Chat::sendMessage`, 25 per process) | same | 0 lost, 0 duplicate |
| `react_distinct` (each process its own participant, emoji replaced once) | final emoji per row | 0 lost |
| `react_same_user` (one user in all processes, different emojis) | rows per message | exactly 1, no unique violation |
| `send_and_read` (`sendMessageTo` + `markAsRead`) | rows; `conversation_read_at` and `last_active_at` set for each participant | none lost or missing. Each participant lived in one process, so two tabs of one user were not raced |
| `create_private` (30 pairs, both directions at once) | conversations per pair, returned ids | 30 of 30, no duplicate, same id in every process |
| `pending_request_tabs` (one sender, unanswered request) | stored messages against the limit of 3 | 3 |
| `delete_job_while_sending` | 40 `DeleteConversationJob::handle()` calls beside senders | fails, see below |
| `control_deferred` (positive control, not package code) | raw read-then-write transaction | 37 to 89 % failed with "database is locked": the processes do overlap |

`PRAGMA integrity_check` was `ok` after every run.

### Send throughput and latency (`send`, noisy)

| Processes | stock msg/s | stock p95 / max ms | WAL msg/s | WAL p95 / max ms |
| --- | --- | --- | --- | --- |
| 2 | 363 | 15 / 70 | 282 | 25 / 182 |
| 4 | 109 | 99 / 1047 | 239 | 49 / 620 |
| 8 | 128 | 200 / 2749 | 289 | 78 / 1683 |

Contention shows as latency, not as errors: with 8 processes the slowest `ui_send` took 4.1 s on stock settings and 1.3 s with WAL.

### Defect: WC-CONC-001 (P2)

`DeleteConversationJob::handle()` (`src/Jobs/DeleteConversationJob.php:40-45`) reads before it writes inside a deferred transaction, so SQLite refuses the upgrade at once, whatever `busy_timeout` says.

| Failed deletes of 40 | 2 processes | 4 | 8 |
| --- | --- | --- | --- |
| stock | 21 | 30 | 33 |
| WAL + 5000 ms | 7 | 22 | 29 |

Running the same closure through `WriteTransaction::run()` in a disposable copy gave 0 failures with 4 and 8 processes. The queue retries the job 3 times; those retries were not exercised. The code is unchanged at `b93676d`. Related: WC-STORAGE-001 (the same transaction); the deleted conversations here had no attachments.

## Strengths

- `WriteTransaction` and the pair lock (`src/Traits/InteractsWithWirechat.php:225`) reserve the write lock first; creating one conversation from both sides at once stayed single.
- `MessageRequest::reservePendingMessages()` (`src/Models/MessageRequest.php:172`) writes before it reads; the limit held across processes.

## Recommendations

- Fix WC-CONC-001 (phase 18).
- Production on SQLite: enable WAL. Keep `busy_timeout` explicit and long enough for the latencies above.

## Not tested

NOT_TESTED: sending and marking read for one participant from two processes, attachments, joins and join approvals, accepting or dismissing requests under load, database cache, session or queue on the same file, an HTTP server with real workers, the send retry lock across processes.
