# 09. Database performance

Baseline `b7e36f4`. SQLite 3.45.2 in memory, PHP 8.6.0, foreign keys **on**, synthetic data. Raw numbers, emitted SQL and plans: `metrics/database.json` (no bindings recorded). Scripts: `evidence/` (`QueryAuditCase.php`, `QueryWorkflowsTest.php`, `GrowthTest.php`, `ScaleTest.php`, `IndexChoiceTest.php`, `ConsistencyProbesTest.php`); copy them to `tests/Audit/` of a disposable clone. Query counts are exact; times come from a heavily loaded machine and are noisy. MySQL and PostgreSQL: NOT_TESTED.

## Headline results (MEASURED)

1. Without planner statistics SQLite answers every correlated `actions` subquery through `wirechat_actions_type_index`. With 10 000 "delete for me" rows that belong to **other** conversations and 1 000 messages of history, opening the chat list took 8.1 s of SQL and opening a chat 6.3 s; with `ANALYZE`, or with an index on `(actionable_id, actionable_type, type)`, both took under 17 ms (WC-DB-001).
2. Chat open and chat list cost grows with the whole message history: an unused `count(*)` on chat open and `lastMessage` (`latestOfMany`) evaluate the visibility rules for every message (WC-DB-002).
3. Query counts per request are flat as record counts grow (no N+1 found in the listed screens); the per-record costs are in write paths and jobs (WC-DB-004 to 006).

## Query inventory (MEASURED)

Seed: 25 private chats, one group of 12 members, 45 messages (attachments, replies, reactions), 3 past members. "Row writes" excludes the zero-row lock statement; "outside tx" are writes at transaction level 0. Models = `eloquent.retrieved` events. No workflow raised a lazy-load violation except `job.deleteExpired` (120 x `Message.attachment`).

| workflow | queries | distinct shapes | row writes (outside tx) | transactions | models hydrated | most repeated shape |
|---|---|---|---|---|---|---|
| chats.initial | 11 | 10 | 0 (0) | 0 | 80 |  |
| chats.loadMore | 11 | 10 | 0 (0) | 0 | 150 |  |
| chats.refresh | 10 | 9 | 0 (0) | 0 | 69 |  |
| chats.notifyRefresh | 11 | 10 | 0 (0) | 0 | 80 |  |
| chats.search | 14 | 12 | 0 (0) | 0 | 82 |  |
| chat.open.private | 18 | 17 | 2 (2) | 0 | 13 |  |
| chat.open.group | 24 | 17 | 2 (2) | 0 | 45 | 3x select participants |
| chat.refresh | 18 | 11 | 0 (0) | 0 | 45 | 3x select participants |
| chat.recent | 32 | 14 | 0 (0) | 0 | 85 | 6x select participants |
| chat.older | 32 | 14 | 0 (0) | 0 | 82 | 6x select participants |
| chat.newer | 32 | 14 | 0 (0) | 0 | 96 | 6x select participants |
| chat.jump | 48 | 16 | 0 (0) | 0 | 110 | 10x select participants |
| send.text | 25 | 16 | 1 (0) | 1 | 47 | 3x select participants |
| send.5attachments | 55 | 17 | 10 (0) | 1 | 91 | 6x select participants |
| send.reply | 29 | 17 | 1 (0) | 1 | 50 | 3x select participants |
| react | 31 | 14 | 1 (1) | 0 | 56 | 5x select participants |
| unreact | 30 | 14 | 1 (1) | 0 | 57 | 5x select participants |
| edit | 28 | 14 | 1 (1) | 0 | 51 | 4x select participants |
| markRead | 2 | 2 | 1 (1) | 0 | 1 |  |
| unread.total | 1 | 1 | 0 (0) | 0 | 0 |  |
| unread.userHelper | 1 | 1 | 0 (0) | 0 | 0 |  |
| search.newChat | 1 | 1 | 0 (0) | 0 | 11 |  |
| search.members | 8 | 8 | 0 (0) | 0 | 8 |  |
| search.pastMembers | 14 | 12 | 0 (0) | 0 | 16 |  |
| search.banned | 12 | 10 | 0 (0) | 0 | 10 |  |
| search.addMembers | 11 | 9 | 0 (0) | 0 | 15 |  |
| create.private | 11 | 11 | 3 (0) | 2 | 1 |  |
| create.group | 70 | 14 | 8 (0) | 11 | 27 | 16x select conversations |
| members.add5 | 87 | 12 | 5 (0) | 11 | 33 | 18x select conversations |
| members.remove | 22 | 12 | 1 (0) | 1 | 32 | 4x select conversations |
| members.ban | 30 | 13 | 2 (0) | 2 | 37 | 5x select conversations |
| group.leave | 22 | 12 | 1 (0) | 1 | 48 | 4x select conversations |
| chat.clear | 11 | 9 | 1 (1) | 0 | 10 |  |
| chat.delete.oneSide | 17 | 13 | 2 (2) | 0 | 14 | 3x select participants |
| chat.delete.bothSides | 24 | 19 | 6 (3) | 1 | 15 | 3x select participants |
| message.deleteForMe | 25 | 20 | 1 (1) | 0 | 16 | 3x select conversations |
| message.deleteForEveryone | 29 | 18 | 2 (1) | 1 | 49 | 3x select conversations |
| broadcast.messageCreated | 28 | 17 | 0 (0) | 0 | 50 | 3x select conversations |
| broadcast.messageDeleted | 19 | 12 | 0 (0) | 0 | 46 | 3x select participants |
| broadcast.messageChanged | 28 | 12 | 0 (0) | 0 | 53 | 5x select participants |
| group.info | 6 | 6 | 0 (0) | 0 | 4 |  |
| chat.info | 3 | 3 | 0 (0) | 0 | 4 |  |
| members.open | 6 | 6 | 0 (0) | 0 | 25 |  |
| download.livewire | 17 | 9 | 0 (0) | 0 | 44 | 3x select participants |
| preview.attachmentRoute | 4 | 4 | 0 (0) | 0 | 3 |  |
| joinRequests.open | 11 | 11 | 0 (0) | 0 | 18 |  |
| joinRequests.approveAll | 205 | 20 | 20 (0) | 40 | 116 | 52x select conversations |
| invite.lobbyJoin | 29 | 16 | 3 (0) | 4 | 14 | 8x select conversations |
| messageRequest.send | 10 | 10 | 3 (0) | 2 | 0 |  |
| messageRequests.drawer | 5 | 5 | 0 (0) | 0 | 30 |  |
| job.notifyParticipants | 96 | 9 | 0 (0) | 0 | 70 | 22x select conversations |
| job.deleteConversation | 15 | 11 | 12 (0) | 2 | 6 | 5x delete attachments |
| job.deleteExpired | 397 | 7 | 245 (125) | 120 | 151 | 120x delete messages |

### Entry points, classes, transaction boundary, indexes, tests

| Workflow | Entry point | Main classes | Transaction boundary | Main indexes used | Existing tests |
|---|---|---|---|---|---|
| chat list, paging, refresh | `Chats::conversations()`, `loadConversationIds()`, `loadMore()` | Chats, Conversation, ConversationList | none (reads) | conversations(type), participants unique, messages conv_date, actions(type) | `ChatsTest`, `QueryCountTest` |
| open chat | `Chat::mount()` | Chat, ChatHeader, MessageList | none: `markAsRead()` and `last_active_at` updates | conv_date | `ChatTest` |
| recent / older / newer / jump | `loadLatestWindow()`, `loadOlder()`, `loadNewer()`, `jumpToMessage()` | Chat | none | conv_date (prefix `conversation_id` only, see below) | `ChatTest` |
| send text, attachments, reply | `sendMessage()` -> `persistSend()` | Chat, Message, Attachment | one transaction; files staged before, removed on failure; broadcast after commit; optional cache lock for retries | PK | `ChatTest`, `UploadsAndFormsTest` |
| react / unreact / edit | `reactToMessage()`, `updateMessage()` | Chat, MessageReaction | none; unique `(message_id, participant_id)` | reaction unique | `ChatTest` and feature tests |
| mark read, unread | `Conversation::markAsRead()`, `getTotalUnreadCountFor()` | Conversation | single update / single select | participants morph, conv_date | `tests/Unit/Models` |
| searches | see `24-search-architecture.md` | | none | none usable for `%x%` | `SearchCaseTest` |
| create private | `New\Chat::createConversation()` | InteractsWithWirechat | transaction with pair lock | participants unique | `NewChatTest`, `tests/Feature/Security/ConcurrentWritesTest.php` |
| create group | `New\Group::create()` | New\Group, `createGroup()` | outer transaction in the component only; the model API has none | | `NewGroupTest` |
| add / remove / ban / leave | `AddMembers::save()`, `Members::removeFromGroup()`, `Participant::exitConversation()` | Conversation, Participant | `WriteTransaction` per member, nested | participants unique, actions | `tests/Feature/Chat/Group` |
| clear / delete chat / delete messages | `clearConversation()`, `deleteFor()`, `deleteForMe()`, `deleteForEveryone()` | Conversation, Message | none around the sequence | | `ChatTest` |
| broadcast handling | `appendNewMessage()`, `removeDeletedMessage()`, `refreshChangedMessage()` | Chat | none | PK | `LiveUpdatesTest`, `ChatTest` |
| group info, members | `Group\Info`, `Members` mount | | none | participants unique | `tests/Feature/Info` |
| previews, download | `AttachmentController`, `Chat::download()` | InteractsWithAttachmentDownloads | none | attachments morph | `tests/Feature/Security` |
| join requests, invites | `Join\Requests::approveAll()`, `Lobby::proceed()` | Group, JoinRequest, Invite | one `WriteTransaction` per request | join_requests (joinable, status) | `tests/Feature/Chat/Group` |
| jobs | `NotifyParticipants`, `DeleteConversationJob`, `DeleteExpiredMessagesJob` | | only DeleteConversationJob wraps its work | | `tests/Unit/Jobs`, `tests/Feature/Queue` |

The "existing tests" column names where coverage lives; the suites were not re-run by this part of the audit (NOT_TESTED here).

### Repeated queries

- Loaded messages are stored per day in a Livewire property; each day collection is restored by its own query, so participants and users are selected again per day on every interaction (3x to 10x above; known, `docs/PERFORMANCE_REPORT.md`).
- `react`: 31 queries for one row written.
- Writers re-select the conversation by id repeatedly (`members.add5` 18x, `joinRequests.approveAll` 52x).
- `Message::deleted` and `Group::deleted` run `select exists(select * from attachments)`, which is true for any attachment (WC-ORM-002).

## Growth at 1 / 10 / 50 / 100 / 500 records (MEASURED)

`Model::preventLazyLoading` on; cells are **queries / models hydrated**. N means: chats (`chats.*` except manyMessages), messages (`chat.*`, `unread.total`, `manyMessages`, `job.delete*`), members (`members.*`, `group.info`, `job.notifyParticipants`), records of that kind otherwise.

| scenario (N = records) | N=1 | N=10 | N=50 | N=100 | N=500 |
|---|---|---|---|---|---|
| chats.initial | 11 / 15 | 11 / 80 | 11 / 80 | 11 / 80 | 11 / 80 |
| chats.search | 14 / 9 | 14 / 81 | 14 / 82 | 14 / 82 | 14 / 82 |
| chats.loadAll | 10 / 13 | 10 / 76 | 10 / 356 | 10 / 706 | 10 / 3506 |
| chats.initial.manyMessages | 11 / 15 | 11 / 15 | 11 / 15 | 11 / 15 | 11 / 15 |
| chat.open | 20 / 11 | 24 / 40 | 24 / 43 | 24 / 42 | 24 / 42 |
| chat.refresh.allLoaded | 14 / 11 | 18 / 40 | 18 / 114 | 18 / 191 | 20 / 811 |
| unread.total | 1 / 0 | 1 / 0 | 1 / 0 | 1 / 0 | 1 / 0 |
| members.open | 6 / 7 | 6 / 25 | 6 / 25 | 6 / 25 | 6 / 25 |
| members.search | 8 / 4 | 8 / 22 | 8 / 24 | 8 / 24 | 8 / 24 |
| group.info | 6 / 4 | 6 / 4 | 6 / 4 | 6 / 4 | 6 / 4 |
| pastMembers.open | 10 / 12 | 10 / 40 | 10 / 40 | 10 / 40 | 10 / 40 |
| banned.open | 9 / 9 | 9 / 45 | 9 / 205 | 9 / 405 | null |
| joinRequests.open | 12 / 6 | 11 / 18 | 11 / 18 | 11 / 18 | 11 / 18 |
| joinRequests.approveAll | 34 / 17 | 205 / 116 | 965 / 556 | 1916 / 1106 | 9524 / 5506 |
| messageRequests.drawer | 5 / 3 | 5 / 30 | 5 / 150 | 5 / 300 | 5 / 1500 |
| search.newChat | 1 / 1 | 1 / 10 | 1 / 50 | 1 / 100 | 1 / 500 |
| job.notifyParticipants | 16 / 10 | 88 / 64 | 409 / 304 | 810 / 604 | 4018 / 3004 |
| job.deleteConversation | 10 / 1 | 11 / 2 | 15 / 6 | 20 / 11 | 60 / 51 |
| job.deleteExpired | 5 / 2 | 34 / 12 | 162 / 56 | 322 / 111 | 1602 / 551 |

| Observation (MEASURED) | Numbers |
|---|---|
| Flat query count | chat list (11), search (14), members, group info, past members, join requests and message request lists (request tabs hydrate 3 models per request, unbounded) |
| `job.notifyParticipants` | about 8 queries per recipient: 4 018 queries for 500 |
| `joinRequests.approveAll` | about 19 queries and 4 transactions per request: 9 524 queries, 2 000 transactions for 500 |
| `job.deleteExpired` | about 3.2 queries per message, 1 lazy load each: 1 602 queries for 500 |
| `job.deleteConversation` | one query per attachment (10 to 60) |
| `banned.open` | 9 queries, but models 9 -> 405 at 100 (unpaginated). N=500: null (seeding 1 000 removed members did not finish in 15 minutes; test skipped) |
| `chats.loadAll` (all pages loaded, then one refresh) | 10 queries; models and HTML linear: 2.4 MB HTML, about 17 s (noisy) at 500 chats |
| `chat.refresh.allLoaded` | 20 queries at 500 loaded messages; 8.4 MB HTML |

## History and actions-table size (MEASURED)

10 private chats; `history` messages in one of them, all read; `other_delete_actions` rows in `actions` about unrelated messages. SQL time, median of 3.

| data | variant | chat list open, SQL ms | chat open, SQL ms | total unread, SQL ms |
|---|---|---|---|---|
| history=100,other_delete_actions=0 | baseline | 12.2 | 20.3 | 0.5 |
| history=100,other_delete_actions=0 | analyze | 28.1 | 3.1 | 0.5 |
| history=100,other_delete_actions=0 | actions(actionable_id,actionable_type,type) replaces actions(type) | 6.4 | 3.6 | 0.9 |
| history=1000,other_delete_actions=0 | baseline | 67.1 | 8.2 | 5.5 |
| history=1000,other_delete_actions=0 | analyze | 19.8 | 6.4 | 0.7 |
| history=1000,other_delete_actions=0 | actions(actionable_id,actionable_type,type) replaces actions(type) | 13.8 | 4.1 | 1 |
| history=10000,other_delete_actions=0 | baseline | 308.5 | 185.6 | 52.4 |
| history=10000,other_delete_actions=0 | analyze | 371 | 70.1 | 4.7 |
| history=10000,other_delete_actions=0 | actions(actionable_id,actionable_type,type) replaces actions(type) | 276.4 | 204.6 | 2.3 |
| history=100,other_delete_actions=10000 | baseline | 1185.6 | 1914.4 | 2.4 |
| history=100,other_delete_actions=10000 | analyze | 5.3 | 2.7 | 0.4 |
| history=100,other_delete_actions=10000 | actions(actionable_id,actionable_type,type) replaces actions(type) | 9.3 | 3.8 | 0.3 |
| history=1000,other_delete_actions=10000 | baseline | 8142.7 | 6295.8 | 0.5 |
| history=1000,other_delete_actions=10000 | analyze | 5 | 15.4 | 0.5 |
| history=1000,other_delete_actions=10000 | actions(actionable_id,actionable_type,type) replaces actions(type) | 4.6 | 16.5 | 8 |

## Query plans (MEASURED, `EXPLAIN QUERY PLAN`, no `ANALYZE`)

- Every correlated `actions` subquery: `SEARCH wirechat_actions USING INDEX wirechat_actions_type_index (type=?)`, not the `(actionable_id, actionable_type)` index.
- Message pages: `SEARCH ... wirechat_messages_conv_date_idx (conversation_id=?)`. The keyset condition is written as `created_at < ? or (created_at = ? and id < ?)`, so no range is applied to `created_at`; a page deep in history walks all newer rows first.
- Chat list ids: `MULTI-INDEX OR` over `conversations(type)` three times, then `USE TEMP B-TREE FOR ORDER BY`: every conversation row of each type is a candidate before the per-user `exists`. Cost grows with all conversations in the database, not only the user's (STATIC reading of the plan; not timed separately).
- Deleting a participant: `SCAN wirechat_messages` and `SCAN wirechat_message_reactions` (foreign key checks). 200 000 messages: 107 ms per participant row, 0.15 ms with a `participant_id` index.
- `select distinct participantable_type`: full covering-index scan (search).

## Index inventory

\* Number of distinct statement plans of the 53 workflows that name the index. Zero means "not seen in these workflows", not "unused in production".

| table | index | columns | unique | plan lines using it* |
|---|---|---|---|---|
| actions | `wirechat_actions_actionable_id_actionable_type_index` | actionable_id, actionable_type |  | 5 |
| actions | `wirechat_actions_actor_id_actor_type_index` | actor_id, actor_type |  | 1 |
| actions | `wirechat_actions_type_index` | type |  | 77 |
| attachments | `wirechat_attachments_attachable_id_attachable_type_index` | attachable_id, attachable_type |  | 4 |
| conversations | `wirechat_conversations_type_index` | type |  | 11 |
| groups | `wirechat_groups_conv_idx` | conversation_id |  | 3 |
| invites | `wirechat_invites_created_by_id_created_by_type_index` | created_by_id, created_by_type |  | 0 |
| invites | `wirechat_invites_expires_at_index` | expires_at |  | 0 |
| invites | `wirechat_invites_inviteable_id_inviteable_type_index` | inviteable_id, inviteable_type |  | 1 |
| invites | `wirechat_invites_is_primary_index` | is_primary |  | 0 |
| invites | `wirechat_invites_panel_id_index` | panel_id |  | 0 |
| invites | `wirechat_invites_revoked_at_index` | revoked_at |  | 0 |
| invites | `wirechat_invites_token_unique` | token | yes | 0 |
| join_requests | `wirechat_join_requests_invite_id_index` | invite_id |  | 0 |
| join_requests | `wirechat_join_requests_joinable_id_joinable_type_index` | joinable_id, joinable_type |  | 0 |
| join_requests | `wirechat_join_requests_joinable_id_joinable_type_status_index` | joinable_id, joinable_type, status |  | 11 |
| join_requests | `wirechat_join_requests_requester_id_requester_type_index` | requester_id, requester_type |  | 0 |
| join_requests | `wirechat_join_requests_reviewed_by_id_reviewed_by_type_index` | reviewed_by_id, reviewed_by_type |  | 0 |
| join_requests | `wirechat_join_requests_status_index` | status |  | 0 |
| message_reactions | `wirechat_reaction_msg_part_unique` | message_id, participant_id | yes | 6 |
| message_requests | `wirechat_message_requests_pair_index` | sender_id, sender_type, recipient_id, recipient_type |  | 1 |
| message_requests | `wirechat_message_requests_status_index` | status |  | 1 |
| message_requests | `wmr_conversation_status_idx` | conversation_id, status |  | 5 |
| message_requests | `wmr_recipient_status_idx` | recipient_id, recipient_type, status |  | 16 |
| message_requests | `wmr_reviewed_by_idx` | reviewed_by_id, reviewed_by_type |  | 0 |
| message_requests | `wmr_sender_status_idx` | sender_id, sender_type, status |  | 1 |
| messages | `wirechat_messages_conv_date_idx` | conversation_id, created_at, id |  | 14 |
| messages | `wirechat_messages_conversation_id_index` | conversation_id |  | 3 |
| messages | `wirechat_messages_reply_idx` | reply_id |  | 3 |
| participants | `conv_part_id_type_unique` | conversation_id, participantable_id, participantable_type | yes | 48 |
| participants | `wirechat_participants_conversation_cleared_at_index` | conversation_cleared_at |  | 0 |
| participants | `wirechat_participants_conversation_deleted_at_index` | conversation_deleted_at |  | 0 |
| participants | `wirechat_participants_conversation_read_at_index` | conversation_read_at |  | 0 |
| participants | `wirechat_participants_exited_at_index` | exited_at |  | 2 |
| participants | `wirechat_participants_morph_idx` | participantable_id, participantable_type |  | 3 |
| participants | `wirechat_participants_role_index` | role |  | 0 |
| settings | `wirechat_settings_owner_type_owner_id_index` | owner_type, owner_id |  | 0 |
| settings | `wirechat_settings_owner_type_owner_id_unique` | owner_type, owner_id | yes | 2 |

## Transactions, consistency, idempotency, concurrency

### Confirmed (reproduced, `evidence/ConsistencyProbesTest.php`)

| Behaviour | Finding |
|---|---|
| `createGroup()` called outside the Livewire component leaves a conversation and group with no participant when the last insert fails | WC-DB-007 |
| After deleting a conversation, `actions` rows of its messages and participants remain | WC-DB-008 |
| A message stored in the same second as a read is not counted unread; same for clear (hidden) | WC-DB-009 |
| `clearFor()` hides nothing newer than a still-set `conversation_deleted_at` (model API; opening the chat resets the marker and repairs the view) | WC-DB-012 |
| A test connection without `foreign_key_constraints` runs with `PRAGMA foreign_keys = 0` | WC-DB-010 |
| A deleted host user leaves participant rows; chat list and chat still render | strength |

### By code reading only (STATIC_ANALYSIS_ONLY)

- `Conversation::delete()` is not one transaction outside `DeleteConversationJob`: attachment deletion, the row delete and the `deleted` cleanup commit separately; attachment files are removed immediately, so a rollback keeps rows without files.
- `deleteForEveryone()` broadcasts `MessageDeleted` before it deletes the row.
- `deleteForMe()` has no unique constraint on actions; a repeated call adds another row.
- `NotifyParticipants` pages with `chunk()` (offset) ordered by the non-unique, changing `last_active_at`: a recipient can be skipped (WC-DB-011). The delivered-set guards only against repeats on retry.

### Already covered

Pair locking for new conversations, `WriteTransaction` for membership, invites and join requests, pending-message slot reservation, send retry lock. `tests/Feature/Security/ConcurrentWritesTest.php` covers stale-state ordering.

### NOT_TESTED

Real parallel writers on a file database (multiple processes), `SQLITE_BUSY` behaviour under the host's journal mode and busy timeout, MySQL/PostgreSQL locking.

## Proposed migration (documentation only; not applied to the repository)

| Priority | Change | Evidence | Note |
|---|---|---|---|
| 1 | `actions (actionable_id, actionable_type, type)` | plan switches to it even while `actions(type)` stays (`index-choice.json`); table above | the old two-column index becomes redundant |
| 2 | `messages (participant_id)`, `message_reactions (participant_id)` | 107 ms -> 0.15 ms | |
| 3 (after wider measurement) | drop `messages(conversation_id)`, `join_requests (joinable_id, joinable_type)`, duplicate `settings (owner_type, owner_id)`; review single-column `participants` timestamp and role indexes | prefix duplicates; zero plan lines | hosts may rely on names: ship separately |

Query changes for phase 06: remove or lazy `totalMessageCount`; add `created_at <= ?` / `>=` bounds to the keyset conditions; give `lastMessage` a cheaper "latest visible" query. Operators can already run `ANALYZE` (or `PRAGMA optimize`) as a mitigation (MEASURED in the table above).

## Strengths

- Query counts of chat list, chat open, members, group info and past members do not grow with records.
- Keyset pagination for messages and chats with a deterministic tie-breaker.
- Conversation list loads members only for private chats; unread is a subquery, not a per-row query.
- Send is transactional with file cleanup and after-commit broadcast.
- The existing guard `tests/Feature/QueryCountTest.php` (not re-run here) pins query counts.
