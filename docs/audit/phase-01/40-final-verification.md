# 40. Final verification

Status: **COMPLETE_WITH_LIMITATIONS**. Baseline `b7e36f4`.

## Re-run by the coordinator, on a fresh clone of the baseline

| Check | Result | Status |
|---|---|---|
| `pest --parallel --processes=4` | 1780 passed, 2 skipped, 7692 assertions, 444.5 s at load ~63-90 | VERIFIED |
| `pint --test` | passed | VERIFIED |
| `phpstan analyse` | no errors | VERIFIED |
| `evidence/D-livewire-defects.test.php`, `evidence/b-architecture-probes.test.php` | 24 passed (a pass means the described behaviour exists) | VERIFIED |
| Registry version of `wirechat/wirechat` | v0.6.0 from the upstream repository | VERIFIED |
| Reverb default message limit | 10,000 bytes in the installed `laravel/reverb` config | VERIFIED |
| `evidence/explain-actions-index.php` (WC-DB-001) | baseline plan uses the `type` index; with the post-baseline index it uses `(actionable_id, actionable_type, type)` (SQLite 3.45.2, plan only, no timing) | VERIFIED |
| `evidence/verify_audit.py` | JSON parses; finding IDs unique; every `WC-*` reference resolves; cited paths, line ranges, classes and methods exist; links resolve; no local paths, keys or addresses; documents 00-40 present | VERIFIED |
| `pint --test docs/audit/phase-01` | passed, after formatting the audit's own PHP evidence files | VERIFIED |
| Whitespace (`git diff --no-index --check` on every text file) | clean at the end of the audit | VERIFIED |
| Diagrams | the 20 kinds in the brief are covered across `diagrams/`, 15-19, 23, 31, 37 and 39 (15 holds build and publishing in one) | VERIFIED |

The scale reproduction `evidence/IndexChoiceTest.php` did not finish on the loaded machine in the first round; it completed in the second (`metrics/index-scale.json`).

The other findings and measurements come from the section reviews and were not re-run one by one. Findings marked HIGH, MEDIUM or LOW confidence, or "static", need a reproduction before a fix.

## Second round

| Check | Result | Status |
|---|---|---|
| P1 and P2 at `b93676d` | 3 fixed, 1 not rechecked (WC-JS-002), the rest present | `metrics/head-recheck.json` |
| WC-CONC-001, re-run by the coordinator at `b93676d` | 20-32 of 40 deletions failed with "database is locked" (job called directly, no queue retries), stock and WAL | VERIFIED |
| Upgrade from v0.6.0, index timing, browser rendering | run by section reviews, not repeated by the coordinator | MEASURED |

## Scope of changes

- The audit wrote only under `docs/audit/phase-01/`. No production code, tests, dependencies, configuration or application database were changed by it; installs, builds and diagnostics ran in disposable clones.
- The working repository shows other changes and new commits. They were made by other sessions running at the same time, not by this audit.
- Those sessions also **committed intermediate versions** of audit files (`0c2e479`, `7cd4297`, `b93676d`; 103 files are in `HEAD`). The working-tree versions are the final ones and must be added again. This audit ran no git write command in the working repository.
- `docs/` is not `export-ignore`d, so committing the audit adds about 3 MB to the package archive (see WC-COMPAT-004).
- Temporary servers and private database instances started for the audit were stopped.

## Blocked or not tested

| Item | Reason | Consequence |
|---|---|---|
| MySQL | no server binary | engine support unknown |
| Full suite on MariaDB, PostgreSQL | suite is written for SQLite; a 315-test subset ran with an edited test case | engine results are indicative |
| Code coverage | no Xdebug or PCOV | no percentages |
| Reliable timings | machine load 35-150 | times are indicative; counts and bytes are exact |
| Firefox, Safari, devices, screen readers, 400% zoom | not available or not run | part of accessibility and rendering unknown |
| Concurrent writers on server engines, deadlocks | not exercised (SQLite is measured) | server-engine concurrency unverified |
| Reverb and queue throughput, multi-tab, long outages | not run | realtime scaling unknown |
| Octane | not installed | long-lived process findings are from code |
| Rolling back all migrations at 200,000 messages | did not finish in about 12 minutes, cause unknown | do not rely on a full rollback of a large database |
| XL dataset, some banned-list growth points | disk and time limits | recorded as planned / `null` |
| Section reviews' second-model review | reviewer rate-limited for several areas | covered only by the re-runs above |

## AGENTS.md

Not changed. Proposed updates are in [33-documentation-review.md](33-documentation-review.md).
