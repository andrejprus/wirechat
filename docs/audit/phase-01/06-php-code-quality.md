# 06 — PHP code quality and responsibility maps

Baseline `b7e36f471ae90a238f90cfc2d9514b4a860e9d72`. **STATIC_ANALYSIS_ONLY** (reflection + reading); Pint/PHPStan results belong to the tooling report. Method sizes from `inventories/files.json`.

## Facts

| Signal | Value |
|---|---|
| `declare(strict_types=1)` in `src` | 0 files |
| PHPStan | level 5 + bleeding edge, `src/` only, 4 ignore patterns (`phpstan.neon`) |
| `auth()` calls inside models/scopes | `Conversation`, `Message`, `WithoutRemovedMessages` |
| `abort*()` inside domain code | 19 matching lines in `Conversation.php`; also `InteractsWithWirechat`, `Message` |
| dead code | `Panel/Concerns/HasSpaMode`, `HasBrandName`, `HasUnReadMessages`; empty `Panel::register()`; commented blocks (`Conversation.php:127-148`, `PanelRegistry`) |
| duplicated | searchable-column filter with `Schema::getColumnListing()` in `Chats.php:443`, `Members.php:199`, `Banned.php:123`, `PastMembers.php:131`; message announce in `Chat.php:1366-1408` and `InteractsWithWirechat.php:569-600` |

## Responsibility maps

### `Livewire/Chat/Chat.php` (2,144 lines; 40 public / 13 protected / 29 private; 33 public properties)

| Responsibility | Methods (start line) |
|---|---|
| live listeners, incoming events | `getListeners` 163, `appendNewMessage` 237, `removeDeletedMessage` 199, `handleMessageRequestUpdated` 1991, live-state hooks 2064-2125 |
| conversation actions | `deleteConversation` 321, `clearConversation` 342, `exitConversation` 382 |
| send pipeline (rate limit, idempotency, validation, uploads, transaction, events) | 407-761 (`persistSend` 603-739), `sendLike` 1411 |
| edit / delete / react / download | 762-1043 |
| message window and cursor pagination | 1045-1365, `jumpToMessage` 1462, `loadOlder/Newer` 1523-1619 |
| broadcasting | `dispatchMessageCreatedEvent` 1366, `broadcastMessageChange` 1074 |
| lifecycle / authorization | `mount` 1625, `initializeConversation` 1635, `initializeParticipants` 1677, `hydrate` 2034, `resyncConversation`, `restoreAccessibleConversation` 1911 |
| invite links in messages | `handleOpenChat` 1735, `extractInviteToken` 1803 |
| message requests | `syncMessageRequestState` 1852, `accept/dismissMessageRequest` 1938-1990 |

### `Livewire/Chats/Chats.php` (473)

Listeners 100; pending-request count 131; hydration of rows 158-217; ID cursor paging `loadConversationIds` 223-300; search query builder 388-441; refresh events 308-370.

### `Models/Conversation.php` (1,339; 56 public)

Relations 166-412; membership writes with locking 181-397; message-request lifecycle 413-705; list scopes 706-830; peer resolution 831-958; read/unread SQL 959-1168; disappearing messages 1169-1209; per-user delete/clear 1210-1275; type/role predicates 1276-1339; cascade cleanup in `booted` 93-149.

### `Models/Message.php` (651)

Encrypted body accessors 217-291; relations/predicates 292-416; delete semantics 417-492; group-invite link recognition 493-651 (route-pattern building, unrelated to persistence).

### `Models/Participant.php` (553)

Scopes/relations; exit 223-251; moderation state machine (remove/ban/block/lift) 254-464; past-membership reporting 465-507; deletion-expiry 508-534.

### `WirechatServiceProvider.php` (662)

Wiring (77-371) plus view rendering: `renderAssets` 404-542 (inline service-worker/Echo JavaScript in a heredoc) and `renderStyles` 547-661 (palette/CSS variables).

### `Traits/InteractsWithWirechat.php` (867)

Accessors 630-693; conversation creation with pair lock and SQLite handling 78-408; message requests 150-224, 411-439; group creation 440-489; send + broadcast 509-607; membership queries 610-867.

### `Services/WirechatService.php` (767, 345 of them comments)

Model/policy class resolution, table names, panel lookup, config accessors (several legacy, WC-ARCH-012). Long but flat; no split recommended.

## Extraction candidates (recommendations; keep every public signature)

Order = increasing risk. Rollback for each: one revertible commit, no schema or config change.

| # | Candidate | Public interface (proposed) | State / transaction / event ownership | Compatibility | Tests (existing reference files) and additions | Evidence |
|--:|---|---|---|---|---|---|
| 1 | `MessageAnnouncer` | `announce(Conversation $c, Message $m, string $panelId): void` | stateless; owns `MessageCreated`, request `NotifyParticipant`, `NotifyParticipants` dispatch and error logging; caller owns transaction and calls after commit | keep `protected Chat::dispatchMessageCreatedEvent()` and `broadcastSentMessage()` as delegates (subclass hooks) | ChatTest, NotifyParticipantTest; add parity test for request / group / self via both callers | two copies with different error handling (WC-PHP-002) |
| 2 | `AssetsRenderer` + Blade view for the script | `renderAssets()/renderStyles()` stay static on the provider and delegate | none | compiled views call the provider statics: must remain | add snapshot test of both directives first | 254 of 662 provider lines |
| 3 | `GroupInviteLinkRecognizer` | `tokenFrom(string $text, Panel $p): ?string`, `preview(Message $m)` | pure; no writes | keep `Message::isGroupInviteLink()`, `groupInvitePreview()`; reuse in `Chat::extractInviteToken()` | InviteFeatureTest; add URL-variant unit table | `Message.php:493-651`, `Chat.php:1803-1838` |
| 4 | `ConversationSearch` / `SearchableColumns` | `apply(Builder $q, Model $viewer, string $needle, array $fields): Builder` | pure query; one per-request column cache | `Chats::applySearchConditions()` delegates; `modifyConversationsQuery()` order unchanged | ChatsTest, MembersTest; assert SQL/result parity and query count | 4 duplicates |
| 5 | `SendMessage` action | `text(Conversation, Participant, string, ?Message $reply): Message`; `attachments(Conversation, Participant, StagedUpload[], ...): array` | action owns file staging, DB transaction, rollback file cleanup; component keeps rate limit, validation, retry lock, window state; announcer runs after commit | keep `sendMessageTo()`, `createMessage` model events and upload order (attachments before text) | ChatTest, AttachmentSendTest, FailOnExceptionTest; add nested-transaction rollback cleanup and failure-injection tests before moving | `Chat.php:603-739`, `InteractsWithWirechat.php:509-567` (non-transactional) |
| 6 | `StartConversation` / message-request lifecycle | behind existing `createConversationWith()`, `sendMessageRequestTo()`, `*MessageRequestFor()` | action owns pair lock and transaction; `LiveUpdates`/`MessageRequestUpdated` after commit | trait and model methods are public API: delegate only | ConversationTest, MessageRequestFirstContactTest, ChatableTest; add concurrency tests on SQLite | most delicate locking code; do late |
| 7 | message-window trait for `Chat` | `HasMessageWindow` with the current public method and property names | Livewire public state stays on the component | Livewire snapshot and published views depend on names: trait only, no object in state | ChatTest (pagination/jump) | ~350 lines; coordinate with the Livewire phases 08-12 |

Not recommended: splitting `Panel` (already one concern per trait) or `WirechatService`; introducing repositories over Eloquent.

## Strengths

- Typed signatures and docblocks are widespread; enums replace magic strings.
- `WriteTransaction`, pair locks and after-commit dispatch are explicit and commented with the reason.
- Presentation data moved out of Blade into view composers; business decisions for permissions go through `Access`.
