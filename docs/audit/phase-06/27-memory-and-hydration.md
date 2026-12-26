# 27 · Memory, rows and Eloquent restoration

| Model | Retrieved before | Retrieved after | Repeated before | Repeated after |
| --- | --- | --- | --- | --- |
| Action | 26 | 26 | 0 | 0 |
| Attachment | 42 | 20 | 22 | 0 |
| Conversation | 167 | 114 | 60 | 10 |
| Group | 75 | 73 | 2 | 0 |
| Invite | 4 | 4 | 0 | 0 |
| Message | 350 | 352 | 42 | 38 |
| Participant | 434 | 344 | 113 | 36 |
| User | 354 | 257 | 84 | 4 |

The wildcard `eloquent.retrieved` event counts hydrated models. Repeated identity means the same resolved connection, class and non-null key appeared earlier during this one operation. These counters do not include arbitrary objects created with `new` or unidentifiable records with no selected key. Each model event is attributed to the latest query. The [before](hydration-before.json) and [after](hydration-after.json) files keep attribution by class and sequence. A repeated key can represent a deliberate fresh read or a different projection.

The incremental PHP peak resets for each operation and subtracts live memory at the start. KiB is rounded. This measures PHP-managed allocations rather than RSS, database buffers or a whole worker's high-water mark. The largest operation is the renderless download at 7,518 to 7,446 KiB on both fixtures. The 40-message large update goes from 1,990 to 1,931 KiB. Opening the invite page adds 1 KiB on each fixture. The remaining peaks are level or lower in the main comparison.

Output rows fall from 1,574 to 1,341. A SELECT with a scalar subquery still returns one outer row per matching parent. The replay cannot count every internal probe or bytes on the SQL wire. Response and component sizes are measured independently. See the [complete comparison](29-performance-comparison.md).

[Phase 06 contents](README.md)
