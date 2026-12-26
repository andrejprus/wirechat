# 19 · Group detail and membership review

`groups_conv_idx` remains a regular index on `groups.conversation_id`. The resolved group table, conversation type, panel policy and moderator authorization still control access. A has-one relation describes how the application reads the group detail. It does not prove that every existing host has one matching row per group.

The [FK-on controls](35-database-integrity.md) deliberately found a surviving group after direct deletion of a conversation. Duplicate groups and groups on an unexpected parent type also require explicit checks. Hard cascades can skip invite and cover cleanup. No migration enforces unique parentage, introduces a cascading FK or picks a group to keep. A future proposal needs an inventory of custom models and orphan/duplicate handling agreed with the owner, plus a clean rollback rehearsal on both key types.

## Pending join requests

[Requests::pendingRequestsQuery](../../../app/Livewire/Chat/Group/Join/Requests.php) now resolves date ties by descending request id. The page fetches enough ids to fill gaps plus one lookahead. Existing loaded ids are checked again against the pending set. The query keeps its requester and invite relationships, status restriction and per-action policy checks.

J1 adds `join_requests_page_idx` on `(joinable_id, joinable_type, status, created_at, id)`. These are the physical polymorphic names. Three equalities lead to an ordered reverse scan. On 20,000 SQLite requests the isolated six-id read went from 4.59613 to 0.01888 ms. The full key occupied another 1,454,080 bytes. Building and dropping the experimental key took 16.12929 and 1.14350 ms. See [J1](index-decisions.json) and [the final pair](scale-integrated.json), where the corresponding page went from 4.52025 to 0.01746 ms.

The existing three-column key remains available for counts. Requester lookups already use the requester pair. J2 changed the single-request median from 0.03650 to 0.03050 ms with statistics, and the unrefreshed case regressed. Neither a broad unique constraint nor a reviewer/status/time key is justified. Rejection, cancellation and another application can form legitimate history. The tests cover equal dates, multiple pages and refill after dismissal. See [the roster and delete guard](15-participant-indexes.md) for the other half of the new migration.
