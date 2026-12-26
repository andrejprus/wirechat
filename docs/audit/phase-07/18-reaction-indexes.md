# 18 · Reactions

The unique `(message_id, participant_id)` key supports an individual reaction and the message-leading lookup. `reactions_participant_idx` supports reverse lookup when a participant is physically removed. Both parent links cascade on hard deletion. Soft-deleted messages, application visibility and an optional reactions panel retain their existing semantics.

The integrated SQLite profile had 500,000 reactions. Reading one reaction through the unique key was 0.01338 → 0.01279 ms. The two new group keys did not change that plan. A hot message requires a separate distribution.

| R1 in SQLite, 10,001 reactions on one message | Before ms | With (message_id, emoji) ms |
| --- | ---: | ---: |
| Load the reactions ordered by id | 8.68113 | 10.52300 |
| Group counts by emoji only | 2.54821 | 0.71296 |
| Current member's choice | 0.01408 | 0.01338 |

The grouped projection can benefit from a covering key. The current [history loader](../../../app/Queries/MessageHistory.php) fetches reaction and participant records. The additional index cost 311,296 bytes on 20,000 rows. Median PHP process CPU for 500 replacements grew from 0.143 to 0.726 ms. Keep that alternative for a future aggregate-only feature. A third part on the existing unique key would also change the uniqueness rule if it replaced the pair.

The native tests independently rejected a second choice for the same pair. The text probes found that a heart with and without a variation selector compared equal under the two tested InnoDB collations and different on PostgreSQL and SQLite. No emoji normalization or collation change is included. See [R1](index-candidates.json), [Unicode probes](native-checks.json) and [reaction rollback consequences](30-rollback.md).
