# 15 · Message history, replies and boundaries

| Workload | Before SQL / models | After SQL / models |
| --- | --- | --- |
| small · private chat: open | 15 / 20 | 9 / 16 |
| small · private chat: refresh | 14 / 18 | 12 / 17 |
| small · group chat: open | 19 / 37 | 14 / 33 |
| small · group chat: refresh | 17 / 37 | 13 / 31 |
| small · group chat: send message | 23 / 39 | 17 / 32 |
| small · group chat: load older | 28 / 69 | 16 / 45 |
| small · group chat, 40 messages: refresh | 24 / 87 | 20 / 70 |
| large · private chat: open | 15 / 20 | 9 / 16 |
| large · private chat: refresh | 14 / 18 | 12 / 17 |
| large · group chat: open | 19 / 37 | 14 / 33 |
| large · group chat: refresh | 17 / 37 | 13 / 31 |
| large · group chat: send message | 23 / 39 | 17 / 32 |
| large · group chat: load older | 28 / 69 | 16 / 45 |
| large · group chat, 40 messages: refresh | 24 / 87 | 20 / 70 |

`MessageHistory` begins at the scoped conversation relation. For the older side the range is `created_at <= t AND (created_at < t OR id < k)`. The newer side mirrors it and can include the anchor when reloading. The leading range gives the date index a starting point. Queries sort by date and ID, then normalize display order. A timestamp tie includes precisely the eligible keys.

Latest, jump and directional reads take one extra model per unknown boundary and drop it before loading authors and attachments. A short page proves exhaustion. Latest knows its newer boundary. Jumps measure both sides. Directional movement probes the opposite end because a message may arrive or disappear between calls. An empty window clears both flags. The older compatibility flag stays synchronized. Targeted actions and reloads keep their access checks.

The parent query keeps the existing trashed and viewer-scope exception. An ordinary message cannot become visible through that path. The current message and its parent copy can have the same ID. Concatenation preserves both instances so the batch can set relations on both. Only one parent level is requested. Missing parents and deleted placeholders retain their existing handling. Direct participant reuse is scoped to the current component request and the same conversation and connection.

| Workload | Before SQL / models | After SQL / models |
| --- | --- | --- |
| history actions · jump | 42 / 53 | 16 / 40 |
| history actions · newer | 28 / 46 | 15 / 39 |
| history actions · resync | 19 / 41 | 16 / 39 |
| loaded messages open · 10 | 15 / 17 | 13 / 18 |
| loaded messages open · 20 | 15 / 27 | 13 / 28 |
| loaded messages open · 40 | 15 / 47 | 13 / 48 |
| loaded messages open · 80 | 15 / 87 | 13 / 88 |
| loaded messages open · 160 | 15 / 167 | 13 / 168 |
| loaded messages open · 320 | 15 / 327 | 13 / 328 |
| loaded messages open · 500 | 15 / 507 | 13 / 507 |

After the recorded measurements, separate work in the shared checkout added `olderPage` and `newerPage`. We restricted the MySQL-specific path to MySqlConnection instances and verified the paged reads on [all four drivers](30-database-compatibility.md). The table shows the original comparison.

The extra row is visible in the simple one-day fixture. In the mixed benchmark, avoiding duplicate graphs more than offsets this. HistoryWindowTest checks ties, visible anchors, arrival and deletion between navigation calls, replies, shared parents and optional features. [Livewire restoration](23-livewire-database-access.md) is measured independently.

[Phase 06 contents](README.md)
