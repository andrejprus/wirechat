# 34 · Final verification

Status at the last reconciliation — **COMPLETE_WITH_LIMITATIONS**. The project tests run in Testbench. The separately launched request, scaling and engine tests stay outside the normal suite. No user database or existing application storage was used.

| Check | Observed result |
| --- | --- |
| Composer strict validation and platform checks | At intake and after integration — Passed |
| Focused intake tests | 144 passed (638 assertions), 10.53s |
| Database directory, including concurrent additions | 86 passed (1035 assertions), 13.23s |
| Unread, visibility and strict checks | 43 passed (350 assertions), 52.26s |
| Original UUID message actions and cleanup neighbor | 2 passed (10 assertions), 0.69s |
| Budget calibration after integrated restoration | 5 passed (259 assertions), 10.38s |
| File upload, emoji and preview rendering | 43 passed (298 assertions), 26.38s |
| Chat, list, search and rendering integration | 354 passed (1236 assertions), 206.61s |
| Validation after upload, edit and retry | 1 passed (38 assertions), 0.90s |
| Rendering, forms and upload integration after the last edit | 54 passed (286 assertions), 8.11s |
| Full-page read marker, search session and uploads | 55 passed (199 assertions), 20.05s |
| Component lifecycle, history and interaction tests | 124 passed (719 assertions), 26.76s |
| Package boundaries, chat rendering and updated marker plans | 82 passed (599 assertions), 17.04s |
| Probe and SQLite plan verification | 7 passed (336 assertions), 32.90s |
| Locale and distribution integration | 103 passed (16918 assertions), 6.42s |
| Measured before | 2 passed (328 assertions), 25.64s |
| Measured after | 2 passed (322 assertions), 18.10s |
| After final read status change | 2 passed (322 assertions), 147.34s |
| Independent scale series and paired checks | 42 passed (399 assertions), 87.75s |
| Later integration basket | 2 passed (322 assertions), 93.54s |
| Subsequent combined checkout | 2 passed (322 assertions), 24.17s |
| Confirmation with the same nine file hashes at start and finish | 2 passed (322 assertions), 39.65s |
| Later date groups, history size and members | 6 passed (49 assertions), 18.36s |
| Model inventory and extra plans | 2 passed (136 assertions), 12.70s |
| Full serial, 1 GiB | 2 skipped, 2383 passed (26673 assertions), 339.36s |
| Full parallel, four workers | 2 skipped, 2399 passed (26754 assertions), 72.29s |
| Window, cursor, last visible post and budget integration | 91 passed (694 assertions), 10.38s |
| Database directory plus lookup plan checks after the host-scope update | 92 passed (1087 assertions), 13.44s |
| After connection and host-scope guards, four workers | 2 skipped, 2400 passed (26762 assertions), 66.67s |
| Larastan 3.16 with PHPStan 2.4.1, level 5 | Passed |
| Pint 1.33.0 | Passed |

The standard run skips a legacy UUID case explicitly marked skipped in ConversationTest, and the optional socket-only MySQL test. The latter was executed separately. The [compatibility matrix](30-database-compatibility.md) reports all server cases, including the MariaDB 1020 result and control. Runtime changes preserve the scopes and WriteTransaction. The public model and component methods and the before/after record and plan checks were reviewed. See the [later check on read marker transitions](30-database-compatibility.md) for a subsequent change to two list scopes in the shared checkout. See [test map](31-regression-tests.md) and [remaining work](33-remaining-technical-debt.md).

## Language selection

Twenty language sets join German, English, French, Lithuanian, Russian and Turkish. The additions are Czech, Danish, Spanish, Finnish, Hindi, Hungarian, Indonesian, Italian, Japanese, Korean, Latvian, Dutch, Polish, Portuguese, Romanian, Slovak, Swedish, Ukrainian, Vietnamese and Simplified Chinese. The [integrated catalogs](languages.json) had 582 interface strings per language and two localized mail lines per additional language when rechecked, including the concurrent account additions. The application uses one native dropdown per selector with a country flag and native name. The supported keys come from SetLocale. A validated POST stores the selection in the session and cookie. The no-script button submits the selected value.

Playwright exercised the rendered Testbench login, registration, password request and reset, email verification, dark settings and no-script login form. All seven cases passed on Chromium, Firefox and WebKit (21 scenarios). Checks covered 320, 375 and 1,280 px widths, the selected option and all 26 labels, with keyboard focus and no-script submission verified in Chromium. Local compiled styles were used. The separate native-arrow probes left the English option unchanged in headless mode. Keyboard selection inside the OS picker remains unverified. No physical mobile devices were used. Country flags are Unicode and depend on the platform fonts. No native-speaker review of every string was performed. An independent Testbench and Node check on each locale verified the rendered upload failure text, the event count and single emoji insertion. These extra probes are described in [languages.json](languages.json).

## Working tree boundary

Benchmark intake was `b69ff923`. The measured after graph corresponds to `21c5480`. The follow-up marker change preserved SQL, hydration and row counts across all scenarios. Other work in the same checkout updated the settings UI, account profile, application-only autoload exclusions, host migration, Phase 07 rollback and lookup-index migrations. The measured schema stayed unchanged over `b69ff923..80e83ec`. Later group lookup keys and changes to Livewire restoration and panel middleware belong to separate work. The group policy change led to a [second membership profile](16-participants.md). The integration run at `73e2e30` also overlapped a separate scoped Livewire message-window implementation. The older day test required exactly four **additional** queries over five days. It now requires zero additional queries, checks the day count and compares all ten message IDs in order. The primary profiles in this audit predate that change. During integration the footer also switched to component-scoped upload callbacks, a single declarative emoji handler and an isolated attachment preview. The regression checks exercise a missing error message in English and Japanese and verify that HEIC and WebM names survive the partial update and the next full refresh. The [subsequent integration results](integrated-checkout.json) cover the updated implementation.

## Interrupted integration checks

The working tree changed while some long-running PHP processes had already loaded the previous classes. One serial run reported two outdated assumptions about the footer. The following parallel run produced 268 failures containing a new view variable, `canCompose`. A later serial run recorded 350 failures involving the new `conversationResults` method or `uploadOptions` during that process. Another request in that run left two unread messages. We strengthened its test to require an HTTP success first and compare the totals both for the viewer and the individual chat. The focused run passed 55 tests and 199 assertions. A separate fresh run of chat, list, query-count and rendering files passed 354 tests and 1,236 assertions. A later parallel pass had eight failures while the notification template and chat rendering changed. A fresh run covering the affected files and the new marker tests passed all 82 cases and 599 assertions. Pint formatting of five integration test files was limited to imports, qualified class references and whitespace. A separate focused pass also caught six policy checks while the corresponding code was being changed. A fresh process passed all 124 lifecycle and interaction tests. Another four-worker run passed 2,395 tests and failed to preserve the body error in ChatRenderingTest. The test and the corresponding upload error handling changed while those processes were alive. A fresh process passed all 38 assertions in the single test, then 54 related tests passed 286 assertions. The later page implementation triggered four PHPStan errors because the generic connection contract does not expose driver or PDO accessors. The instance guard resolved them. A parallel run after that change passed 2,399 tests but failed the added host-scope case in UnreadIndexTest. That process began at 13:35:48 UTC. The changed test appeared at 13:36:07 and the concurrent guard in Conversation at 13:36:26, before the process ended at 13:37:06. All 92 database and lookup checks passed in a new process. The table above reports the whole-suite results. The serial and parallel totals reflect tests added between the two runs. The [ten recorded file hashes](progress.json) matched at the start and end of the last parallel run.

Earlier [measurements](01-database-baseline.md) retain their version context. The verification script checks the reported costs, redaction, references, scope of recorded changes and calibration.

[Phase 06 contents](README.md)
