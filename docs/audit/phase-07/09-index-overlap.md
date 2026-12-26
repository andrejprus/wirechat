# 09 · Overlap and rejected removals

The comparator found four pairs before and six after on each driver. It first compares ordered columns and then checks flags, filtering, expression, direction, key length, collation, implicit PK and FK role. Compare [definitions before](indexes-before.json) and [definitions after](indexes-after.json).

| Pair or family | Before → after pairs | Decision |
| --- | ---: | --- |
| actions target pair and target + kind | 1 → 1 | Preserve the target/kind plan on fresh SQLite. The shorter pair remains useful for model relationships. |
| join target pair, triple with status and new five-part key | 1 → 3 | The new key serves a short ordered window. The narrow triple can count the queue. Do not guess ownership of earlier published keys. |
| message conversation and time/id history | 1 → 1 | Preserve history order and the smaller path used by thread-only operations. |
| settings owner pair, regular and unique | 1 → 1 | Matching order and collation, different guarantees. Keep the unique key. Existing installations have no dependable creation marker on the regular one. |

No identical non-unique pair or reversed full column list appeared in these fresh fixtures. The shorter definitions were not dropped. For the settings pair a new installation could omit the ordinary index in a future coordinated revision. Removing it universally today risks dropping a customized published path. A name match is insufficient evidence.

[Earlier overlap controls](metrics/overlaps.json) and [server controls](metrics/server-overlaps.json) are historical. The current [candidate trials](index-candidates.json) add one tree at a time, roll the DDL back, and compare query plans, live pages, inserts and updates. SQLite and PostgreSQL partial keys are distinct objects. An InnoDB key on only the start of a string cannot substitute for a full equality key. Read [SQLite query planning](https://www.sqlite.org/queryplanner.html) and [MySQL multicolumn indexes](https://dev.mysql.com/doc/refman/8.4/en/multiple-column-indexes.html) alongside the measured plans.
