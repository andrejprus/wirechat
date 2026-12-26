# 16 · Active and historical participants

| Workload | Before SQL / models | After SQL / models |
| --- | --- | --- |
| members · 2 | 6 / 7 | 6 / 7 |
| members · 10 | 6 / 23 | 6 / 23 |
| members · 25 | 6 / 25 | 6 / 24 |
| members · 50 | 6 / 25 | 6 / 24 |
| members · 100 | 6 / 25 | 6 / 24 |
| members · 200 | 6 / 25 | 6 / 24 |
| members · 500 | 6 / 25 | 6 / 24 |
| members · 1000 | 6 / 25 | 6 / 24 |
| former members · 10 | 7 / 23 | 7 / 23 |
| former members · 100 | 7 / 24 | 7 / 24 |
| former members · 500 | 7 / 24 | 7 / 24 |
| former members · 1000 | 7 / 24 | 7 / 24 |
| former members next · 10 | 8 / 24 | 8 / 24 |
| former members next · 100 | 10 / 45 | 9 / 45 |
| former members next · 500 | 10 / 45 | 9 / 45 |
| former members next · 1000 | 10 / 45 | 9 / 45 |

Active pages trim the extra row before loading `participantable`. The owner and admin checks retain their original role and authorization paths. A direct dialog supplies its complete active peers once on open. A group never loads the entire roster for a label. Later updates resolve fresh membership. The direct author match requires a participant row, not just an account identifier.

Former member queries deliberately include exited and removed records. They select candidates by exit or removal and ban actions, order by update time descending then ID ascending, and exclude rendered keys plus skipped candidates in the current request. A single action batch precedes the reason filter. Rendering also removes a restored member who rejoined. The test with 22 former members previously lost the next eligible ID when the first row returned. Excluding seen keys avoids shifting offsets. The list still grows with the number already rendered. A very deep history warrants a future bounded cursor.

## Follow-up after group policy checks landed

The preceding table predates another session's group management changes at `73e2e30`. Both management policies now need the group. A subsequent render also revalidates the visible participant IDs because Livewire restoration omits scopes. The following independent [three-stage check](membership-integration.json) uses the same seed, one warm-up, one profile and five measured iterations per operation. Entries are SQL statements / retrieved models.

| Dataset | Dialog operation | With policies | Scalar IDs and inverse | Batched page |
| --- | --- | --- | --- | --- |
| small | members: open | 7 / 24 | 6 / 23 | 5 / 22 |
| small | members: refresh | 8 / 34 | 7 / 23 | 5 / 22 |
| small | members: search | 10 / 6 | 9 / 5 | 9 / 5 |
| small | members: load more | 8 / 34 | 7 / 23 | 5 / 22 |
| small | add members, 5 selected: refresh | 12 / 11 | 11 / 10 | 11 / 10 |
| large | members: open | 7 / 25 | 6 / 24 | 5 / 23 |
| large | members: refresh | 8 / 34 | 7 / 23 | 5 / 22 |
| large | members: search | 10 / 25 | 9 / 24 | 9 / 24 |
| large | members: load more | 9 / 65 | 8 / 44 | 6 / 43 |
| large | add members, 5 selected: refresh | 12 / 11 | 11 / 10 | 11 / 10 |

The initial guard implementation hydrated a Participant for each ID in the active set through the key cast. Using scalar IDs on the default model and passing a complete clean conversation to the inverse relationship removed these duplicates. The final implementation also selects the scoped active count for the visible keys with the group. An unchanged page returns a single row for this check. On departure, the dialog resolves the remaining keys again and refreshes the total. The group query uses the conversation key. The nested check uses the participant and action indexes. The diagnostic file includes the SQLite plan.

Rendering reuses the active viewer from this page only for default models with the same connection and matching morph identity. A search that excludes the viewer still needs the actor, even if it matches one other account with the same numeric key. Management permissions, membership on every round trip, and the final mutation checks are retained. The actor is never saved as a membership cache. The normal regression suite also covers a projected parent and a removal on refresh.

Opening the list is one statement and one model below the primary after measurement. Search is one statement and one model above it for the group policy. Across the 44 operations the separate integration totals went from 472 to 452 statements, 1,256 to 1,190 models and 1,407 to 1,341 rows. This run used the later migrations. It cannot isolate their effects on timings.

Blocked, removed and voluntarily exited memberships remain distinct. Banned and past screens keep their management permissions. A full opening page can return one extra participant to replace a separate count. In the large mixed fixture the change is 10 to 9 statements and 35 to 36 models. The sentinel receives no account graph. The additional index trial depends strongly on roster density.

[Phase 06 contents](README.md)
