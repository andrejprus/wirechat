# 08 · Global scopes and user visibility

Message applies SoftDeletingScope and WithoutRemovedMessages. The latter is inactive without a viewer. With a viewer it excludes direct DELETE actions for the legacy user and participant actors, including a class or morph alias. The actor must identify the user in the same conversation. An active membership subject to clear/delete timestamps or a pending recipient grants access. The author's participant relation has its own scopes. A parent reply retains its intentional visibility exception and trashed placeholder behavior.

Participant excludes exited rows and rows with a removal action. `withExited()` lifts only the first rule. Past-member and moderation screens intentionally include history and inspect actions. An exited user, a member removed by an administrator and a banned member have different eligibility. Explicitly unscoped paths include historical membership, deliberate deletion cleanup and expiration. They cannot supply authorization for a current viewer.

For 10,000 synthetic visible messages the count issued one statement, zero models and 4.6 ms of SQL. A test-only control suppressing the viewer filter took 0.34 ms. Both returned 10,000 in this diagnostic. There is no equivalent evidence for an unrestricted production query. The correlated action and identity probes keep their cardinality and the original scopes remain intact. [Feature plans](feature-plans.json) and [SQLite plans](execution-plans.json) detail the indexed lookups.

MessageVisibilityTest compares record keys, counts and ordering for personal deletes, actor representation, timestamp boundaries, requests, guest access, overlapping morph keys, prefixes and UUIDs. UnreadAgreementTest exercises read markers and clearing. LookupIndexTest remains unchanged.

[Phase 06 contents](README.md)
