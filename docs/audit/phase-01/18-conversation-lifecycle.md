# Conversation lifecycle (baseline b7e36f4)

STATIC_ANALYSIS_ONLY unless a WC-LW id marked VERIFIED is cited.

## Creation

| Entry | Method | Notes |
|---|---|---|
| Private / self | `createConversationWith()` (`InteractsWithWirechat.php:78`) | permission + `canSendMessageTo`, pair lock, reuse existing, cool-down after a dismissed request |
| Message request | `sendMessageRequestTo()` (`:150`) | sender is the only participant; `message_requests` row |
| Group | `createGroup()` (`:440-485`) | conversation, group, cover, owner; **not** transactional on its own (WC-LW-011). `New\Group::create()` wraps it and `addParticipant` in one transaction |

```mermaid
stateDiagram-v2
  [*] --> Private: createConversationWith()
  [*] --> PendingRequest: sendMessageRequestTo()
  [*] --> Group: createGroup()
  PendingRequest --> Private: acceptMessageRequestFor()
  PendingRequest --> Deleted: dismissMessageRequestFor() (recipient not a participant)
  Private --> Hidden: deleteFor() by one side
  Hidden --> Private: newer activity (updated_at)
  Private --> Deleted: deleteFor() by both, or self chat
  Group --> Deleted: Group\Info::deleteGroup() then DeleteConversationJob (5 s delay)
```

`Conversation` model hooks (`Models/Conversation.php:92-130`): `deleting` removes message attachments (files); `deleted` removes participants, messages, actions and the group in a transaction.

## Listing

`Chats::loadConversationIds()` (`Chats.php:216-304`): membership, private only with two participants (pending requests are listed in `Requests`), without deleted and blank unless searching, panel query modifier, order `updated_at, created_at, id` descending, cursor on the same triple.

```mermaid
flowchart LR
  R[render] --> C{conversationIds empty?}
  C -- yes --> L[loadConversationIds: perPage+1] --> M[conversations: whereIn + unread]
  C -- no --> M
  S[scroll to bottom] --> LM[loadMore] --> L
  E[refresh / NotifyParticipant / live] --> RF[refreshLoadedChats: reloadDepth=count, hardRefresh] --> R
```

A conversation whose `updated_at` changes between two pages can move above the cursor; it appears after the next refresh. Duplicates are removed by `array_unique`.

## Opening and loading

```mermaid
sequenceDiagram
  participant C as Chat
  participant DB
  C->>C: mount(): initializePanel
  C->>DB: initializeConversation(): find, count(*), Access::viewChat
  C->>DB: initializeParticipants()
  C->>C: syncMessageRequestState()
  C->>DB: finalizeConversationState(): markAsRead, last_active_at
  C->>DB: loadLatestWindow(): newest chunk=10 + syncCanLoadFlags()
```

## Pagination

```mermaid
flowchart TD
  T["scrollTop <= 10"] --> O[loadOlderWithStableScroll: captureAnchor] --> LO[Chat::loadOlder] --> P[prependLoadedMessages] --> EV[older-loaded] --> RA[restoreAfterOlderLoaded]
  Bt[near bottom] --> N[loadNewerIfNeeded] --> LN[Chat::loadNewer] --> A[appendLoadedMessages]
  J[open-attachment] --> JM[jumpToMessage: before + anchor + after] --> SC[scroll-to-message]
  LN -->|canLoadNewer false| MR[markAsRead + refresh Chats]
```

Window behaviour and edge cases: [11-livewire-performance.md](11-livewire-performance.md).

## Read, unread, clear, delete, exit

| Operation | Writes | When |
|---|---|---|
| mark read | `participants.conversation_read_at` | mount, append while at the end, resync, reaching newest |
| clear | `conversation_cleared_at` | `clearConversation` (private/self) |
| delete for me | clear + `conversation_deleted_at`; reopening resets it when expired (`finalizeConversationState`) | `Chat::deleteConversation`, `Chat\Info::deleteChat` (same logic twice) |
| exit group | role participant + `exited_at` | `Chat::exitConversation`, `Group\Info::exitConversation` |
| delete group | owner only, no other non-owner members | `Group\Info::deleteGroup` |

Losing access while open: `hydrate()`/`restoreAccessibleConversation()` closes or redirects; dialogs close through `ReauthorizesDialog`.

## Message requests

`Chat::acceptMessageRequest` / `dismissMessageRequest` (1938-1989) call the locked model methods (`Conversation.php:537-606`), then `MessageRequestUpdated` to the sender; `Chat::handleMessageRequestUpdated` and `Requests` react.

## Strengths

Pair lock and reuse on creation; `WriteTransaction` (parent row lock, SQLite write reservation) for accept/dismiss/join; deterministic three-column cursor; groups do not load all participants for the list.

Related findings: WC-LW-004, 009, 011, 013, 014.
