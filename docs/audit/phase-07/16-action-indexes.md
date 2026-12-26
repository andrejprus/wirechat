# 16 · Visibility and action lookups

[WithoutRemovedMessages](../../../app/Models/Scopes/WithoutRemovedMessages.php) has to match a message target, discriminator and action type before resolving a legacy actor or the viewer's participant. [WithoutRemovedActionScope](../../../app/Models/Scopes/WithoutRemovedActionScope.php) independently excludes removed members. Per-viewer hiding, clearance, soft deletion, an exited sender and a pending request have different consequences. The read queries keep the scopes and do not join one row per matching action.

## Why keep the three-column key

On a fresh 10,000-action SQLite fixture, the selective target query used `actions_target_type_idx (actionable_id, actionable_type, type)` before and after ANALYZE. It avoids depending on a type-only lookup in a new installation. In a second fixture with another 10,000 individual deletes **on one message**, SQLite sometimes preferred an actor pair on direct actor equality after ANALYZE. The full visibility anti-join still used the target/type path. A user with no delete of that message must still see it.

A1 appended `actor_id, actor_type`. The ordinary equality lookup changed from 0.02108 to 0.01854 ms. The batch of 500 inserts cost 2.07642 → 2.94567 ms. The concentrated scoped lookup changed from 4.57821 to 4.32621 ms, and the wider tree added 1,810,432 bytes on 20,000 actions. A direct equality probe was even slightly slower. These timings do not justify another persistent copy of two long discriminators.

[Candidate data](index-candidates.json) includes the three statistics states, plans and output digests under A1. [MessageVisibilityTest](../../../tests/Feature/MessageVisibilityTest.php) compares result ids with the independent [reference](../../../tests/Support/ReferenceMessageVisibility.php). Coverage includes alias and class forms, equal numeric ids across account types, guest, old action formats, cleared/deleted conversations, missing relations and UUID/prefix cases. No statistics statement runs during application boot or package installation.
