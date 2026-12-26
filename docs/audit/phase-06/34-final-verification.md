# 34 · Final verification

Status at the last reconciliation — **INCOMPLETE**. The project tests run in Testbench. The separately launched request, scaling and engine tests stay outside the normal suite. No user database or existing application storage was used.

| Check | Observed result |
| --- | --- |
| Composer strict validation and platform checks | Passed at intake. Passed |
| Focused intake tests | 144 passed (638 assertions), 10.53s |
| Database directory, including concurrent additions | 56 passed (730 assertions), 64.08s |
| Unread, visibility and strict checks | 43 passed (350 assertions), 52.26s |
| Original UUID message actions and cleanup neighbor | 2 passed (10 assertions), 0.69s |
| Budget calibration | 5 passed (253 assertions), 1.50s |
| Probe and SQLite plan verification | 7 passed (336 assertions), 32.90s |
| Locale and distribution integration | 98 passed (14888 assertions), 3.18s |
| Measured before | 2 passed (328 assertions), 25.64s |
| Measured after | 2 passed (322 assertions), 18.10s |
| After final read status change | 2 passed (322 assertions), 147.34s |
| Independent scale series and paired checks | 42 passed (399 assertions), 87.75s |
| Model inventory and extra plans | 2 passed (136 assertions), 12.70s |
| Full serial, 1 GiB | Running |
| Full parallel, four workers | Running |
| Larastan 3.16 with PHPStan 2.4.1, level 5 | Awaiting the integrated run |
| Pint 1.33.0 | Awaiting the integrated run |

The standard run skips a legacy UUID case explicitly marked skipped in ConversationTest, and the optional socket-only MySQL test. The latter was executed separately. The [compatibility matrix](30-database-compatibility.md) reports all server cases, including the MariaDB 1020 result and control. Runtime changes preserve the scopes and WriteTransaction. The public model and component methods and the before/after record and plan checks were reviewed. See [test map](31-regression-tests.md) and [remaining work](33-remaining-technical-debt.md).

## Language selection

Twenty language sets join German, English, French, Lithuanian, Russian and Turkish. The additions are Czech, Danish, Spanish, Finnish, Hindi, Hungarian, Indonesian, Italian, Japanese, Korean, Latvian, Dutch, Polish, Portuguese, Romanian, Slovak, Swedish, Ukrainian, Vietnamese and Simplified Chinese. The integrated catalogs had 582 interface strings per language and two localized mail lines per additional language when rechecked, including the concurrent account additions. The application uses one native dropdown per selector with a country flag and native name. The supported keys come from SetLocale. A validated POST stores the selection in the session and cookie. The no-script button submits the selected value.

Playwright exercised the rendered Testbench login, registration, dark settings and no-script form on Chromium, Firefox and WebKit. Checks covered 320, 375 and 1,280 px widths, the selected option and all 26 labels, with keyboard focus and no-script submission verified in Chromium. Local compiled styles were used. OS-native picker chrome and physical mobile devices were outside the automation. Country flags are Unicode and depend on the platform fonts. No native-speaker review of every string was performed.

## Working tree boundary

Benchmark intake was `b69ff923`. The measured after graph corresponds to `21c5480`. The follow-up marker change preserved SQL, hydration and row counts across all scenarios. Other work in the same checkout updated the settings UI, account profile, application-only autoload exclusions, host migration, Phase 07 rollback and lookup-index migrations. The measured schema stayed unchanged over `b69ff923..80e83ec`. Later group lookup keys belong to a separate workload. These are separate from the Phase 06 work. Earlier [measurements](01-database-baseline.md) retain their version context. The verification script checks the reported costs, redaction, references, scope of recorded changes and calibration.

[Phase 06 contents](README.md)
