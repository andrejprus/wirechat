# Message lifecycle (baseline b7e36f4)

Code paths traced by reading; failure behaviour marked VERIFIED only where `evidence/D-livewire-defects.test.php` reproduces it. Paths are in `src/Livewire/Chat/Chat.php` unless named.

## Send from the composer

Input: `wire:model` `body` (deferred, via `$wire.entangle`), uploads in `media`/`files` (Livewire temporary uploads). Submit or Enter calls `$wire.sendMessage()` (`chat/partials/footer.blade.php`).

| # | Step | Writes / side effects | Failure |
|---|---|---|---|
| 1 | `sendMessage()` 423-441: auth, participant, private `canSendMessage`, `resolvePostingParticipant()` (1016-1026: membership, group send permission, policy), panel attachment flags | none | 401/403 |
| 2 | `sendWithRetryProtection()` 443-483: skipped inside an outer DB transaction or without a `LockProvider`; else lock `sendRetryKey` (sha256 of sendAttempt or component id, conversation, participant, reply, body, upload names) for 120 s, wait 10 s | cache lock | lock timeout 429; lock backend error: send unprotected |
| 3 | key already marked: `reloadLoadedWindow()`, `finishSend()`, no second write | - | - |
| 4 | `sendNewMessage()` 485-554: `rateLimit()` 60/min (hit before validation), validate body or files | rate counter; errors + warning toast for upload rules | 429 / validation |
| 5 | pending message request: `reservePendingSlots` for `attachments + (body?1:0)` | `message_requests` counter | toast, nothing sent |
| 6 | `persistSend()` 603-739 stage files: `disk->put` per upload, mime, meta | files | exception deletes staged files (`deleteFailedAttachments`), releases reserved slots |
| 7 | one transaction: one message per attachment (reply id on first), `attachment()->create`, then text message; `conversation->touch()` | rows in `messages`, `attachments`; `conversations.updated_at` | rollback + file cleanup (also for outer-transaction rollback) |
| 8 | after commit: `$cache->put(key, true, 600)` | cache | ignored |
| 9 | `MessageCreated` for attachment messages, then `pushMessage` all, then `MessageCreated` for the text (afterCommit if a transaction is still open) | queued broadcast, `NotifyParticipants` job | logged and swallowed |
| 10 | `finishSend()`: new `sendAttempt` uuid, `refresh` to Chats, reset inputs, `scroll-bottom`, clear reply | - | - |

`sendLike()` 1411-1459 is a second path: create (no transaction, no retry key), then `conversation->save()`, push, dispatch events. A double click sends two hearts.

Public PHP API `sendMessageTo()` (`InteractsWithWirechat.php:509-578`) is a third path: create, `last_active_at`, conversation timestamp, optional broadcast; no transaction; broadcast errors are swallowed without a log (569-598). `Links\Send::save()` adds a fourth copy of the broadcast/notify branch (WC-LW-016).

```mermaid
sequenceDiagram
  participant B as Browser
  participant C as Chat
  participant K as Cache
  participant DB
  participant Q as Queue
  B->>C: sendMessage()
  C->>C: resolvePostingParticipant()
  C->>K: lock(sendRetryKey())
  C->>C: sendNewMessage(): rateLimit, validate
  C->>DB: persistSend(): transaction (Message, touch)
  DB-->>K: afterCommit: put(key)
  C->>C: pushMessage()
  C->>Q: broadcast(MessageCreated)->toOthers()
  C->>Q: NotifyParticipants::dispatch
  C->>K: release
  C-->>B: HTML + scroll-bottom, refresh(Chats)
```

## Attachment

```mermaid
sequenceDiagram
  participant B as Browser
  participant L as Livewire upload endpoint
  participant C as Chat
  participant S as Disk
  participant DB
  B->>L: temporary upload (media / files)
  B->>C: sendMessage()
  C->>C: validate max, mimes
  C->>S: put(path) per file
  C->>DB: transaction: Message + Attachment
  alt failure
    C->>S: deleteFailedAttachments(paths)
  end
  C-->>B: bubble (hidden from a pending-request recipient)
```

Download: `downloadMessageAttachment` / `download` (`InteractsWithAttachmentDownloads.php`) re-check `viewChat` and pending-request hiding; 404 for both missing and forbidden.

## Delivery

`MessageCreated` (queued, 3 tries, backoff 2/5 s) goes to the conversation channel with ids only and is dropped silently once the message is older than 1 minute (`Events/MessageCreated.php` `broadcastWhen`). `NotifyParticipants` (queued) chunks participants by 50, ordered by `last_active_at`, and sends one `ShouldBroadcastNow` `NotifyParticipant` per recipient after `canNotify()` (WC-LW-010). No delivery receipt is stored; unread state derives from `participants.conversation_read_at`.

```mermaid
sequenceDiagram
  participant Q as Worker
  participant R as Recipient Chat
  participant L as Recipient Chats
  participant DB
  Q->>R: MessageCreated {id, conversation_id}
  R->>R: appendNewMessage(): restoreAccessibleConversation()
  R->>DB: messages()->find(id)
  R->>R: pushMessage() or wait if canLoadNewer
  R->>DB: markAsRead()
  R->>L: dispatch refresh
  Q->>L: NotifyParticipant -> refreshComponent()
```

Dedupe on the receiver: ids already in the window are ignored (251-256) and `pushMessage` checks again (1096). Not deduped: `appendLoadedMessages` in `loadNewer` (WC-LW-001). Lost events are recovered by `resyncConversation()` on reconnect/visibility, with the limits of WC-LW-004 and WC-LW-009.

## Edit, react, reply

| Action | Checks | Writes | Broadcast |
|---|---|---|---|
| `setReply` 283-305 | panel flag, membership, policy `reply` | none (state) | - |
| `updateMessage` 886-921 | edit flag, owner, posting rights, not attachment, rate limit, pending slot | `editBody()` (`meta` edited mark, encryption) | `MessageUpdated` toOthers |
| `reactToMessage` 926-951 | reactions flag, visible message, posting rights, emoji allow-list, rate limit | toggle/update; unique `(message_id, participant_id)` | `MessageReactionUpdated` toOthers |

Receivers: `refreshChangedMessage` 956-970 re-reads the row.

## Delete

| Path | Effect |
|---|---|
| `deleteForMe` 762-788 | removes from window **before** writing; `Message::deleteFor`: delete action for this participant; force delete when self chat or both private participants deleted it |
| `deleteForEveryone` 795-849 | remove from window, broadcast `MessageDeleted` (now, to everyone, **before** the delete, no transaction), then soft delete if it has a reply else force delete; model `deleted` hook removes attachment file and actions |
| Expiry | `DeleteExpiredMessagesJob` via `Console/Commands/DeleteExpiredMessage` force deletes per message |

Receivers: `removeDeletedMessage` 198-234 removes by id, but returns early when the message's author is the current user (WC-LW-003). Related: WC-LW-002, WC-LW-005, WC-LW-006, WC-LW-015.

## Strengths

Files staged outside and cleaned on rollback, including savepoints; idempotent retry of a lost response; ids-only broadcast payload on the conversation channel; per-action re-authorization; broadcast outages never fail a send.
