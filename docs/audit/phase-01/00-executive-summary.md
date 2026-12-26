# Executive summary — Phase 01 audit

Status: **COMPLETE_WITH_LIMITATIONS** (see [40-final-verification.md](40-final-verification.md)).

## Identity and baseline

| | |
|---|---|
| Repository | `andrejprus/wirechat` (package `wirechat/wirechat`, namespace `Wirechat\Wirechat\`) |
| Branch / commit | `main` / `b7e36f471ae90a238f90cfc2d9514b4a860e9d72` (2026-12-25) |
| Verified with | PHP 8.6.0, Laravel 13.49.0, Livewire 4.4.13, SQLite, Node 26.14.0 |
| Where code ran | disposable clones of the baseline; other sessions were changing the working repository |

**Every finding describes the baseline.** Later commits already change some of it (see the top of [36-technical-debt.md](36-technical-debt.md)), and re-organise the application that sits beside the package. Re-check against `HEAD` before fixing.

## Architecture

One repository holds the package (`src`, `resources`, `config`, `database/migrations`, `lang`, `routes/web.php`, `routes/channels.php`, `dist`, `stubs`) and an application that uses it (`app`, `bootstrap`, `resources/demo`). Behaviour is configured through panels; participants are polymorphic; Livewire components hold server state; Alpine comes from Livewire. 30 Livewire component classes, 40 aliases, 11 models and tables. Details: [04](04-package-architecture.md), [05](05-laravel-architecture.md), [10](10-livewire-architecture.md).

## Subsystem status

| Subsystem | Status | Evidence | Findings | Phase |
|---|---|---|---|---|
| Installation from this tree (path repository) | VERIFIED | clean Laravel 13 host, [31](31-package-compatibility.md) | manual host steps undocumented | 39 |
| Installation by package name | FAILED | registry serves upstream v0.6.0 | WC-COMPAT-001 | 04 |
| Asset build | VERIFIED | `dist/` rebuilds byte-identical, [15](15-vite-assets.md) | WC-VITE-001, -002 | 26 |
| Tests (SQLite) | VERIFIED | 1780 passed, 2 skipped, [27](27-testing-baseline.md) | WC-TEST-* | 32 |
| Static analysis, formatting | VERIFIED | PHPStan level 5 on `src/`: 0; Pint passed | level 6+ not clean | 35 |
| Other database engines | NEEDS_IMPROVEMENT | subset on MariaDB 255/315, PostgreSQL 277/315, edited test case | WC-TEST-004, WC-COMPAT-006, -007 | 07, 20 |
| Schema and queries | NEEDS_IMPROVEMENT | [08](08-database-schema.md), [09](09-database-performance.md) | WC-DB-*, WC-ORM-* | 06, 07 |
| Livewire state and rendering | NEEDS_IMPROVEMENT | [11](11-livewire-performance.md), [29](29-performance-baseline.md) | WC-LW-* | 08-12 |
| Realtime and queues | NEEDS_IMPROVEMENT | [16](16-realtime-broadcasting.md), [23](23-queues-and-jobs.md) | WC-RT-001, WC-QUEUE-001 | 15, 17 |
| Attachments | NEEDS_IMPROVEMENT | [20](20-attachments-and-storage.md) | WC-STORAGE-* | 21 |
| Access control design | NEEDS_IMPROVEMENT | [21](21-access-control-design.md) | WC-ACL-001, WC-ARCH-001 | 03, 22 |
| Frontend and accessibility | NEEDS_IMPROVEMENT | [13](13-alpine-javascript.md), [26](26-ui-ux-accessibility.md) | WC-JS-*, WC-A11Y-* | 24, 27, 30 |
| Localization | VERIFIED for key parity | 479/479 keys in en, de, fr, tr | WC-I18N-001 (no RTL) | 31 |
| Performance measurement | REQUIRES_MEASUREMENT for timings, browser and XL | load average 35-135 | WC-PERF-* | 34 |
| CI/CD | FAILED (absent) | no workflows | WC-CI-001 | 36 |

## Priorities

Unique findings: P0 0, P1 10, P2 41, P3 44, P4 13. At `b93676d`, WC-DB-001, WC-DB-003 and WC-CACHE-001 are fixed; the other P1 and P2 are still present (WC-JS-002 not rechecked), see `metrics/head-recheck.json`.

### P1

| ID | Problem | How established |
|---|---|---|
| WC-COMPAT-001 | `composer require wirechat/wirechat` installs upstream v0.6.0, not this code | registry query, repeated |
| WC-ARCH-013 | `wirechat:delete-expired` is not registered; disappearing messages are not removed by the package | code, `artisan list` |
| WC-ARCH-001 | a panel for a non-default guard redirects to `/login`: `auth` is always prepended | test, repeated |
| WC-LW-001 | own send racing a peer event leaves the window unsorted and duplicates a message | test, repeated |
| WC-LW-003 | the author does not see live that somebody else deleted their message | test, repeated |
| WC-LW-008 | the chat window grows without bound (1000 messages, window set directly: 12.3 MB uncompressed, 447 KB gzip, per incoming message) | test, benchmark |
| WC-DB-001 | without `ANALYZE`, SQLite uses the `actions(type)` index, so reads slow with history | `EXPLAIN QUERY PLAN`; addressed after baseline |
| WC-DB-002 | chat open and list cost grows with the whole history | measured |
| WC-RT-001 | long non-Latin or emoji messages exceed Reverb's default size limit | measured payloads |
| WC-QUEUE-001 | 4 to 9 queries (setup-dependent) and one publish per notified recipient | measured, three runs |

### Highest unverified concerns

Behaviour under concurrent writers (`SQLITE_BUSY`, locks and deadlocks on server engines); Octane and other long-lived processes (WC-ARCH-007); intermittent Alpine errors on chat switch with unknown cause (WC-JS-002); upgrade from upstream 0.6.x data; attachment authorization under custom panel middleware (WC-ACL-001, static).

## Existing strengths to keep

| Strength | Protect with |
|---|---|
| Per-request re-authorization and locked Livewire identifiers | security feature tests |
| Keyset pagination with `(created_at, id)` ordering | pagination tests, plus an equal-timestamp case |
| Flat query counts on list screens; ids-only chat-list state | `QueryCountTest`, byte budgets |
| Transactional send, file cleanup on rollback, after-commit dispatch, retry-safe send | send and retry tests |
| Validated model and policy overrides, host policies respected | override tests |
| Panel-driven configuration, polymorphic participants (multiple guards work for access checks, but see WC-ARCH-001) | panel and UUID tests |
| Large service-free test suite, package-boundary test, reproducible assets, full locale parity | CI |

## Top 20 recommendations, in order

1. Add CI: tests, PHPStan, Pint, asset build, engine matrix (WC-CI-001).
2. Decide the package identity and document a working install (WC-COMPAT-001, -005).
3. Register the expiry command and document its schedule (WC-ARCH-013, WC-QUEUE-002).
4. Keep notification payloads inside the server limit (WC-RT-001).
5. Keep the message window sorted and deduplicated (WC-LW-001).
6. Apply moderator deletes in the author's window (WC-LW-003).
7. Verify the new lookup indexes against the history benchmark (WC-DB-001, -003).
8. Stop evaluating visibility over the whole history (WC-DB-002).
9. Bound the chat window and chat list (WC-LW-008, -014).
10. Batch notification fan-out (WC-QUEUE-001).
11. Make `auth` middleware follow the panel guard (WC-ARCH-001).
12. Make group creation atomic and delete files after commit (WC-DB-007, WC-STORAGE-001, -003).
13. Run tests with foreign keys on (WC-DB-010).
14. Make the expiry job chunked (WC-DB-004).
15. Unify the two message-announce paths (WC-PHP-002).
16. Respect `broadcasting(false)` and survive broadcaster outages (WC-RT-003, -004).
17. Apply intended panel middleware to files and channels (WC-ACL-001).
18. Decide engine support and fix PostgreSQL search and MariaDB locking, or state SQLite only (WC-COMPAT-006, -007).
19. Reduce per-message listeners and markup (WC-JS-003, WC-PERF-002).
20. Visible focus and announcements for incoming messages (WC-A11Y-001, -002).

## Modernization sequence

Wave 0 (CI, tests, install), Wave 1 (targeted P1 fixes), then bounded rendering, consistency, structure, frontend, operations. See [39-modernization-roadmap.md](39-modernization-roadmap.md). **Phase 02 (PHP modernization) should not start yet:** nothing blocks it technically, but the plan puts it after the regression tests (32) and analysis work (35), and after the P1 fixes.

## Not verified

MySQL; full suite on server engines; code coverage (no driver); Reverb and queue throughput; Firefox, Safari, devices, screen readers; multi-tab; Octane; XL dataset.

## Measured in the second round

- **Concurrent writers (SQLite, 2/4/8 processes):** no lost writes or duplicates; `DeleteConversationJob` often fails with "database is locked" (WC-CONC-001). [41](41-concurrency-sqlite.md)
- **Upgrade from the published v0.6.0:** synthetic rows survive unchanged; migrate before enabling reactions. [42](42-upgrade-path.md)
- **Browser, 1,000 messages:** 32,862 elements, 146 MB heap, 2.4 s longest task per refresh. [43](43-browser-performance.md)

## Reproduce

```bash
git clone <repository> audit && cd audit && git checkout b7e36f4
composer install && npm ci
php vendor/bin/pest && php vendor/bin/pint --test && php vendor/bin/phpstan analyse && npm run build
python3 -I docs/audit/phase-01/evidence/merge_findings.py   # regenerates findings.json, 36, 38, 39
python3 -I docs/audit/phase-01/evidence/verify_audit.py <clone at b7e36f4>
```

The audit files are untracked by `b7e36f4`; copy `docs/audit/` into the clone first. Benchmarks: [29](29-performance-baseline.md).
