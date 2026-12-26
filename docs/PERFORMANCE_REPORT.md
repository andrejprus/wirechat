# Performance report (2026-12-25)

> **26 December 2026 · Large conversations.** The [two-window study](history-scroll/study/README.md)
> compares indexed cursor queries, hydration, full and incremental Blade rendering
> and browser costs on histories up to one million messages. It includes a test-only
> Alpine viewport and measurements from long walks in both directions.

> **26 December 2026 · Long chat history.** The [scrolling benchmark](history-scroll/README.md)
> measures PHP memory, Blade rendering, server request duration and response size
> at seven depths up to 10,010 stored messages. It compares the growing history
> with a bounded window at the same cursor positions.

> **26 December 2026 update.** [Phase 06](audit/phase-06/README.md) contains the [per-operation results](audit/phase-06/29-performance-comparison.md) and [measured regression limits](audit/phase-06/28-query-budgets.md). Its isolated Testbench runs used a warm-up, a separate diagnostic pass and five timed iterations. The 44-scenario totals changed from 562 to 452 SQL statements and 1,452 to 1,190 retrieved models.
>
> The [membership retest](audit/phase-06/16-participants.md) covers subsequent group policy changes. A [later run with MessageWindow](audit/phase-06/23-livewire-database-access.md) measured 414 SQL statements and 1,190 models. Refreshing 100 messages needed 10 statements whether they spanned 1, 10, 30 or 90 days. Two [combined runs](audit/phase-06/integrated-checkout.json) that included later policy, list and rendering changes each used 410 statements, 1,190 models and 1,337 returned rows. The [final verification](audit/phase-06/34-final-verification.md) includes the four-driver cursor checks and the separate MariaDB outer-transaction limitation. The [Russian report](audit/phase-06/REPORT.ru.md) presents the SQL, model, timing and memory tables. The figures below describe the earlier run and its original measurement method.

Server-side measurements of the package's requests, before and after the changes of this pass.

## Method

`tests/Performance/MeasureTest.php` seeds an in-memory SQLite database (fixed Faker seed, frozen dates) and runs each request through Testbench and the Livewire test client. It is outside the Unit and Feature suites.

```bash
WIRECHAT_PERF_OUT=/tmp/perf.json vendor/bin/pest tests/Performance/MeasureTest.php
```

- PHP 8.6.0, one developer machine, 5 runs after one warm-up; the median is shown.
- **Queries**: SQL statements of the one measured request. **Models loaded**: Eloquent models retrieved from the database in it.
- **Response bytes**: rendered HTML for an opening request, the JSON body of the update for later ones, the page for the invite GET. Uncompressed. **Snapshot bytes**: the Livewire state the browser sends back.
- Queued jobs are faked. With the `sync` queue a send also runs the notification job in the request (the small dataset took 118 queries instead of 31 before these changes); that job was not changed.
- Times are a few milliseconds on an in-memory database with no network. Differences of about 1 ms are noise.

"Before" is `tests/Performance/baseline.json`, recorded on commit `a2c8c21` (the authorization fixes are already in it) with the script as committed in `1c96793`. "After" is `tests/Performance/after.json`, recorded on `f8bb48a`, index migration included. A later authorization change in the add-members dialog was re-measured: its queries, models and bytes are identical.

Datasets:

| | Private chats | Groups beside the main one | Members per side group | Main group members | Main group messages (4 a day) | Past members |
|---|---|---|---|---|---|---|
| small | 3 | 1 | 5 | 10 | 60 | 3 |
| large | 30 | 10 | 40 | 200 | 300 | 30 |

In the large dataset the first page of the chat list holds only groups, which is why its query count is lower than in the small one.

## Results

### Small dataset

| Scenario | Queries | Models loaded | Median ms | Response bytes | Snapshot bytes |
|---|---|---|---|---|---|
| chat list: open | 11 | 57 -> 36 | 8.2 -> 8.3 | 51549 | 936 |
| chat list: refresh | 10 | 52 -> 31 | 7 -> 7.1 | 39773 | 936 |
| chat list: search | 15 | 44 -> 21 | 6.8 -> 6.8 | 29733 | 938 |
| chat list: load more | 10 | 52 -> 31 | 7 -> 7.1 | 39777 | 936 |
| private chat: open | 15 | 20 | 9.8 -> 10.1 | 171590 | 2039 |
| private chat: refresh | 18 -> 12 | 25 -> 17 | 7.3 -> 7 | 152626 | 2039 |
| group chat: open | 20 -> 19 | 37 | 11.2 -> 11.5 | 191813 | 1907 |
| group chat: refresh | 25 -> 15 | 42 -> 36 | 9 -> 8.4 | 173821 | 1907 |
| group chat: send message | 31 -> 21 | 35 -> 33 | 12.4 -> 12 | 187077 | 1969 |
| group chat: load older | 29 -> 25 | 59 -> 58 | 14.7 -> 14.8 | 296624 | 2312 |
| group chat, 40 messages: refresh | 68 -> 22 | 139 -> 82 | 24.4 -> 20.7 | 526120 | 3251 |
| group chat: download attachment | 22 -> 13 | 31 -> 25 | 8.9 -> 2.7 | 160866 -> 3557 | 1783 |
| group info: open | 6 | 4 | 2.1 -> 2 | 19032 | 826 |
| members: open | 7 | 23 | 4.9 -> 4.9 | 69208 -> 68066 | 1654 -> 982 |
| members: refresh | 23 -> 5 | 22 | 5.5 -> 4.3 | 70298 -> 69480 | 1654 -> 982 |
| members: search | 9 | 4 | 2 -> 2.1 | 11907 -> 11908 | 958 -> 961 |
| members: load more | 23 -> 5 | 22 | 5.6 -> 4.4 | 70302 -> 69484 | 1654 -> 982 |
| past members: open | 10 | 14 | 2.2 -> 2.3 | 10856 -> 10589 | 1057 -> 910 |
| past members: refresh | 26 -> 10 | 19 -> 15 | 2.3 -> 2 | 10749 -> 10568 | 1057 -> 910 |
| add members, 5 selected: refresh | 11 | 10 | 1.9 -> 2 | 34616 | 2366 |
| invite dialog (lobby): open | 11 -> 12 | 26 -> 18 | 2.3 -> 2.3 | 14479 | 912 |
| invite page: GET | 8 -> 9 | 24 -> 14 | 1.7 -> 1.7 | 26829 | n/a |

### Large dataset

| Scenario | Queries | Models loaded | Median ms | Response bytes | Snapshot bytes |
|---|---|---|---|---|---|
| chat list: open | 11 -> 8 | 813 -> 53 | 17.8 -> 11 | 75559 | 956 |
| chat list: refresh | 10 -> 7 | 802 -> 42 | 16.1 -> 9.2 | 64800 | 956 |
| chat list: search | 15 -> 12 | 813 -> 53 | 17.5 -> 10.5 | 64808 | 962 |
| chat list: load more | 11 | 911 -> 121 | 24.9 -> 16.2 | 114871 | 986 |
| private chat: open | 15 | 20 | 10 -> 10.1 | 171590 | 2039 |
| private chat: refresh | 18 -> 12 | 25 -> 17 | 7.5 -> 7 | 152626 | 2039 |
| group chat: open | 20 -> 19 | 37 | 12.8 -> 12.1 | 191891 | 1929 |
| group chat: refresh | 25 -> 15 | 42 -> 36 | 9.1 -> 8.4 | 173891 | 1929 |
| group chat: send message | 31 -> 21 | 35 | 12.9 -> 11.8 | 188819 | 1986 |
| group chat: load older | 29 -> 25 | 59 -> 60 | 15.9 -> 14.8 | 296746 | 2344 |
| group chat, 40 messages: refresh | 68 -> 22 | 139 -> 82 | 24.6 -> 21 | 526243 | 3316 |
| group chat: download attachment | 22 -> 13 | 31 -> 27 | 9 -> 2.7 | 162604 -> 3574 | 1799 |
| group info: open | 6 | 4 | 2.2 -> 2.2 | 19041 | 829 |
| members: open | 7 | 23 | 5.6 -> 5.7 | 69685 -> 68543 | 1665 -> 993 |
| members: refresh | 23 -> 5 | 22 | 5.6 -> 4.3 | 70791 -> 69973 | 1665 -> 993 |
| members: search | 9 | 22 | 5.1 -> 5.1 | 72191 -> 71373 | 1671 -> 999 |
| members: load more | 26 -> 8 | 42 | 9.3 -> 8.1 | 137295 -> 135567 | 2455 -> 1033 |
| past members: open | 10 | 35 | 3.6 -> 3.7 | 28531 -> 27389 | 1614 -> 942 |
| past members: refresh | 75 -> 10 | 54 -> 36 | 5.7 -> 3.3 | 28846 -> 28028 | 1614 -> 942 |
| add members, 5 selected: refresh | 11 | 10 | 2 -> 2 | 34661 | 2385 |
| invite dialog (lobby): open | 11 -> 12 | 406 -> 18 | 6.5 -> 2.5 | 14486 | 914 |
| invite page: GET | 8 -> 9 | 404 -> 14 | 5.2 -> 1.9 | 26829 | n/a |

## What changed

| Effect | Change |
|---|---|
| Chat refresh with 40 messages: 68 -> 22 queries | Relations of all loaded messages are loaded once, not once per day |
| Replies to a message without text | The parent's attachment is eager loaded instead of an `exists` query each |
| Group chat requests | The header hands the loaded conversation to the group policy instead of querying it again |
| Members and past members: up to 75 -> 10 queries | Both lists are Eloquent collections, restored in one query |
| Chat list, large: 813 -> 53 models | Members of groups are no longer loaded |
| Join dialog and invite page, large: about 400 -> 14 to 18 models | Only the previewed members are loaded; this costs one extra query |
| Download: about 160 KB -> 3.5 KB | The download actions are `#[Renderless]` |

Query counts are guarded by `tests/Feature/QueryCountTest.php`.

## Indexes

Added by `2026_12_25_000002_add_wirechat_performance_indexes`. Each was checked with SQLite's `EXPLAIN QUERY PLAN` on the queries of the large dataset, plus `Message::hasReply()`:

| Index | Effect on the plan |
|---|---|
| `groups (conversation_id)` | Table scan of `groups` becomes an index search |
| participants `(participantable_id, participantable_type)` | The contact check of the add-members search (message requests on) searches by user instead of scanning |
| messages `(conversation_id, created_at, id)` | Used for message pages; the temporary sort for `ORDER BY` disappears |
| messages `(reply_id)` | `hasReply()` searches instead of scanning `messages` |

The timings above **do not show a gain from the indexes**: the datasets are too small. Their effect on large tables was not measured for this migration. MySQL and PostgreSQL were not tested.

### Lookup indexes (`2026_12_25_000003_add_wirechat_lookup_indexes`)

SQLite 3.45.2 in memory, no `ANALYZE`, 30 private chats, one of them with the history below, plus "delete for me" rows about other messages. SQL time of one request, median of 3, before -> after:

| Messages / unrelated actions | Chat list: open | Chat: open | Queries (list, chat) |
|---|---|---|---|
| 1 000 / 0 | no measurable difference (3 to 9 ms) | no measurable difference (2 to 7 ms) | 10, 17 (unchanged) |
| 1 000 / 10 000 | 4 180 -> 11.7 ms | 4 899 -> 17 ms | 10, 17 |
| 10 000 / 10 000 | 74 043 -> 35 ms | 86 347 -> 20 ms | 10, 17 |

- `actions (actionable_id, actionable_type, type)`: without it SQLite answers every "was this removed?" subquery through the index on `type` alone.
- `messages (participant_id)` and `message_reactions (participant_id)`: foreign key checks. Deleting a participant who wrote nothing, 200 000 messages in the table: 31.6 -> 0.11 ms.

Guarded by `tests/Feature/LookupIndexTest.php`.

## Not changed

- **Message list payload**: about 13 KB per message (526 KB for 40 messages). This is the rendered markup and remains the largest cost.
- **Loaded messages**: Livewire still runs one message query per loaded day, because `$loadedMessages` is public and grouped by day. Changing its shape would break published views and code that reads it.
- **Selected members** in the add and invite dialogs stay a plain collection of models: they can mix user model classes, which an Eloquent collection cannot store in Livewire.
- **`Chat::$totalMessageCount`** is counted on mount and not read by the package (one query). It is public, so published views may read it.
- **Search** still uses `LIKE '%term%'`, which no index helps.
- The chat list's queries for listing conversations were not restructured.

## Not measured

| Metric | Status |
|---|---|
| First Contentful Paint (FCP) | not measured |
| Largest Contentful Paint (LCP) | not measured |
| Interaction to Next Paint (INP) | not measured |
| Cumulative Layout Shift (CLS) | not measured |
| Time to First Byte over a network | not measured |
| JavaScript and CSS transfer size and execution time | not measured |
| Compressed (gzip or brotli) response size | not measured |
| Memory use | not measured |
| Behaviour under concurrent load | not measured |
| Broadcast and queue worker time | not measured |
| MySQL and PostgreSQL | not measured |

No browser was used in this pass.

## Re-measurement after the view refactor (2026-12-25)

Same script, PHP 8.6.0, same machine. "Before" is commit `78ef3eb` (run in a separate worktree), "after" is `022ceff`. The tables above are older and predate the accessibility and translation commits, so their byte counts are not comparable with these.

- **Queries and models loaded: identical in all 44 measurements.**
- **Response bytes:** unchanged within 0.4 %, except past members (about 1 % smaller) and add members with 5 selected (8.6 % smaller: 35,377 -> 32,329 small, 35,422 -> 32,374 large).
- **Median time:** differences are within 1 ms, which this setup cannot resolve. Add members went 2.0 -> 2.5 ms and past members (large) 3.7 -> 4.3 ms.

| Scenario (large) | Bytes before -> after | Median ms |
|---|---|---|
| chat list: open | 78235 -> 78191 | 11.2 -> 11.0 |
| group chat: open | 197340 -> 196934 | 12.5 -> 12.4 |
| group chat, 40 messages: refresh | 536229 -> 534613 | 22.4 -> 22.1 |
| group chat: send message | 194667 -> 194217 | 12.2 -> 12.3 |
| members: open | 77476 -> 77229 | 5.7 -> 5.7 |

Assets of the demo build (`npm run build`), bytes and `gzip -9`:

| File | Before | After |
|---|---|---|
| demo CSS | 96746, gzip 15592 (Vite: 15.87 kB) | 95229, gzip 15397 (Vite: 15.68 kB) |
| app JS | 92991 | 92991 (same file), gzip 25503 |

`dist/` is unchanged: `emoji/picker.js` 47983, `emoji/data.json` 441321 bytes plus fonts. Browser timings (FCP, LCP, INP, CLS) are still **not measured**. The figures were taken before the close-button fix, which changes only the text of `x-on:click` attributes.
