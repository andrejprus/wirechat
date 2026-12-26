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

Blocked, removed and voluntarily exited memberships remain distinct. Banned and past screens keep their management permissions. A full opening page can return one extra participant to replace a separate count. In the large mixed fixture the change is 10 to 9 statements and 35 to 36 models. The sentinel receives no account graph. The additional index trial depends strongly on roster density.

[Phase 06 contents](README.md)
