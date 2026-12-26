# 04 · Where SQL originates

[query-sources.json](query-sources.json) scans 373 first-party files and records 1109 candidate call sites in 113 files by path, enclosing method, category and line. The scan includes app code, routes, configuration and Blade. It is an inspection aid. Collection calls, filesystem checks and methods with the same names as builder methods produce false positives. A method count cannot predict a request budget.

[queries-before.json](queries-before.json) and [queries-after.json](queries-after.json) trace the 44 operations in order. Use the `site` key in `source_map` for the first package frame and `seq` for matching a model's `by_query` entry. The phase field distinguishes framework restoration, application and composer stacks. Preparation and rendering can share a stack. The database is Testbench SQLite for these traces. [query-fingerprints.json](query-fingerprints.json) expands 67 SQL shapes to normalized statements, workflow counts, first-party callers, projections and [plan IDs](execution-plans.json). Literal numbers and strings become placeholders, IN lengths collapse, and each sequence entry keeps its original placeholder and binding counts.

| Category | Before executions | After executions |
| --- | --- | --- |
| aggregate | 14 | 12 |
| batch or filtered subquery | 223 | 177 |
| cursor page | 5 | 5 |
| existence | 62 | 54 |
| morph batch | 70 | 42 |
| morph discovery | 6 | 4 |
| row lookup | 176 | 152 |
| schema | 4 | 4 |
| write | 2 | 2 |

`repeat_of` points to the first identical connection, SQL and prepared binding set within the same operation. The ephemeral identity is discarded. Different records, distinct morph targets, paginator phases and reauthorization each need interpretation. For example, the large older-page flow repeats its access check while the large list pagination trace has no identical repeat. Writes are recorded via QueryExecuted. PDO transaction control and driver-internal work are outside that count. SQL times in diagnostic traces are single observations. Use [the timed comparison](29-performance-comparison.md) for request medians.

Also reviewed model events, accessors, traits, policies, panel callbacks, route checks, broadcasts, rendering, console and background jobs. The controlled profiles extend the main basket to search metadata, request actions, notification routing, bulk selection, reactions and expiration. No database calls or PHP blocks were added in views. Unexecuted extension code is outside the measured set.

[Phase 06 contents](README.md)
