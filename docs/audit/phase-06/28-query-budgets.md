# 28 · Query and hydration budgets

[QueryBudgetTest](../../../tests/Feature/Database/QueryBudgetTest.php) runs in the default Feature suite. It uses the same scenario definitions as the benchmark, with one pass and no warm-up. Two calibration runs agreed on all 48 SQL/model pairs. The two exact unread checks bring the total to 50. The SQL ceiling includes mounted components and fresh initial read writes where applicable. A warmed opening request may therefore run two statements below the ceiling.

| Workflow | Small SQL | Small models | Paged SQL | Paged models |
| --- | --- | --- | --- | --- |
| chat list: open | 10 | 24 | 10 | 49 |
| chat list: refresh | 9 | 24 | 9 | 49 |
| chat list: search | 13 | 15 | 13 | 34 |
| chat list: load more | 9 | 24 | 10 | 73 |
| private chat: open | 11 | 16 | 11 | 16 |
| private chat: refresh | 12 | 17 | 12 | 17 |
| group chat: open | 16 | 33 | 16 | 33 |
| group chat: refresh | 13 | 31 | 13 | 31 |
| group chat: send message | 17 | 32 | 17 | 32 |
| group chat: load older | 16 | 45 | 16 | 45 |
| group chat, 40 messages: refresh | 20 | 70 | 20 | 70 |
| group chat: download attachment | 9 | 14 | 9 | 14 |
| group info: open | 6 | 4 | 6 | 4 |
| members: open | 6 | 23 | 6 | 24 |
| members: refresh | 5 | 22 | 5 | 22 |
| members: search | 8 | 4 | 8 | 23 |
| members: load more | 5 | 22 | 6 | 43 |
| past members: open | 9 | 14 | 9 | 36 |
| past members: refresh | 10 | 15 | 10 | 36 |
| add members, 5 selected: refresh | 11 | 10 | 11 | 10 |
| invite dialog (lobby): open | 8 | 15 | 8 | 15 |
| invite page: GET | 9 | 14 | 9 | 14 |

| Additional case | Statements | Models | Rule |
| --- | --- | --- | --- |
| reactions | 17 | 29 | maximum |
| load newer | 15 | 70 | maximum |
| invite preview | 4 | 3 | maximum |
| attachment preview | 4 | 3 | maximum |
| unread count | 1 | 50 | exact |
| unread exists | 1 | 50 | exact |

The paged fixture starts from small and changes private conversations to 12, extra groups to 2, main members to 21 and former members to 12. It exercises continuation without the heavyweight large seed. The exact checks use `expectsDatabaseQueryCount(1)` for 50 conversations and verify every returned alias. The other cases use scoped upper bounds. The legacy query-count and lookup-plan assertions are still part of the ordinary suite.

These are SQLite Testbench contracts for the selected panel, guard and graph. Additional account types, parent messages, enabled features, first-time authorization writes, custom hooks and drivers can change costs. Reproduce with the [observations](budget-observations.json) and [limits](query-budgets.json). Changes to a ceiling need a new measurement and a functional reason. No wall-time thresholds run in CI.

[Phase 06 contents](README.md)
