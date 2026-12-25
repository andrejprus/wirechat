# 16. Realtime and broadcasting

Baseline `b7e36f4`. Status words as in the audit rules. Measurements: `evidence/E-probe-results.jsonl` (recording broadcaster, sync and database queue, SQLite, Testbench).

## Facts

### Channels (`routes/channels.php`, required at `src/WirechatServiceProvider.php:151`)

| Channel (private) | Authorization | Line |
|---|---|---|
| `{panel}.conversation.{conversationId}` | panel guards, `canAccessWirechatPanel`, conversation exists, `Access::viewChat` (members and the recipient of a pending request) | `routes/channels.php:43-67` |
| `{panel}.participant.{hex(morphClass)}.{id}` | panel guards, panel access, `$user->id == $id` and morph class | `routes/channels.php:70-92` |

One pair per registered panel; with no panel nothing is registered and a warning is logged. The `'middleware'` option passed at lines 66 and 91 is never read by the framework (`Broadcaster::retrieveUser` reads only `guards`; STATIC_ANALYSIS_ONLY).

### Events

`bytes` = `strlen(json_encode(payload))` including `socket` (MEASURED).

| Event | Origin | Write first | Send mode / queue | After commit | Channel | Payload | bytes |
|---|---|---|---|---|---|---|---|
| `MessageCreated` | `Chat.php:1366` (send, like), trait `broadcastSentMessage` (`InteractsWithWirechat.php:569`), `Links/Send.php:178` | message | `ShouldBroadcast`, panel `messagesQueue()` = `messages`, tries 3, backoff 2/5 | only in `Chat::persistSend` | conversation | message id, conversation id | 54 |
| `NotifyParticipant` | job `NotifyParticipants` (per recipient); direct in request for pending requests | message | `ShouldBroadcastNow` | inherits caller | participant | full `MessageResource` (body), redirect_url, is_request, notification prefs | 1.6-1.7 K (short body); see limits |
| `MessageUpdated` | `Chat::broadcastMessageChange` (`Chat.php:1074`) | edit | queued, `messages` | no | conversation | ids | 54 |
| `MessageReactionUpdated` | same | reaction | queued, `messages` | no | conversation | ids | 54 |
| `MessageDeleted` | `Chat.php:825` | **no: sent before the delete** | `ShouldBroadcastNow` | no | conversation | message, conversation, author participant id | 73 |
| `MessageRequestUpdated` | trait `:411-432` (pending/accepted), `Chat.php:1951,1977` | request | `ShouldBroadcastNow` | trait path yes | participant | conversation id, status, redirect_url | 100 |
| `ConversationStateChanged` | `LiveUpdates::flush` (`src/Support/LiveUpdates.php:126-156`) | model hooks | queued, `eventsQueue()`, `ShouldRescue` | yes | conversation | conversation id, scope names | 57 |
| `ParticipantStateChanged` | same, max 100 channels per event | model hooks | queued, `eventsQueue()`, `ShouldRescue` | yes | participant(s) | conversation id, scope names | 60 |

`broadcastWhen`: `MessageCreated` and `NotifyParticipant` publish only if the message is younger than 60 s; `NotifyParticipant` also repeats `canNotify()`.

Database-queue run (MEASURED): one group send pushes `MessageCreated` to `messages` (1334 B payload) and `NotifyParticipants` to `default` (1389 B). Nothing is published inside the request. A plain `queue:work` leaves `MessageCreated` waiting.

### Listeners, reload and UI effect

| Listener | Event | Server work | UI effect |
|---|---|---|---|
| `Chat::appendNewMessage` (`Chat.php:237`) | MessageCreated | dedupes by id, reloads the message, ignores own | appends, scrolls, marks read, refreshes chat list |
| `Chat::refreshChangedMessage` | MessageUpdated, MessageReactionUpdated (only if the panel enables them) | reloads message | replaces it |
| `Chat::removeDeletedMessage` (`Chat.php:199`) | MessageDeleted | looks up the author participant | removes; **skips render if the viewer is the author** |
| `Chat::handleMessageRequestUpdated` (`Chat.php:1991`) | MessageRequestUpdated | filters by conversation id | redirect or refresh |
| `Chats` (`Chats.php:100-121`) | NotifyParticipant, MessageRequestUpdated | reload of loaded chats | list |
| `Chats\Requests::getListeners` | same two | unsets computed lists | requests drawer |
| web push script (`WirechatServiceProvider.php:404-545`, only with `webPushNotifications()`) | NotifyParticipant | `Livewire.dispatch('refresh-chats'/'refresh-requests')` | refresh + browser notification |
| `<x-wirechat::live>` (`resources/views/components/live.blade.php`) | the two `*StateChanged` | `syncLiveState(scopes)`; access decided on the server | dialogs, header, list |

Reconnect (STATIC_ANALYSIS_ONLY; `ResyncConversationTest` covers the server side): the chat calls `resyncConversation()` on Echo reconnect, `online` and every `visibilitychange` to visible (`resources/views/livewire/chat/chat.blade.php:22-55`); live components re-read all their scopes after a reconnect (`live.blade.php:36-52`). There is no polling.

```mermaid
sequenceDiagram
  participant C as Chat (sender)
  participant DB
  participant Q as Queue
  participant R as Broadcaster
  participant P as Recipient page
  C->>DB: persistSend() transaction
  C->>Q: MessageCreated (messages), after commit
  C->>Q: NotifyParticipants (default)
  Q->>R: MessageCreated {ids}
  R->>P: Chat::appendNewMessage() reloads by id
  loop each participant except sender, chunk 50
    Q->>DB: canNotify(), MessageResource, settings (~9 queries)
    Q->>R: NotifyParticipant {full message}
    R->>P: Chats::refreshComponent()
  end
```

```mermaid
flowchart LR
  H[model hooks] --> L[LiveUpdates::conversation / participant]
  L -->|afterCommit + defer| F[LiveUpdates::flush]
  F --> CS[ConversationStateChanged]
  F --> PS[ParticipantStateChanged]
  CS --> W[x-wirechat::live]
  PS --> W
  W -->|throttle| S[syncLiveState]
```

### Behaviour findings (details in `fragments/E-findings.json`)

| Topic | Result | Status |
|---|---|---|
| Payload limit | Default Reverb (10,000 bytes) rejects `NotifyParticipant` for a 1200-character Cyrillic or 700-emoji body; 1700 ASCII passes. The Pusher client JSON-encodes the data and then the whole request body again (`Pusher::trigger`), so each `\uXXXX` escape gains a byte and the request is larger than the measured payload. Sizes at 1700 characters: ASCII 3282, Cyrillic 11782, emoji 21982 | MEASURED (WC-RT-001) |
| Author's open chat after a moderator deletes | The message stays on screen: the handler skips the render | VERIFIED (WC-RT-002) |
| `broadcasting(false)` | `MessageCreated` and `NotifyParticipant` are still published | VERIFIED (WC-RT-003) |
| Broadcaster down on accept | `BroadcastException` reaches the user; the request is already accepted | VERIFIED (WC-RT-004) |
| Delete ordering | Row still exists when `MessageDeleted` is published; if the delete then fails, peers have already removed it | VERIFIED ordering (WC-RT-005) |
| Sender's other tab | Own message is not appended until that tab becomes visible again; the job excludes the sender, so its list is not told either | VERIFIED for the chat (WC-RT-006) |
| Redundant refreshes | With web push, one `NotifyParticipant` triggers both the Echo listener and `refresh-chats`; the open chat also dispatches `refresh` on `MessageCreated` | STATIC_ANALYSIS_ONLY (WC-RT-007) |

Ordering: the two queues are independent, so `NotifyParticipant` can arrive before `MessageCreated` (observed in the database-queue run when `default` was worked first). Consumers reload by id, so this is harmless for data. Deduplication exists for appended messages (by id), job retries (cache key per job) and send retries; not for notifications across tabs, where the browser `tag` collapses them.

Fan-out: one job, then one synchronous publish per recipient (10/50/100 recipients: 101/462/913 queries, MEASURED; WC-QUEUE-001).

## Strengths
- Conversation-channel payloads carry only ids and scope names; a member removed after subscribing learns no content from them.
- Listeners reload through scoped queries and re-check access.
- State events are after-commit, coalesced per request, chunked to 100 channels and `ShouldRescue`; rolled-back changes are not announced (`tests/Feature/LiveUpdatesTest.php:95`).
- Recipient access is re-checked at publish time (`tests/Feature/NotificationPrivacyTest.php:25`).
- Live updates hold back while the user types and while the tab is hidden.

## Recommendations (not implemented)
- Phase 14: bound the `NotifyParticipant` payload (preview of N characters, respect `show_preview`), independent of script.
- Phase 14: publish `MessageDeleted` after the delete; let the handler compare with the deleter, not the author.
- Phase 15: define what `broadcasting(false)` means and apply it to message events, or document the narrower meaning.

Not tested: a browser with a live Echo connection, reconnect in a browser, multi-tab in a browser, Pusher/Ably.

Other-event sizes come from `evidence/E-other-events-probe.php.txt`.

## Existing tests run
On 2026-12-25 in a clone at the baseline: `BroadcastChannelsTest`, `LiveUpdatesTest`, `Security/`, `ImageThumbnailsTest`, `Queue/`, `Unit/Jobs`, `Unit/Events`, `NotificationPrivacyTest`, `Chat/AttachmentSendTest`, `Chat/SendRetryTest`, `Chat/ResyncConversationTest`, `Requests/AttachmentRequestTest`, `Upgrade/CacheAndSessionTest`: 331 passed, 872 assertions (SQLite in memory, one process). The same run backs the test references in documents 20-23 and 35.
