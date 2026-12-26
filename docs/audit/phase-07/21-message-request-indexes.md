# 21 · Message requests

The first-contact queue is separate from [group join review](19-group-indexes.md). The participant pair and both types identify each direction. Nullable conversation references allow a detached request to survive. Scope counts keep the conversation-existence test. Reviewed requests, blocking and pending-recipient visibility continue to use their original predicates.

| Integrated SQLite workload, 20,000 requests | Observed access | Median ms before → after group migration |
| --- | --- | ---: |
| Sender queue | wmr_sender_status_idx | 0.23721 → 0.21733 |
| Recipient queue | wmr_recipient_status_idx | 0.20417 → 0.20438 |
| Either identity pair | MULTI-INDEX OR | 0.03888 → 0.04546 |
| Total pending | MULTI-INDEX OR with a conversation check | 0.12071 → 0.10500 |
| Last visible message on request threads | Conversation primary keys and scoped history | 0.73717 → 0.66438 |

Source data are [XXL](scale-integrated.json) and the [SQLite plans](query-plans-after.json). These accesses retain the same keys across stages. The two new group keys do not service message requests.

## Alternatives

M1 and M2 appended `created_at, id` to the sender or recipient status paths separately. On 4,000 requests, M1 changed a queue read from 0.29200 to 0.20688 ms and 500 inserts from 2.59583 to 4.52579 ms. M2 changed a read from 0.34008 to 0.19238 ms and inserts from 2.51867 to 4.47875 ms. Each added 233,472 bytes. The two-direction count did not share that gain. See [candidate evidence](index-candidates.json).

Defer both until a concentrated, regularly paged inbox has demonstrated the need. Do not prohibit historical repeat submissions or merge identities by id alone. Approval and dismissal require fresh lifecycle checks. An index does not settle concurrent competing writes. [Historical upgrades](29-upgrade-path.md) include a dismissed request, a pending request and two documented legacy UUID exceptions.
