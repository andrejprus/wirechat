# Livewire performance: static analysis (baseline b7e36f4)

STATIC_ANALYSIS_ONLY except rows marked VERIFIED (reproduced by `evidence/D-livewire-defects.test.php`, query counts on SQLite test database).

## Measurements

Timings, snapshot sizes and query baselines: see [29-performance-baseline.md](29-performance-baseline.md). Not measured here.

## `Chat` state

| Property | Type | Locked | Growth | Restored by |
|---|---|---|---|---|
| `loadedMessages` | Collection of day-keyed Eloquent collections | yes | unbounded (ids per message) | one query **per day group**, then `loadMissing` of relations |
| `conversation`, `authParticipant`, `receiverParticipant`, `receiver`, `replyMessage` | models | yes | constant | lazy proxy, one query each when touched; `Chat::hydrate()` also runs its own `find` |
| `media`, `files` | temporary uploads | no | `maxUploads` | upload synth |
| `body`, `editBody` | string | no | input | - |
| `olderCreatedAt`, `olderId`, `newerCreatedAt`, `newerId`, `anchorId`, `canLoad*` | scalars | **no** | constant | - |
| `conversationId`, `sendAttempt`, `editingMessageId`, `liveSignature`, `chunk`(10), `totalMessageCount`, `TYPE` | scalars | yes | constant | - |

Cursor and flag properties are client-writable; they only feed queries already scoped to the open conversation.

`EloquentCollectionSynth` restores with `newQueryForRestoration()` (no global scopes), so a restored window can still contain rows that a fresh query would exclude (soft-deleted, or deleted for this user in another tab) until the window is reloaded.

## Window methods (`src/Livewire/Chat/Chat.php`)

| Method | Lines | Query | Bounded? |
|---|---|---|---|
| `loadLatestWindow` | 1286-1303 | newest `chunk` | yes, replaces window |
| `loadOlder` (`loadMore` alias) | 1523-1562 | `(created_at,id) <` cursor, `chunk` | window grows |
| `loadNewer` | 1564-1605 | `>` cursor, `chunk` | window grows |
| `jumpToMessage` | 1461-1521 | anchor + `chunk` before and after | replaces window |
| `reloadLoadedWindow` | 1126-1155 | from the oldest loaded, `count + chunk` | **reloads the whole window** |
| `pushMessage` | 1094-1124 | none, or `loadLatestWindow` if `canLoadNewer` | grows; **appends without ordering** |
| `prependLoadedMessages` / `appendLoadedMessages` | 1169-1226 | none | merge by day label |
| `removeMessage` | 1341-1363 | 2x `exists` | finds group by label computed now |
| `setLoadedMessagesFromFlat` / `flattenLoadedMessages` | 1157-1167 | none | O(n) per call; `flatten` runs several times per action |
| `syncCursorsFromFlat` / `syncCanLoadFlags` | 1228-1284 | 2x `exists` | - |
| `hydrateLoadedMessages` | 1313-1321 | relations for all loaded rows, plus the per-day restores | O(window) on **every request** |

No window is ever trimmed. VERIFIED: 11 `loadOlder` calls keep all 120 messages (LW-008). VERIFIED: the same no-op request with 10 messages costs 12 queries when they are on one day and 21 when on 10 days (LW-007). VERIFIED: one mount runs 17 queries including a full `count(*)` whose result is never read (LW-012).

## Cost per request and what one new message refreshes

Every request on an open chat (typing does not send one; `body` is deferred): restore models, restore each day group, `loadMissing`, then full render of header, all loaded messages (one `encrypt()` per actionable message, `MessageList.php`) and footer. There are no islands.

One incoming message, recipient with list and chat open:

1. `Chat::appendNewMessage` request: access check, find, push, 2x `exists`, `markAsRead`, full chat render.
2. `Chat` dispatches `refresh` to `Chats`: list reload (`conversationIds` cleared, ids re-queried up to the loaded depth, models and unread subquery).
3. `NotifyParticipant` reaches `Chats` too (`Chats::refreshComponent`), which reloads the list **again** (WC-LW-013). Whether the two land in one browser round trip is timing dependent (NOT_TESTED).
4. `Requests` (if open) ignores non-request notifications.

Sender: `sendMessage` renders the chat and dispatches one `refresh` to `Chats`.

Tab focus / reconnect: `resyncConversation()` (`chat.blade.php:25-44`) reloads participants and the **whole** window, marks read and refreshes the list; `x-wirechat::live` also resumes pending scopes.

## `Chats` state

| Item | Behaviour |
|---|---|
| `conversationIds` | grows by 10 per `loadMore`, never trimmed |
| `conversations` (computed) | every render: `whereIn(ids)`, membership `whereHas`, unread subquery, `lastMessage` chain; participants only for non-groups (good) |
| `refresh` | re-runs the ordered id query with `take(loaded + 1)` and re-renders all rows (WC-LW-014) |
| search | `updatedSearch` resets to page 1; `Schema::getColumnListing` per searched table per request |
| cursors | `updated_at, created_at, id`, client-writable, scoped to own memberships |

## History and pagination edge cases

| Case | Behaviour | Status |
|---|---|---|
| Equal `created_at` | every cursor query tie-breaks on `id` | STATIC (strength) |
| Concurrent insert, events out of order | appended out of order; `canLoadNewer` becomes true; `loadNewer` duplicates a message | VERIFIED defect WC-LW-001 |
| Own delete of newest/oldest message | flags computed before the row is deleted, `canLoadNewer`/`canLoadOlder` stale | VERIFIED WC-LW-002 (newest) |
| Delete event for own message (admin delete) | ignored | VERIFIED WC-LW-003 |
| More than `chunk` missed messages | window catches up by `chunk`, all marked read | VERIFIED WC-LW-004 |
| Midnight with an open chat | server day labels ("Today") are relative and stored as group keys: delete misses the row; newer rows merge into an older group | VERIFIED WC-LW-005 |
| After `jumpToMessage` | `anchorId` persists and resync stops loading | VERIFIED WC-LW-009 |
| Soft-deleted parent of a reply | quote still shows the text; an existing test expects this (`ChatTest.php:4633`) | VERIFIED, product decision WC-LW-006 |
| Client time zone | headings and times are relocalized in the browser from ISO timestamps (`localize-times-js.blade.php`), DST-safe day arithmetic | STATIC (strength) |
| App time zone with DST (not UTC) | stored local times repeat for one hour; cursor order then relies on wall time | NOT_TESTED (hypothesis) |

## Recommendations (not implemented)

Key window groups by `Y-m-d` (label at render); insert by `(created_at,id)`; cap the window (drop from the far end and set the matching flag); store ids and re-query once; compute flags after deletes; refresh the list from one source per message; remove the unused count.
