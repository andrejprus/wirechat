# 03 · Current pipeline

Read from the working tree; nothing was traced or measured. `:N` is a line of `app/Livewire/Chats/Chats.php`.

```mermaid
flowchart TD
  T[mount / action / Echo / browser event] --> B[bootHasPanel: panel, guard, viewer, access]
  B --> M{mount or update}
  M -->|mount| MT[mount: overrides, search, selection, handoffs]
  M -->|update| H[hydrateHasPanel and hydrate: access, auth]
  MT --> A
  H --> A[action: loadMore, updatedSearch, refresh, chatDeleted]
  A --> R{refreshResults: one call, not subclass, header unchanged, all ids visible?}
  R -->|yes| I[renderIsland conversation-results, skipRender]
  R -->|no, or not loadMore/search| F[render, initialize, root view]
  F --> C
  I --> C[computed conversations]
  C --> D{conversationIds empty?}
  D -->|yes| Q[discovery: loadConversationIds]
  D -->|no| V
  Q --> V[recheck membership + unread + last message id]
  V --> P[group.cover, previews, participants]
  P --> L[ConversationList composer and Blade rows]
  F --> HD[ChatsHeader composer: pending count, create group policy]
```

## SQL steps

1. **Auth and panel**: user resolution on the panel guard (`HasPanel.php:50-59`).
2. **Discovery** (only when ids are empty, or `loadMore`), :326-405:
   - viewer membership: `id in (select conversation_id from participants ...)` (`Conversation.php:839-857`), with participant global scopes;
   - type filter; a private chat must have exactly 2 participants (:337-341, correlated count);
   - without search: `withoutDeleted` (`Conversation.php:915-935`) and `withoutBlanks` (:864-903, correlated `exists` on messages and their actions);
   - with search: `withDeleted` and the search group (see 10);
   - panel modifier (:349), then `updated_at, created_at, id` descending, cursor or `whereNotIn` (:360-375), `limit perPage+1`, where `perPage = max(10, reloadDepth)`.
3. **Hydrate** all loaded ids (:287-304): `whereIn(ids)` + `whereHasParticipant` + correlated unread subquery (`Conversation.php:1192-1222`, `Queries/UnreadMessages.php:62-93`) + correlated last-message id (`Conversation.php:429-453`). Sorted in PHP by position.
4. **Relations**: `group.cover` for groups (:306-308); `loadListPreviews` (`Conversation.php:473-492`): last messages by key, `participants.actions` for direct chats, sender participants, participantables. Host overrides of the models take the generic path (:478-484).
5. **Header** (root render, and again for the island signature): `pendingMessageRequestsCount` (:243-263), `Access::createGroups` (`ChatsHeader.php:39`), `Access::createChats` (:542).
6. **Rows**: `ConversationList.php:23-52`; `peerParticipant` uses the loaded collection (`InteractsWithWirechat.php:697-705`).

## Authorization by stage

| Stage | Applied | Not applied |
|---|---|---|
| boot/hydrate | panel registered, viewer unchanged, `Access::panel`, authenticated (`HasPanel.php:37-60`, `:105-113`; :160) | |
| discovery | membership, participant scopes, type, pair size, deleted/blank (or search), modifier | |
| every later render | membership only (:289) | modifier filters, `withoutDeleted`, `withoutBlanks`, type, pair size, search match |
| header | create chat/group policies | |
| open a row | destination component and route middleware authorize again | list ids and `selectedConversationId` grant nothing |

Stale rows that fail a discovery-only rule stay until a reload. Membership loss hides the row (`ListStateTest.php:172`, `ConversationResultsTest.php:77`) but its id stays in `conversationIds`.

## Triggers

| Trigger | Effect |
|---|---|
| Echo `NotifyParticipant` / `MessageRequestUpdated` (:228-232) | reload from top at current depth; `is_request` only re-renders (:526) |
| `refresh`, `refresh-chats`, `syncLiveState` | same reload |
| `chat-deleted`, `chat-exited` | id removed locally |
| `loadMore` | discovery appends one page; hydrate and render **all** loaded rows (also inside the island) |
| web push enabled | `notifications.blade.php:37` additionally dispatches `refresh-chats` for the same `NotifyParticipant` event (`WirechatServiceProvider.php:428-435`) |

## Costs and fallbacks (confirmed by code path, not measured)

- After a membership loss the stale id makes the count check at `Chats.php:439` fail, so each later `loadMore` renders the root until a reload resets the ids.
- `headerSignature` is set only by the header composer. When `chats.blade.php:103` omits the header it stays null and island-only renders never happen (:432).
- When `refreshResults` computes the signature (:438) and then falls back, the header values, including the pending-request count, are computed twice in one request.
- `loadMore` rehydrates and resends every loaded row. Refresh depth (:477-479) has no upper bound. `docs/audit/phase-06/14-conversation-list.md:37` reports 2,501 models for a 500-chat window (phase-06 figure, not re-measured).
- Do not propose an index on conversations `(updated_at, created_at, id)` without new evidence: phase-07 measured it as candidate C1 and rejected it (`docs/audit/phase-07/index-decisions.json:218`).
