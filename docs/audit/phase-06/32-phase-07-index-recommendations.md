# 32 · Phase 07 index recommendations

[inventory](indexes.json) records 41 secondary indexes on eleven package tables. [index-recommendations.json](index-recommendations.json) maps 15 candidate patterns to real table columns, overlapping keys, target fingerprints or plan details, expected benefit, test requirements and write costs. All four experimental trees existed only in disposable SQLite connections. The figures below are seven-run medians after a warm-up. Growth is additional allocated page bytes for one tree, repeated across its workload rows. Do not add the row values together.

| Table | Candidate in order | Fixture | Existing ms | Trial ms | Page growth B |
| --- | --- | --- | --- | --- | --- |
| participants | participantable_id, participantable_type, exited_at, conversation_id | sparse | 0.061 | 0.061 | 622592 |
| participants | participantable_id, participantable_type, exited_at, conversation_id | dense | 14.411 | 13.794 | 622592 |
| participants | conversation_id, updated_at desc, id asc | 10 former of 1000 | 0.114 | 0.114 | 36864 |
| participants | conversation_id, updated_at desc, id asc | 900 former of 1000 | 0.083 | 0.022 | 36864 |
| conversations | updated_at, created_at, id | sparse | 0.06 | 0.061 | 512000 |
| conversations | updated_at, created_at, id | dense | 14.563 | 14.411 | 512000 |
| invites | panel_id, token | 100 of 10000 | 0.127 | 0.138 | 356352 |

### Investigate first

1. Former member order for large groups with high turnover. The dense case avoided sorting work, but the sparse case saw no gain. Measure timestamp write amplification on active groups before proposing a migration. Check mixed-direction support and pagination on all four engines.
2. Cover the actor-first membership path with exit and conversation keys only if dense-list benefit survives a separate trial without the ordering tree. This run measured the covering key on top of that tree. Its growth exceeded 600 KiB for 10,000 rows. The sparse path already uses the actor pair efficiently.

### Preserve or defer

Keep the message date and ID key, author lookup, action target/type lookup, attachment morph pair, unique reaction pair and inverse participant lookup. Keep sender, recipient and conversation request status keys and the group joinable/status triple. A reversed equality pair is insufficient evidence of value. There was no time-constrained author workload requiring a new message key. The date ordering index did not eliminate the sort in the revised conversation query. The panel-token candidate did not beat the unique token index after statistics.

Any later migration needs driver-specific EXPLAIN checks, independent size and write trials, and safe ownership handling for existing host keys. The [separate schema investigation](../phase-07/README.md) addresses different risks. This phase did not remove a shorter index based only on prefix overlap.

[Phase 06 contents](README.md)
