# 20 · Reaction rendering and writes

| Workload | Before SQL / models | After SQL / models |
| --- | --- | --- |
| reactions · 0 | 16 / 17 | 14 / 17 |
| reactions · 1 | 18 / 29 | 15 / 28 |
| reactions · 5 | 18 / 77 | 15 / 76 |
| reactions · 10 | 18 / 137 | 15 / 136 |
| reactions · 25 | 18 / 317 | 15 / 316 |

The fixture contains ten messages. MessageList groups the loaded collection by emoji, checks the authenticated participant ID and exposes participant names for the tooltip. A summary consisting only of counts would lose those names and per-user state. The history batch shares account resolution across reaction participants, visible authors and reply authors, grouped by the participant model class. The reaction relation itself remains scoped to current messages.

With the feature disabled, the graph omits `reactions` entirely. A host without the optional table therefore keeps its existing path. On a populated panel the query count stays at 15 through 25 reactions per message. Models still grow with the number displayed. A separate detail view would require a product change.

The unique pair `reaction_msg_part_unique` supports message lookup and prevents duplicate actor/message pairs. `reactions_participant_idx` supports reverse lookup. [Feature plans](feature-plans.json) verify both. Reaction writes, removal, UUID conversation tests and authorization retain the existing model lifecycle. The normal suite includes a measured reaction render budget of 17 statements and 29 models on its own smaller fixture.

[Phase 06 contents](README.md)
