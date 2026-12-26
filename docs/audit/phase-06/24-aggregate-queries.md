# 24 · Aggregates, scalar projections and cardinality

| Need | Operation | Preserved contract |
| --- | --- | --- |
| Actual unread total | Scoped marker join and count | Exclude own, hidden and nonmember records |
| List badge | Correlated count or descending bounded select | Exact count or nullable existence alias |
| Single read status | Scoped scalar marker and exists | One current participant, no history hydration |
| Pending group review | Count plus maximum integer ID | One row, zero fallback, custom key path |
| Participant total in lobby | Conversation withCount | No full membership graph |
| Pending chat request | Scoped exists or current loaded model | Recipient and sender are independent |
| Last visible message | Date and ID subquery with limit one | Host relation can override |

The two numeric group aggregates share one SELECT without GROUP BY. The grammar wraps the qualified model identifier. A UUID or custom request keeps independent queries. No dynamic user value is interpolated. The unread join relies on the existing unique participant identity in a conversation. Action visibility uses nested existence predicates so an additional action cannot multiply messages. Existing projections are extended with `addSelect`. No DISTINCT workaround was required.

Collections already needed for rendering are still counted or grouped in memory. In particular reaction tooltips require the account names. `withWhereHas` would narrow a loaded participant collection to the matching peer and break direct-chat presentation. A broad `withAggregate` or global relation autoload would not improve the measured short-path projections. See [budget tests](28-query-budgets.md) for executable examples.

[Phase 06 contents](README.md)
