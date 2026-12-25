# 23. Queues and jobs

Baseline `b7e36f4`.

## Facts

| Unit | Dispatched by | Queue | Tries / backoff / timeout | Retry policy | Serialization |
|---|---|---|---|---|---|
| `Jobs\NotifyParticipants` | `Chat.php:1401`, trait, `Links/Send.php` | `eventsQueue()` (`default`) | 3 / 2,5 / 60 s, `FailOnTimeout` | fails early when permanent or past the 60 s window (`QueueFailure::failsNow`) | `SerializesModels`; conversation relations are reloaded (`group`; 6 queries, 873 B, MEASURED) |
| `Jobs\DeleteConversationJob` | `Chat/Group/Info.php:333` (5 s delay) | `eventsQueue()` | 3 / 10,60 | permanent fails at once | `#[WithoutRelations]` |
| `Jobs\DeleteExpiredMessagesJob` | `wirechat:delete-expired` | connection default | 3 / 60,300 / worker default | permanent fails at once | no state |
| `Jobs\BroadcastMessage` | no caller in `src` (public/legacy surface) | `messagesQueue()` | 3 / 5,15 | window-aware | models |
| `Events\MessageCreated`, `MessageUpdated`, `MessageReactionUpdated` | see document 16 | `messagesQueue()` (`messages`) | 3 / 2,5 | framework `BroadcastEvent`; `failed()` logs ids | `SerializesModels` |
| `ConversationStateChanged`, `ParticipantStateChanged` | `LiveUpdates::flush` | `eventsQueue()` | worker defaults | `ShouldRescue` | scalars |
| `Notifications\NewMessageNotification` | no caller in `src` | sent now unless subclassed | 3 / 10,60 | permanent fails | message model |

- Listeners: the package registers no queued listeners.
- After commit: only the two `*StateChanged` events declare `ShouldDispatchAfterCommit`. `Chat::persistSend` wraps message events in `afterCommit` (`Chat.php:603`, test `AttachmentSendTest.php:174`). `sendMessageTo(broadcast: true)` does not: inside a rolled-back caller transaction both jobs were already dispatched and no message remained (VERIFIED with `Queue::fake`; the effect on a real queue depends on `after_commit` of the connection).
- Sync versus real queue: on `sync` the fan-out runs inside the send request (same query and publish cost in the request); the retry window logic returns early for `SyncJob` (`QueueFailure::failsNow`).
- Workers: two queue names are in play (`messages`, `default`). `CHANGELOG.md:168` names the panel methods `messagesQueue()`/`eventsQueue()`; a search of `README.md`, `docs/`, `TASKS.md` and `CHANGELOG.md` found no worker command listing `messages` and no scheduler entry for `wirechat:delete-expired`.
- `public int $retry_after = 65` on `NotifyParticipants` is not a job option Laravel reads; in the framework queue code `retry_after` is read by the connectors from connection config. A unit test asserts the property value only.
- `NotifyParticipants` pages with `chunk(50)` ordered by `last_active_at` (`:108-109`), a mutable, nullable, non-unique column: concurrent activity can move a row between pages (skip or duplicate). STATIC_ANALYSIS_ONLY, MEDIUM. On retry, delivered ids are remembered in the cache for 120 s.
- `DeleteExpiredMessagesJob`: loads every conversation with a timer and, per conversation, all candidate messages with `get()`; age is filtered in PHP; no chunking, no overlap guard. The package does not schedule it and the README does not mention it; `Conversation::turnOnDisappearing()` (`:1181`) is the only switch. The command prints "Expired messages have been deleted successfully!" right after dispatching (`DeleteExpiredMessage.php:19-21`), even on an asynchronous queue.

```mermaid
flowchart TD
  S[Chat::sendMessage] --> M[[MessageCreated @messages]]
  S --> N[[NotifyParticipants @default]]
  N -->|per participant, ShouldBroadcastNow| NP[NotifyParticipant]
  G[Group Info::deleteGroup] --> D[[DeleteConversationJob +5s]]
  D -->|transaction| X[Conversation::delete]
  C[wirechat:delete-expired] --> E[[DeleteExpiredMessagesJob]]
```

## Measurements (NotifyParticipants, sync handle, recording broadcaster)

| Recipients | Publishes | Queries | ms (noisy) |
|---|---|---|---|
| 10 | 10 | 101 | 119 |
| 50 | 50 | 462 | 882 |
| 100 | 100 | 913 | 990 |

About 9 queries per recipient: `canNotify()` runs at `NotifyParticipants.php:117` before `broadcast()` and again in `broadcastWhen()`, and each payload reads the recipient's settings. Network round trips to a real broadcaster come on top (not measured). Under a 60 s job timeout and a 60 s freshness window, large groups can run out of both (threshold not measured).

## Strengths
- One shared failure classification with a time window that suits realtime work; failures log identifiers only (`tests/Feature/Queue/FailOnExceptionTest.php`).
- Retry does not notify the same participant twice (`FailOnExceptionTest.php:267`).
- Conversation deletion is one transaction and is retried (`:327`).

## Recommendations (not implemented)
- Phase 17: batch recipient checks and settings (`WirechatSettingsManager::forMany` already exists), split fan-out into chunk jobs, page by primary key.
- Phase 17: document queue names, workers and the scheduler entry; chunk the expiry job.
