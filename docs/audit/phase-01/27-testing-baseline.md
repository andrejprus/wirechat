# 27. Testing baseline

Baseline `b7e36f4`. Pest 5.5.0, PHPUnit 13.4.7, Testbench 11.5.1, PHP 8.6.0. Numbers: `metrics/test-results.json` (from JUnit XML, `evidence/test_results.py`). Durations are noisy (load average 30-140).

## Effective configuration

- `tests/TestCase.php:46-52` sets connection `testbench`: SQLite `:memory:` (VERIFIED by probe: sqlite 3.45.2). `DB_CONNECTION=testing` in `phpunit.xml` has no effect.
- `queue.default=sync`, `withoutVite()`, app classes of the demo from `app/`, migrations from `database/demo-migrations` and `database/migrations`, run per test.
- `Model::shouldBeStrict()` never runs (WC-TEST-002).
- `phpunit.xml` runs `tests/Unit` and `tests/Feature`. `tests/Performance/MeasureTest.php` is a measurement script (queries, median time, response size for small and large datasets; optional JSON output), not a regression test, and is run by path only (NOT_TESTED here). `after.json` and `baseline.json` beside it are stored results.
- `tests/JavaScript/*.mjs`: Node tests of the inline scripts of the live-update and local-time components.
- Coverage: no xdebug or pcov, so coverage is null.

## Results

| Run | Result | Duration | Status |
| --- | --- | ---: | --- |
| `pest` (serial) | 1780 passed, 2 skipped, 7692 assertions | 924 s | VERIFIED |
| `pest --parallel --processes=4`, first run | 1767 passed, 13 failed, 2 skipped | 547 s | environment failure, see below |
| the 6 failing files, serial | 310 passed | 274 s | VERIFIED |
| `pest --parallel --processes=2`, second run | 1780 passed, 2 skipped | 524 s | VERIFIED |
| `node --test tests/JavaScript/*.mjs` | 23 passed | 1 s | VERIFIED |

The first parallel failures were all `Class "Symfony\Component\HttpFoundation\..." not found`: 624 files had vanished from the work copy's `vendor/` during the run (old modification times; cause not identified). After reinstalling, the same tests and a full parallel run passed. Not a package defect.

The 2 skips: one `->skip()` in `tests/Unit/Models/ConversationTest.php:1893`, and `MySqlConversationSnapshotTest` (needs `WIRECHAT_MYSQL_TEST_SOCKET`). `tests/Unit/Support/AttachmentMetaTest.php` skips only without ffmpeg (present here).

@@DB@@

## Classification (tests in the serial run, by location)

| Group | Tests | What it is |
| --- | ---: | --- |
| `tests/Feature/*.php` | 779 | Livewire component and HTTP behaviour |
| `tests/Feature/Chat/Group`, `Info` | 251 | group flows |
| `tests/Feature/Security` | 160 | authorization, limits, write locking |
| `tests/Feature/Chat`, `Queue`, `Upgrade`, `Requests`, `Demo` | 187 | send/actions, job failures, Laravel 13 behaviour, form requests, demo auth |
| `tests/Unit/Models`, `Services`, `Traits`, `Casts`, `Events`, `Jobs`, `Commands`, other | 405 | unit level (database-backed) |

## Feature to tests to missing scenarios

Test counts are per file; "missing" means no test found by search (STATIC_ANALYSIS_ONLY).

| Feature | Existing tests | Missing scenarios |
| --- | --- | --- |
| Send, reply, edit, delete | `ChatTest` 234, `Chat/*` 67, `MessageModelTest` 41 | real two-process races; browser send and retry |
| Chat list and search | `ChatsTest` 110, `SearchCaseTest` 14, `QueryCountTest` 21 | search on PostgreSQL/MySQL; large datasets as a gate |
| Conversations | `ConversationTest` 77, `ChatableTest` 54, `NewChatTest` 24 | UUID keys end to end on server databases |
| Groups, roles, invites, join requests | `Chat/Group/*` 164, `Info/*` 87, `NewGroupTest` 34, `Security/GroupInvitePolicyTest` 13 | browser flow of invite and lobby |
| Message requests | `MessageRequestFirstContactTest` 35, `MessageRequestSafetyTest` 7 | concurrent accept and dismiss across processes |
| Attachments | `Chat/AttachmentSendTest` 10, `Requests/AttachmentRequestTest` 13, `Security/AttachmentTest` 6, `ImageThumbnailsTest` 16 | non-local disk (S3 type), large files, real upload through Livewire's endpoint |
| Authorization | `Security/*` 160, `ClientCallSurfaceTest` 4, `HostOverrideTest` 12 | - (reviewed by the security agent) |
| Broadcasting and live updates | `BroadcastChannelsTest` 7, `LiveUpdatesTest` 22, events and job tests, JS tests | delivery through a real Reverb server (only `scripts/verify-realtime.php`, manual) |
| Disappearing messages | `DeleteExpiredMessagesJobTest` 9 | the Artisan command, scheduling |
| Install and publish | `InstallWirechatCommandTest` 10, `MakePanelCommandTest` 7, `PackageBoundaryTest` 14 | clean-host install, contents of the distribution archive |
| Upgrade | `Upgrade/*` 34, `PerformanceIndexMigrationTest` 3 | `add_participant_id_to_messages_table.stub` on populated data; upgrade from 0.6.x |
| Web push | `SetupNotificationsCommandTest` 4, `StubsTest` 4 | behaviour of the service worker and the inline notification script |
| Widget and Alpine UI | component tests, `AccessibilityMarkupTest` 7 | any browser test (there is none) |

## Weak tests

- `evidence/weak-tests.php` (tokenizer scan of 1505 closures with a literal name): 3 have no `expect`/`assert` call; two of them use `->throwsNoExceptions()` (`tests/Feature/ChatTest.php:3511`, `:4514`), so they prove only that nothing threw, and `Security/ConcurrentWritesTest.php:150` asserts in a helper.
- `tests/Unit/Jobs/DeleteConversationJobTest.php`: the first test is commented as a disappearing-messages test but runs another job; the second is named "delay is 60 seconds" and asserts 5.
- Commented-out tests remain (`ChatTest.php:1061,1503,4014`, `MembersTest.php:783`, `MessageModelTest.php:234`, `IndexTest.php:34`, `NewChatTest.php:30`).
- `TestCase` adds a relative view path `../resources/views` (`tests/TestCase.php:34`).

## Strengths

- Large, fast-to-set-up suite with no external services; security, locking, query-count, render-count and package-boundary regressions are all covered.
- Filesystem sandbox helpers keep command tests from polluting the skeleton (`tests/Support/FilesystemSnapshots.php`).

## Recommendations (phases 32-34)

- Make the database selectable by environment and run it in CI.
- Add browser tests for send, attachments, invite and widget flows.
- Turn the query-count part of `tests/Performance` into CI gates; keep timings informative.
