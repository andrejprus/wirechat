# Performance measurements

Figures from three rounds. The newest is first. "After the fixes" was measured at `59a3c52`; everything from "Baseline" on was measured at `20c4713`.
PHP 8.6.0, Livewire 4.4.13, SQLite in memory, Testbench, Livewire test client.

## Stages 1 to 7 (`a3ae24a` -> `8ce1053`)

`vendor/bin/pest tests/Performance/MeasureTest.php`, run at both commits.

Query counts are the same in every scenario. Response bytes (large dataset):

| Scenario | Queries | Bytes before -> after | Why |
|---|---|---|---|
| chat list: open | 8 | 78,191 -> 80,335 | live listener |
| chat list: refresh | 7 | 65,198 -> 67,432 | live listener |
| private chat: open | 15 | 176,249 -> 176,342 | no listener in private chats |
| group chat: open | 19 | 196,731 -> 198,979 | live listener |
| group chat: send message | 21 | 177,526 -> 179,855 | live listener |
| group info: open | 6 | 19,405 -> 21,637 | live listener |
| members: open | 6 | 77,553 -> 81,774 | live listener, disabled-while-loading attributes |
| members: load more | 7 | 154,052 -> 160,879 | same |
| past members: open | 10 | 27,215 -> 29,367 | live listener |

The listener costs about 2.2 KB uncompressed per listening component.

One render with 10 and 20 messages, raw / gzip bytes (temporary script, attachments and editing on), before and after `fa5cd75` (message ids encrypted once):

| Messages | Before | After |
|---|---|---|
| 10 | 255,661 / 34,485 | 255,606 / 24,406 (gzip -29 %) |
| 20 | 413,026 / 44,715 | 412,916 / 25,406 (gzip -43 %) |

### In Chrome on the demo (Reverb, sync queue), response bytes of live requests

| Change made by another process | Requests | Response bytes |
|---|---|---|
| Member rejoined, chat open | chat only | 1,863 (no render) |
| Join request, chat open | chat only | 1,993 (banner event, no render) |
| Group renamed, chat open | chat | 101,245 |
| Member left, group info open | group info | 22,066 |
| Group renamed, 30 messages loaded | chat | 637,328 |
| Three renames within 0.3 s, chat and group info open | 2 requests, 991 ms apart | NOT MEASURED |
| Change while the tab was hidden (simulated) | none; 2 requests after return (chat and group info, chat list) | NOT MEASURED |

Demo nginx does not compress the update JSON (`encodedBodySize` = `decodedBodySize`, 188,756 bytes).

4b island prototype clicked in Chrome: `setReply` 153,699 bytes (fragment 145,751; footer not updated), react 155,225, start editing 156,598, `removeReply` 37,813 (about 188 KB without the island). Not adopted.

## After the fixes (`59a3c52`)

`vendor/bin/pest tests/Performance/MeasureTest.php`, large dataset. Rows whose query count differs from the baseline:

| Scenario | Queries before -> after |
|---|---|
| members: open | 7 -> 6 |
| members: search | 9 -> 8 |
| members: load more | 8 -> 7 |

Every other scenario of the script has the same query count. Response sizes differ by less than 1 %.

Query growth, measured with the default test panel (not the probe setup of the baseline, so compare the growth, not single figures):

| Scenario | 20c4713 | 59a3c52 |
|---|---|---|
| Members `loadMore`, clicks 1 to 6 | 8, 11, 14, 17, 20, 23 | 7 each |
| AddMembers search, 11 / 111 results | 52 / 452 | 12 / 12 |
| Send invite search, 11 / 111 | 41 / 341 | 10 / 10 |
| New group search, 11 / 111 | 13 / 113 | 3 / 3 |
| Banned, 20 banned: open / refresh | 9 / 25 | 10 / 9 |

`tests/Feature/QueryCountTest.php` keeps these from growing again. Response sizes still grow with the number of loaded rows.

## Baseline (`20c4713`)

- "Open" bytes are the rendered component HTML, not the full page. Later requests: JSON body of the update. All uncompressed.
- Snapshot: `strlen(json_encode(snapshot))`.
- Times come from one machine with no network; treat small differences as noise.
- Queued jobs are faked. Broadcasting does not reach a server.

## tests/Performance/MeasureTest.php (unchanged script)

### small: {"privateChats": 3, "groups": 1, "groupSize": 5, "mainMembers": 10, "messages": 60, "pastMembers": 3}

| Scenario | Queries | Models | Median ms | Response bytes | Snapshot bytes |
|---|---|---|---|---|---|
| chat list: open | 11 | 36 | 9.3 | 54181 | 936 |
| chat list: refresh | 10 | 31 | 8.2 | 40171 | 936 |
| chat list: search | 15 | 21 | 8.3 | 30139 | 938 |
| chat list: load more | 10 | 31 | 9.7 | 40175 | 936 |
| private chat: open | 15 | 20 | 16.1 | 176244 | 1964 |
| private chat: refresh | 12 | 17 | 15.7 | 155262 | 1964 |
| group chat: open | 19 | 37 | 25.2 | 196648 | 1835 |
| group chat: refresh | 15 | 36 | 24.5 | 176654 | 1835 |
| group chat: send message | 21 | 33 | 46.1 | 175756 | 1876 |
| group chat: load older | 25 | 58 | 68.4 | 286773 | 2157 |
| group chat, 40 messages: refresh | 22 | 82 | 54.5 | 533913 | 2959 |
| group chat: download attachment | 13 | 25 | 5.7 | 3468 | 1694 |
| group info: open | 6 | 4 | 3.7 | 19406 | 826 |
| members: open | 7 | 23 | 9.1 | 76742 | 982 |
| members: refresh | 5 | 22 | 7.5 | 78311 | 982 |
| members: search | 9 | 4 | 4.2 | 12925 | 961 |
| members: load more | 5 | 22 | 8.1 | 78315 | 982 |
| past members: open | 10 | 14 | 4.4 | 10583 | 910 |
| past members: refresh | 10 | 15 | 3.9 | 10575 | 910 |
| add members, 5 selected: refresh | 11 | 10 | 4.3 | 32329 | 2366 |
| invite dialog (lobby): open | 12 | 18 | 3.5 | 14770 | 912 |
| invite page: GET | 9 | 14 | 2.7 | 28244 | n/a |

### large: {"privateChats": 30, "groups": 10, "groupSize": 40, "mainMembers": 200, "messages": 300, "pastMembers": 30}

| Scenario | Queries | Models | Median ms | Response bytes | Snapshot bytes |
|---|---|---|---|---|---|
| chat list: open | 8 | 53 | 18.8 | 78191 | 956 |
| chat list: refresh | 7 | 42 | 16.2 | 65198 | 956 |
| chat list: search | 12 | 53 | 18.8 | 65206 | 962 |
| chat list: load more | 11 | 121 | 28.3 | 115229 | 986 |
| private chat: open | 15 | 20 | 18.6 | 176244 | 1964 |
| private chat: refresh | 12 | 17 | 13.4 | 155262 | 1964 |
| group chat: open | 19 | 37 | 22 | 196709 | 1851 |
| group chat: refresh | 15 | 36 | 15.8 | 176713 | 1851 |
| group chat: send message | 21 | 35 | 24.6 | 177483 | 1888 |
| group chat: load older | 25 | 60 | 37.1 | 286863 | 2178 |
| group chat, 40 messages: refresh | 22 | 82 | 50.8 | 533991 | 3000 |
| group chat: download attachment | 13 | 27 | 6.6 | 3480 | 1705 |
| group info: open | 6 | 4 | 5.2 | 19415 | 829 |
| members: open | 7 | 23 | 11.8 | 77229 | 993 |
| members: refresh | 5 | 22 | 8.9 | 78814 | 993 |
| members: search | 9 | 22 | 10.2 | 80455 | 999 |
| members: load more | 8 | 42 | 14.6 | 153368 | 1033 |
| past members: open | 10 | 35 | 7.4 | 27215 | 942 |
| past members: refresh | 10 | 36 | 7.3 | 27867 | 942 |
| add members, 5 selected: refresh | 11 | 10 | 4.6 | 32374 | 2385 |
| invite dialog (lobby): open | 12 | 18 | 4.7 | 14783 | 914 |
| invite page: GET | 9 | 14 | 3.7 | 28246 | n/a |

## Requested scenarios (large dataset)

| Scenario | Queries | Response bytes | Snapshot bytes |
|---|---|---|---|
| Open chat list | 8 | 78,191 | 956 |
| Open group chat | 19 | 196,709 | 1,851 |
| Send (group) | 21 | 177,483 | 1,888 |
| Refresh (group, 10 messages) | 15 | 176,713 | 1,851 |
| Load older | 25 | 286,863 | 2,178 |
| Open group info | 6 | 19,415 | 829 |

## Probes (one-off scripts, not kept in the repository)

Large dataset with attachments, invitations, emoji picker, reactions and message editing on. These features add markup and queries, so the figures are higher than above.

### Every small chat action re-sends the whole chat

| Action | 10 messages: queries / bytes | 40 messages: queries / bytes |
|---|---|---|
| `$refresh` | 16 / 227,085 | 25 / 731,743 |
| `removeReply`, `resetAttachmentErrors`, `cancelEditingMessage` | 16 / 227,089 | 25 / 731,747 |
| `setReply` | 20 / 228,466 | 29 / 733,124 |
| `reactToMessage` | 29 / 228,659 | 35 / 730,177 |
| `startEditingMessage` | 22 / 230,036 | 27 / 731,554 |
| commit of `body` | 18 / 228,656 | 23 / 730,174 |
| `MessageCreated` for an already loaded message (early return) | 20 / 228,659 | 25 / 730,177 |
| `MessageCreated` for another conversation (early return) | 18 / 228,659 | 23 / 730,177 |
| upload of one image | 31 / 224,142 | 41 / 725,660 |

One query per loaded day group is added on every request (16 -> 25).

Composition of one 10-message render (238,512 bytes, separate run): 78,569 bytes are redundant whitespace (runs of 2+ characters), 21,601 inline SVG, 18,400 in 92 `encrypt()` payloads; gzip level 6 gives 34,503 bytes.

Chat snapshot (1,865 bytes): `loadedMessages` 530, memo 420, every other property under 80.

### Lists and dialogs

| Scenario | Queries | Response bytes | Snapshot bytes |
|---|---|---|---|
| Members `loadMore`, click 1 / 2 / 3 / 4 / 5 / 6 | 8 / 11 / 14 / 17 / 20 / 23 | 153,359 / 227,909 / 302,459 / 377,009 / 451,559 / 526,109 | 1,033 to 1,233 |
| AddMembers search, 11 / 111 results | 52 / **452** | 48,811 / 411,554 | 3,392 / 25,068 |
| Send invite search, 11 / 111 | 41 / **341** | 53,674 / 502,696 | 2,600 / 17,666 |
| New group search, 11 / 111 | 13 / **113** | 64,186 / 540,888 | 2,603 / 19,779 |
| New chat search, 11 / 111 | 1 / 1 | 33,587 / 307,409 | 2,224 / 17,290 |
| Banned, 20 banned: open / refresh | 9 / **25** | 56,943 / 58,762 | 945 |
| Chat list on `NotifyParticipant` (normal / request) | 8 / 7 | 64,404 / 64,404 | 956 |
| Group info: rename / set description | 18 / 11 | 19,835 / 19,794 | 826 |
| Chat drawer: group info, then members, add, permissions | 7, 8, 10, 6 | 23,923 / 83,344 / 15,198 / 22,178 | 1,161 / 1,726 / 2,290 / 2,748 |

The test panel's user search applies no result limit, and the package adds none.

### Island prototype (message list wrapped in `@island(name: 'messages')` in the copy, then reverted)

| Request | Without island | With island, not re-rendered | With island re-rendered |
|---|---|---|---|
| `$refresh` / `removeReply`, 10 messages | 227,089 | 36,297 | 220,912 |
| same, 40 messages | 731,747 | 37,839 | NOT MEASURED |
| `loadOlder`, 10 -> 20 messages | NOT MEASURED with these features (286,863 without them) | 36,735 (list not updated) | 388,303 |

Query counts do not drop: hydration and header queries dominate. `@island(..., always: <expression>)` was run with `true` (renders) and a false expression (skips).

## Behaviour checks run (at `20c4713`; the fixed ones are listed in PROGRESS.md)

- `dismissAdmin` on a plain participant: role became `admin`.
- Group info after a member joined, then `refreshGroupInfo`: shows 1 member, database has 2.
- Chat list: 30 ids after two "load more", 10 after a `refresh` event.
- `handleComponentTermination('https://example.invalid/x')` from the client: the response redirects there.
- `mount` and `hydrateLoadedMessages` from the client: refused by Livewire.
- Lobby: client updates of `conversation`, `group`, `invite` left the models unchanged; `isMember` was accepted (recomputed by `proceed()`).
- Chat drawer accepts `panel: 'no-such-panel'` and keeps it in the entry's arguments.

## Tagged memoized cache: measured, not used (2026-12-25)

`Cache::memo()->tags()` (Laravel 13.33) was considered for values read more than once in a request. Queries with identical SQL and bindings were counted on a demo-like data set (group of nine, eight private chats):

| Request | Queries | Repeats | What repeats |
|---|---|---|---|
| Chat list page | 11 | 0 | |
| Chat page | 30 | 5 | membership checks, the conversation and participant row, one user list loaded by two components |
| Send a message (sync queue) | 103 | 48 | 16 are `NotifyParticipant` reading the conversation twice per recipient to authorize; the rest are model reloads and membership checks |
| Chat list refresh | 11 | 1 | one user list |
| Group info | 7 | 0 | |

Not adopted:

- The repeats are authorization reads or models. A cached copy must not decide access after a write, and a queue job checks each recipient fresh on purpose.
- The memo reads through the application's cache store, so a value lives beyond the request and would need invalidation on every write, including bulk queries.
- Tags need a store that has them. `database` and `file` (the usual defaults) do not. Note: `Cache::memo()->supportsTags()` answers `true` for them, because the memo store has a `tags()` method, and `tags()` then throws. Guard with `Cache::store()->supportsTags()`.

## NOT MEASURED

At `20c4713`: anything in a browser (FCP, LCP, INP, CLS, morph time, scroll behaviour, island morphing, Echo delivery, number of HTTP requests per interaction), compressed update responses (only one gzip figure above), memory, concurrency, queue worker and broadcast time, MySQL, PostgreSQL, full-page route GET, widget shell, the chat list with message requests on, the private-chat info drawer, Links, ListLinks, Create, Show, Join requests, Permissions, Settings dialogs.
