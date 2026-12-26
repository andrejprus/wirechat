# 01 · Database baseline and measurement protocol

The reference was `b93676d8c2e49dd62c196b62d719ee052ca870e8`. The checkout started on `main` at `b69ff92324ebf7886551320222959bee5da95dd0`, one commit ahead of origin. The reference was four commits behind that checkout (439 changed files, 32,964 insertions and 3,941 deletions). Initial unstaged changes were README, TASKS, PackageBoundaryTest and FilesystemSnapshots (51 insertions, 15 deletions). The index was clean. Other sessions committed overlapping work during measurement. [Scope and files](changes.json) distinguish the application and audit work. No alternate branch or source copy was used.

The package moved to `app/`. The [Phase 01 findings](../phase-01/09-database-performance.md) provide historical context. No Phase 02–05 evidence was available at intake. Current code already used date and key for last messages, queried unread history independently of the messages collection, had the lookup indexes and used scoped invitation lookups. The invitation cache, visibility tests, request lifecycle, keyset and ordering required fresh characterization. The saved `tests/Performance/{baseline,after}.json` were left untouched.

## Isolation and checks

Both Testbench application factories were inspected at runtime before tests. The default name was `testbench`, driver `sqlite`, database `:memory:` with no server host or disk file. PHP 8.6.0, Laravel 13.49.0, Livewire 4.4.13, Orchestra Testbench 11.5.1 (core 11.8.1), SQLite library 3.45.2, UTC. Array cache, session and mail, null broadcast connection and a synchronous queue. The regular storage root was Testbench's Laravel storage tree. Workloads use a fake disk and queue, an isolated test token, synthetic data and a frozen clock. Cache clearing is guarded. The server checks create their own socket-only data directories and verify the actual connection before the test schema is installed.

Composer 2.11.3 strict validation and platform requirements passed. PDO exposed SQLite, MySQL and PostgreSQL. Focused baseline passed 144 tests and 638 assertions. Pint passed. PHPStan and the full suite needed a larger CLI memory limit than the initial 256 MiB. At 1 GiB PHPStan passed. The first complete run had 1,930 passes, two skips and one failure (9,630 assertions). The six-language package allowlist conflicted with the Polish catalog added during that run. It now derives the exact allowed paths from the supported locales. This was an integration failure during the work. [Final verification](34-final-verification.md) reports the rerun.

## Comparable runs

The original measurement by file path passed on both fixtures after allocating a dedicated fake disk token. An overlapping test process had removed a synthetic attachment on the first attempt. The original loop mixed last-run counts and median time. Remounting after a search could also reuse the search session. The measured before and after runs both use a cleared isolated session, identical fixture sizes and the improved loop. A warm-up and a diagnostic pass precede five measured iterations per operation. Timing excludes seeding, authentication, prior component calls, size extraction, fixture cleanup, EXPLAIN and row-count replays. The synthetic send is cleaned up outside the measured operation.

Small has 3 private dialogs, 1 additional group of 5, 10 main members, 60 messages and 3 past members. Large has 30 private dialogs, 10 additional groups of 40, 200 main members, 300 messages and 30 past members. The main group has four messages per day with replies and attachments. Many dimensions change together. Use [scaling.json](scaling.json) for controlled variations.

[Phase 06 contents](README.md)
