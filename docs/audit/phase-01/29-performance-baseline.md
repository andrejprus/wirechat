# 29. Performance baseline

Baseline `b7e36f4`. Status: VERIFIED_WITH_LIMITATIONS. Numbers: [metrics/baseline.json](metrics/baseline.json) (unmeasured = `null`); raw rows: `evidence/bench/results/`; scripts: `evidence/bench/`.

## Environment and reading rules

| Item | Value |
|---|---|
| Runtime | PHP 8.6.0, Laravel 13.49.0, Livewire 4.4.13, SQLite 3.45.2; Testbench + Livewire test client, no HTTP server, no browser |
| Machine | Apple M5, 10 logical CPUs, 16 GiB; 1-minute load average 35-135 during the runs |
| Settings | `app.debug=true` (needed for Livewire phase events), foreign keys on, queue faked, no network |
| Data | synthetic, bulk inserts; message bodies are one short sentence |

- **Deterministic** (compare across machines): queries, hydrated models, bytes, elements.
- **Noisy** (indicative only): every time. One repeat of the same cell differed tenfold in SQL time (41 ms and 449 ms, `WIDE` chat-list open). Do not set budgets from these timings.
- Bytes are uncompressed unless marked gzip; 1 KB = 1000 bytes. Elements are counted in the server HTML; live DOM and listeners: WC-JS-003 (`evidence/F-listener-counts.json`).
- "Request bytes" is the update body rebuilt from the previous snapshot (token, snapshot, call), not captured from a browser.
- Peak memory is the PHP allocation delta of one request, including the Livewire test harness; it is not process RSS.

## Benchmark plan

Common setup (all IDs): disposable clone at the SHA with a copy of `vendor/`; never run in the working repository.

```bash
mkdir -p tests/Bench && cp docs/audit/phase-01/evidence/bench/*.php docs/audit/phase-01/evidence/bench/sweep.sh tests/Bench/
```

Profile names and sizes are defined by this audit. Cleanup: delete the clone (and `bench.sqlite`). Dependencies: `composer.lock` dev packages; engine SQLite.

| ID | Purpose | Dataset | Reproduction (from the clone root) | Method; warm-up; runs | Status / limitations |
|---|---|---|---|---|---|
| WC-PERF-BENCH-001 | `Chat` cost against loaded window | group of 10, 1100 messages (20 a day), 10% attachments, 10% replies; window 10-1000 | `sh tests/Bench/sweep.sh out.jsonl` | one process per size, in-memory DB; 1 warm-up mount; 5 runs (3 above 250), median | MEASURED. Window set by mount parameter `chunk`; at 50 it gave the same update queries, models and response bytes as repeated `loadOlder` (`BENCH_VIA=clicks`, `results/smoke.jsonl`) |
| WC-PERF-BENCH-002 | `Chats` cost against loaded conversations | 10-1000 loaded of N+20, every 5th a group of 3, 5 messages each | same script | as above; window set by a bench subclass (`reloadDepth`) | MEASURED. At 50: same update queries and models as repeated `loadMore`, bytes within 6 (`results/smoke.jsonl`) |
| WC-PERF-BENCH-003 | One incoming message | as 001 / 002 | part of the same script (`incoming` rows) | `appendNewMessage` / `refreshComponent`; asserts the window grew / the chat moved to the top | MEASURED. One request only; the real list can get two (WC-LW-013) |
| WC-PERF-BENCH-004 | Repeated `loadOlder` | as 001, window 10 to 250 | `BENCH_OUT=out.jsonl vendor/bin/pest tests/Bench/LoadOlderTest.php` | 1 run per step | MEASURED (counters exact, times single samples) |
| WC-PERF-BENCH-005 | Dataset profiles | table below, file database | `: > bench.sqlite; BENCH_PROFILE=SMALL BENCH_DB=$PWD/bench.sqlite BENCH_OUT=out.jsonl vendor/bin/pest tests/Bench/ProfileTest.php` | 1 warm-up, 3 runs; without statistics, then after `ANALYZE` | XS-LARGE MEASURED; XL NOT_TESTED. No `actions` rows, so WC-DB-001 is not exercised |
| WC-PERF-BENCH-006 | Chat-list id query against total conversations | `NARROW`, `WIDE`, `LARGE` | `: > bench.sqlite; BENCH_PROFILE=WIDE BENCH_DB=$PWD/bench.sqlite BENCH_OUT=out.jsonl vendor/bin/pest tests/Bench/ListQueryTest.php` | the one statement, 30 executions, minimum and median | MEASURED. Some processes (`NARROW`, `LARGE`, a `WIDE` rerun) hit a 170 s wrapper timeout after writing both rows; cause not investigated |
| WC-PERF-BENCH-007 | Bytes of one rendered message | 10 against 110 messages, one day | `BENCH_OUT=out.jsonl vendor/bin/pest tests/Bench/HtmlCompositionTest.php` | difference / 100; categories overlap | MEASURED |
| WC-PERF-BENCH-008 | Standard scenarios (existing script) | `small`, `large` in the script | `WIRECHAT_PERF_OUT=out.json vendor/bin/pest tests/Performance/MeasureTest.php` | its own: 1 warm-up, 5 runs | MEASURED at this SHA (`results/measure-b7e36f4.json`) |
| WC-PERF-BENCH-009 | XL profile | 100,000 conversations, 10,000,000 messages (about 1.8 GB by linear estimate) | `BENCH_PROFILE=XL` in 005 | as 005 | NOT_TESTED (planned; disk and time budget) |
| WC-PERF-BENCH-010 | Browser render, heap, listeners, live DOM against window | 10, 100, 250, 1000 loaded messages, served application | `evidence/H-setup.sh`, `evidence/H-browser.mjs` | headless Chromium, 5 runs, medians | MEASURED: [43](43-browser-performance.md), `metrics/browser.json` |
| WC-PERF-BENCH-011 | MySQL / PostgreSQL profiles | as 005 | needs a disposable server | as 005 | NOT_TESTED (planned) |
| WC-PERF-BENCH-012 | Parallel writers, `SQLITE_BUSY` | file database, 2/4/8 processes | `evidence/concurrency-run.php` | success, errors, throughput | MEASURED: [41](41-concurrency-sqlite.md), `metrics/concurrency.json` |

Already measured elsewhere, not repeated: history size and `actions` table size (WC-DB-001/002, `metrics/database.json`, `evidence/ScaleTest.php`); per-workflow queries (`09-database-performance.md`); job fan-out (WC-QUEUE-001, WC-LW-010).

## Window sweep (MEASURED, BENCH-001 to 003)

Times in ms (median). `hydrate` includes property updates; `render` includes the queries it runs; `total` is the whole test-client call.

### Chat, no-op update (`$refresh`)

| loaded | queries | models | snapshot KB | request KB | response KB | gzip KB | elements | hydrate | render | dehydrate | total | peak MB |
|---|---|---|---|---|---|---|---|---|---|---|---|---|
| 10 | 15 | 33 | 1.6 | 2.0 | 176 | 19 | 381 | 4 | 33 | 1 | 41 | 0.9 |
| 50 | 17 | 89 | 2.1 | 2.6 | 665 | 37 | 1,529 | 12 | 132 | 2 | 185 | 2.4 |
| 100 | 19 | 153 | 2.7 | 3.2 | 1,276 | 59 | 2,967 | 13 | 198 | 3 | 225 | 4.5 |
| 250 | 27 | 333 | 4.5 | 5.2 | 3,111 | 123 | 7,281 | 46 | 893 | 7 | 1,009 | 10.7 |
| 500 | 39 | 633 | 7.2 | 8.4 | 6,167 | 231 | 14,465 | 681 | 5,937 | 92 | 7,481 | 21.2 |
| 1000 | 64 | 1,233 | 13.0 | 14.9 | 12,280 | 447 | 28,839 | 289 | 5,310 | 275 | 6,291 | 41.9 |

Queries are 14 + loaded days (WC-LW-007). At 4 messages a day instead of 20: 27 queries at 50 and 77 at 250, snapshot 3.6 and 11.9 KB; HTML unchanged.

### Chat, open and one incoming message

| loaded | open: queries / HTML KB / total ms | incoming: queries / models / response KB / total ms |
|---|---|---|
| 10 | 20 / 196 / 51 | 24 / 38 / 188 / 49 |
| 50 | 20 / 668 / 190 | 26 / 94 / 677 / 156 |
| 100 | 20 / 1,259 / 358 | 28 / 158 / 1,289 / 286 |
| 250 | 20 / 3,032 / 1,020 | 36 / 338 / 3,123 / 935 |
| 500 | 20 / 5,985 / 10,663 | 48 / 638 / 6,179 / 9,294 |
| 1000 | 20 / 11,892 / 11,069 | 73 / 1,238 / 12,293 / 10,283 |

A real open always loads 10; the larger "open" rows are a synthetic mount of that window. One incoming message re-sends the whole window: 12.3 MB (447 KB gzip) at 1000 loaded.

### Chats list, no-op update

| loaded | queries | models | snapshot KB | request KB | response KB | gzip KB | elements | render ms | total ms | peak MB |
|---|---|---|---|---|---|---|---|---|---|---|
| 10 | 10 | 67 | 1.0 | 1.2 | 70 | 8 | 242 | 178 | 183 | 1.0 |
| 50 | 10 | 323 | 1.1 | 1.4 | 276 | 11 | 1,010 | 300 | 304 | 2.2 |
| 100 | 10 | 643 | 1.3 | 1.5 | 533 | 14 | 1,970 | 714 | 731 | 3.9 |
| 250 | 10 | 1,603 | 1.9 | 2.1 | 1,305 | 24 | 4,850 | 4,009 | 4,062 | 9.6 |
| 500 | 10 | 3,203 | 2.9 | 3.1 | 2,591 | 41 | 9,650 | 12,528 | 12,855 | 18.6 |
| 1000 | 10 | 6,403 | 4.9 | 5.2 | 5,165 | 73 | 19,250 | 9,826 | 10,000 | 36.3 |

Incoming message: one query more and about N+1 more models for N loaded chats (643 -> 744 at 100, 6,403 -> 7,404 at 1,000: the id reload hydrates every loaded row again, WC-LW-014); same response size (the whole loaded list). Open: 12 queries, 79 to 7,405 models, 83 to 4,943 KB.

## Repeated `loadOlder` (MEASURED, BENCH-004)

| loaded after the call | queries | models | snapshot KB | response KB | cumulative response KB (incl. open) | elements |
|---|---|---|---|---|---|---|
| 20 | 26 | 61 | 1.7 | 299 | 495 | 671 |
| 50 | 27 | 103 | 2.1 | 665 | 2,123 | 1,529 |
| 100 | 30 | 169 | 2.7 | 1,276 | 7,284 | 2,967 |
| 150 | 32 | 229 | 3.3 | 1,888 | 15,501 | 4,405 |
| 200 | 35 | 289 | 3.8 | 2,499 | 26,774 | 5,843 |
| 250 | 37 | 349 | 4.5 | 3,111 | 41,105 | 7,281 |

Each step grows linearly, so the total transferred to scroll back N messages grows with N squared: 41 MB (uncompressed) to reach 250.

## Dataset profiles (MEASURED, BENCH-005)

The measured user is in `min(conversations, 100)` private chats; the newest of them holds 10% of all messages.

| profile | conversations | messages | newest chat history | file MB | seed s |
|---|---|---|---|---|---|
| XS | 10 | 100 | 19 | 0.3 | 0.0 |
| SMALL | 100 | 10,000 | 1,090 | 2.0 | 0.2 |
| MEDIUM | 1,000 | 100,000 | 10,090 | 18 | 4.1 |
| LARGE | 10,000 | 1,000,000 | 100,090 | 181 | 42 |
| XL | 100,000 | 10,000,000 | - | null | null |

Cells: SQL ms / total ms, median of 3.

| operation | queries | XS | SMALL | MEDIUM | LARGE |
|---|---|---|---|---|---|
| chat list open | 10 | 7 / 281 | 52 / 249 | 638 / 868 | 1,247 / 1,326 |
| chat list open, analyzed | 10 | 3 / 184 | 12 / 275 | 386 / 692 | 1,546 / 1,774 |
| open chat with long history | 15 | 2 / 167 | 11 / 332 | 263 / 582 | 715 / 882 |
| same, analyzed | 15 | 3 / 41 | 8 / 283 | 117 / 546 | 1,092 / 1,565 |
| open small chat | 15 | 6 / 76 | 2 / 245 | 3 / 485 | 8 / 126 |
| send text in the long-history chat | 22 | 7 / 149 | 10 / 95 | 9 / 596 | 65 / 212 |
| total unread | 1 | 0.4 / 7 | 21 / 22 | 7 / 12 | 49 / 51 |

Query counts do not change with data size. SQL time of chat open and chat list follows the newest chat's history (WC-DB-002); `ANALYZE` does not remove that.

## Chat-list id query (MEASURED, BENCH-006)

Minimum (median) of 30 executions, ms. The user is in 100 conversations in every row.

| total conversations / messages | without statistics | after `ANALYZE` |
|---|---|---|
| 100 / 20,000 | 0.49 (0.68) | 0.45 (0.65) |
| 10,000 / 12,000 | 19.6 (38.5) | 4.7 (56.9) |
| 10,000 / 1,000,000 | 17.5 (42.2) | 4.6 (6.5) |

Cost follows the number of conversations of all users, not messages or the user's own chats (WC-PERF-001).

## HTML of one message (MEASURED, BENCH-007)

11.8 KB per message: whitespace runs 4.0 KB, `class` attributes 2.9, Alpine/Livewire attributes 1.8, Livewire block markers 1.5, SVG 1.5 (overlapping). Collapsing whitespace leaves 7.9 KB (WC-PERF-002).

## Standard scenarios at this SHA (MEASURED, BENCH-008)

`docs/PERFORMANCE_REPORT.md` and `tests/Performance/after.json` were recorded on `f8bb48a`, 106 commits earlier. At `b7e36f4`, both datasets: private chat refresh 12 -> 14 queries; group chat refresh 15 -> 17; send 21 -> 23; load older 25 -> 27; 40-message refresh 22 -> 24; download 13 -> 15; members open/search one query fewer. The cause was not bisected.

## Not measured

`null` in `baseline.json` (this run): browser figures and concurrent throughput, measured later in [43](43-browser-performance.md) and [41](41-concurrency-sqlite.md); still unmeasured anywhere: network latency, process RSS, MySQL, PostgreSQL scale profiles, Reverb and queue-worker throughput.

## Strengths

- Query count of the chat list is constant (10) from 10 to 1,000 loaded conversations and across all dataset profiles.
- Snapshot and request stay small (13 KB and 15 KB at 1,000 loaded messages): the state holds keys, not attributes.
- Sending in the longest chat took 9 ms of SQL at 100,000 total messages and 65 ms at 1,000,000 (without statistics); opening a small chat took 3 and 8 ms.
- The existing `MeasureTest.php` is isolated from the suite and reproducible; `QueryCountTest.php` guards query growth.

## Recommendations (not implemented)

- Phase 34: add byte budgets (HTML per message and per list row) next to `QueryCountTest`; refresh `after.json` when request behaviour changes.
- Phases 08-11: cap the window and the list (WC-LW-008, WC-LW-014) before optimising server time.
