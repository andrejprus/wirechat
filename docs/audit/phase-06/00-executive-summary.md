# 00 · Results and decisions

**COMPLETE_WITH_LIMITATIONS** · 26 December 2026. The standard test environment is Testbench on in-memory SQLite. The table sums one observation per workflow on each of two fixtures. This is a fixed basket of 44 operations, with no weighting by traffic.

| Measure | Before | After | Change | Change % |
| --- | --- | --- | --- | --- |
| SQL statements | 562 | 452 | -110 | -19.57% |
| Retrieved models | 1452 | 1190 | -262 | -18.04% |
| Rows returned by SELECTs | 1574 | 1341 | -233 | -14.80% |
| Statements repeating the same bindings | 36 | 18 | -18 | -50.00% |
| Repeated model identities | 323 | 88 | -235 | -72.76% |

The primary comparison predates additional group policies. The [membership follow-up](16-participants.md) shows one fewer query for opening the list and one more for search, after those policies were integrated.

The largest reductions came from combining message, reply and reaction authors, postponing the read graph until the final render, and reusing complete direct participants. The number of queries stayed level or fell in every scenario. Opening a full page of former members uses one more participant as a sentinel. HTML size grew in some screens while separate work updated the local application. [All 44 results](29-performance-comparison.md) include these costs and the timing reversals.

Beyond the basket, 100 distinct group links dropped from 515 to 17 queries. Searching for the first page of 10 memberships among 10,000 conversations now starts at the viewer's membership index. A filtered or historical participants relation can no longer make an unread total silently depend on the loaded window. The dismissal test also exposed an unsafe comparison of a UUID to an integer action key on three servers.

No production indexes, migrations, runtime query listeners or dependency upgrades were part of this phase. Keep the existing visibility scopes and transaction locks. Advance to controlled [index trials](32-phase-07-index-recommendations.md). A separate MariaDB repeatable-read case still returns error 1020 with snapshot isolation enabled. Treat that as a release consideration for deployments that wrap pair creation in an outer transaction.

[Phase 06 contents](README.md)
