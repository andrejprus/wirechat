# 23 · Livewire request boundaries

Initial mount, snapshot restoration, action execution, computed data, view composition and response serialization are included in the measured request as applicable. `QueryProbe` identifies Livewire SupportModels frames, application code and view composers. These are stack categories. Deferred model reads can run within an action or a composer. There is no separate per-hook clock or reliable attribution of every query to one serializing hook.

| Large workflow | Application | Restoration | Composer |
| --- | --- | --- | --- |
| chat list: open | 7 → 7 | 0 → 0 | 1 → 1 |
| chat list: refresh | 6 → 6 | 0 → 0 | 1 → 1 |
| chat list: search | 11 → 10 | 0 → 0 | 1 → 1 |
| chat list: load more | 10 → 9 | 0 → 0 | 1 → 1 |
| private chat: open | 13 → 7 | 0 → 0 | 2 → 2 |
| private chat: refresh | 5 → 2 | 5 → 4 | 4 → 6 |
| group chat: open | 18 → 9 | 0 → 0 | 1 → 5 |
| group chat: refresh | 11 → 4 | 5 → 4 | 1 → 5 |
| group chat: send message | 17 → 9 | 4 → 3 | 2 → 5 |
| group chat: load older | 22 → 7 | 5 → 4 | 1 → 5 |
| group chat, 40 messages: refresh | 11 → 4 | 12 → 11 | 1 → 5 |
| group chat: download attachment | 13 → 6 | 3 → 3 | 0 → 0 |
| group info: open | 6 → 6 | 0 → 0 | 0 → 0 |
| members: open | 6 → 6 | 0 → 0 | 0 → 0 |
| members: refresh | 3 → 3 | 2 → 2 | 0 → 0 |
| members: search | 7 → 7 | 1 → 1 | 0 → 0 |
| members: load more | 5 → 4 | 2 → 2 | 0 → 0 |
| past members: open | 10 → 9 | 0 → 0 | 0 → 0 |
| past members: refresh | 8 → 8 | 2 → 2 | 0 → 0 |
| add members, 5 selected: refresh | 5 → 5 | 6 → 6 | 0 → 0 |
| invite dialog (lobby): open | 12 → 8 | 0 → 0 | 0 → 0 |
| invite page: GET | 9 → 9 | 0 → 0 | 0 → 0 |

Livewire's model synthesizer restores identity. The component reuses the newly authorized full conversation on the same connection. `hydrateLoadedMessages` still normalizes all date groups. The built-in chat loads the display graph once on the final flat window for rendering. A host subclass may inspect relations in its own action, so it retains hydration-time loading. Renderless actions avoid unused graphs. Restored rows are still subject to the existing action and access checks.

| Workload | Before SQL / models | After SQL / models |
| --- | --- | --- |
| loaded messages refresh · 10 | 11 / 17 | 10 / 16 |
| loaded messages refresh · 40 | 11 / 47 | 10 / 46 |
| loaded messages refresh · 100 | 11 / 107 | 10 / 106 |
| loaded messages refresh · 250 | 11 / 257 | 10 / 256 |
| loaded messages refresh · 500 | 11 / 507 | 10 / 506 |
| days · 1 | 11 / 107 | 10 / 106 |
| days · 10 | 20 / 107 | 19 / 106 |
| days · 30 | 40 / 107 | 39 / 106 |
| days · 90 | 100 / 107 | 99 / 106 |

In the primary one-day series the SQL count stayed at ten. For 100 messages split into 1, 10, 30 and 90 groups, Livewire restored each populated date group separately. Relationship loading was already batched across dates. All 44 primary snapshot sizes were stable.

## Check after concurrent changes

The [subsequent measurement](integrated-checkout.json) recorded 10 statements and 106 models for every one of those four date distributions. A separate change to the shared checkout introduced MessageWindow, which sends IDs grouped by date and restores ordinary display collections after an authorized and scoped query. The 40-message mixed refresh issued 11 statements and retrieved 70 models on each dataset. One application query returned all 40 visible messages. The test in [QueryCountTest](../../../tests/Feature/QueryCountTest.php) compares one and five days and checks every message ID in order.

The large 40-message snapshot now occupied 1,986 bytes compared with 3,072 at the end of the primary run. List snapshots grew by 120 bytes, and members and group info by 84. This run includes concurrent changes to guards, Livewire serialization and schema. Its counts and sizes are reported separately. The [subsequent combined checkout](29-performance-comparison.md) kept the 40-message request at 11 statements and 70 models. Its large snapshot was 2,035 bytes by then.

[Phase 06 contents](README.md)
