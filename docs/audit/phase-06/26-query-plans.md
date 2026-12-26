# 26 · Execution plans and index use

| Total conversations | Query | Before ms | After ms |
| --- | --- | --- | --- |
| 100 | sparse | 0.128 | 0.062 |
| 100 | dense | 0.217 | 0.175 |
| 100 | sparse_page | 0.177 | 0.163 |
| 100 | dense_page | 0.168 | 0.159 |
| 1000 | sparse | 0.7 | 0.065 |
| 1000 | dense | 1.737 | 1.589 |
| 1000 | sparse_page | 0.175 | 0.164 |
| 1000 | dense_page | 0.173 | 0.162 |
| 10000 | sparse | 6.873 | 0.062 |
| 10000 | dense | 16.863 | 15.728 |
| 10000 | sparse_page | 0.183 | 0.158 |
| 10000 | dense_page | 0.167 | 0.158 |

The list experiment executes the captured SELECT once to warm it and seven times for the median. It checks ordered first-page IDs and the revalidation set each time. Sparse means ten memberships. Dense means the companion high-membership actor on the same roster. A `_page` suffix denotes revalidation. Membership-first discovery uses `participants_morph_idx` and primary-key conversation lookups. The authorized rows may still need a temporary sort. The old correlated plan benefited from a disposable order index for a dense actor. That result cannot be assumed for this shape.

The date boundary uses `messages_conv_date_idx`. The last-message key is selected by reverse date and ID. Visibility still requires nested membership and action probes. `actions_target_type_idx` supports that lookup. Existing reverse author and reaction indexes are exercised by LookupIndexTest. The pair on reactions also handles a message-only lookup. The pending-count rewrite gives SQLite a multi-index OR using the sender and recipient status indexes. Join review summaries use the covering joinable/status triple.

[execution-plans.json](execution-plans.json) stores 41 distinct SQLite plans, sparse and dense experiments, pending and token experiments and sanitized server plan summaries. [feature-plans.json](feature-plans.json) adds reaction, author, invitation and pending-review lookups. [scaling.json](scaling.json) includes representative visibility and unread SQL. Row counts in the benchmark are actual output rows for synthetic SELECT replays. [SQLite EQP](https://www.sqlite.org/eqp.html) describes access paths and sorting. It does not supply actual rows visited. A small or low-selectivity scan alone is insufficient reason to add an index. See the [query planner](https://www.sqlite.org/queryplanner.html) and [engine notes](30-database-compatibility.md).

[Phase 06 contents](README.md)
