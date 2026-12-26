# 14 · Conversation discovery, preview and pagination

| Workload | Before SQL / models | After SQL / models |
| --- | --- | --- |
| small · chat list: open | 11 / 36 | 10 / 24 |
| small · chat list: refresh | 10 / 31 | 9 / 24 |
| small · chat list: search | 15 / 21 | 13 / 15 |
| small · chat list: load more | 10 / 31 | 9 / 24 |
| large · chat list: open | 8 / 53 | 8 / 42 |
| large · chat list: refresh | 7 / 42 | 7 / 42 |
| large · chat list: search | 12 / 53 | 11 / 42 |
| large · chat list: load more | 11 / 121 | 10 / 91 |

Discovery orders by `updated_at DESC, created_at DESC, id DESC`. The next predicate successively ties each leading column and compares the next. A single extra row supplies `canLoadMore`. The component deduplicates accumulated IDs, reloads the authorized visible models, and restores the requested order. A move to the top is handled by the refresh path. Every render rechecks `whereHasParticipant`. Search resets its cursor without losing account, widget or panel isolation.

Built-in discovery can return base records for the cursor alone. The extra `whereIn` comes from a scoped membership subquery, never a trusted list of IDs from a previous render. The type filter retains self, group and private dialogs, with a two-member condition only for private. The panel modifier receives the builder. Qualified added selections preserve projected expressions. Consumers need to keep one result per dialog and compatible leading sort keys for stable keyset paging. Arbitrary joins can still duplicate rows. There is no blanket DISTINCT or replacement of client order.

Previews use the latest visible date followed by the highest message ID. The intake code already used `ofMany` for the public relation and an indexed descending subquery for batch keys. Imports, equal timestamps, hidden and trashed messages, missing previews and overridden relations stay covered by LastMessageTest and ListPreviewsTest. Conversation UUIDs are not aggregated as message IDs. Complete direct members can satisfy the author relation, while groups require only their own sender and cover.

| Workload | Before SQL / models | After SQL / models |
| --- | --- | --- |
| conversations · 1 | 10 / 9 | 7 / 6 |
| conversations · 10 | 10 / 81 | 7 / 51 |
| conversations · 25 | 10 / 82 | 7 / 51 |
| conversations · 50 | 10 / 82 | 7 / 51 |
| conversations · 100 | 10 / 82 | 7 / 51 |
| conversations · 250 | 10 / 82 | 7 / 51 |
| conversations · 500 | 10 / 82 | 7 / 51 |
| conversations · 1000 | 10 / 82 | 7 / 51 |
| loaded conversations · 10 | 10 / 82 | 7 / 51 |
| loaded conversations · 20 | 10 / 162 | 7 / 101 |
| loaded conversations · 50 | 10 / 402 | 7 / 251 |
| loaded conversations · 100 | 10 / 802 | 7 / 501 |
| loaded conversations · 250 | 10 / 2002 | 7 / 1251 |
| loaded conversations · 500 | 10 / 4002 | 7 / 2501 |

The first series fixes the page size. The second grows the visible window on one synthetic roster. Rendering all 500 visible direct chats still creates 2,501 models. Phase 11 can change the visible window. The [sparse page experiment](26-query-plans.md) separately fixes the viewer at ten memberships.

[Phase 06 contents](README.md)
