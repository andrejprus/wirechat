# 01 · Method inventory: `Wirechat\Wirechat\Livewire\Chats\Chats`

Source: working tree on 2026-12-26, `app/Livewire/Chats/Chats.php` (sha1 `6772f0da51354a7cff84278d12f4f1676d61e5ba`, includes uncommitted changes). Nothing was executed; "tests" means they exist, not that they were run. `:N` alone is a line of `Chats.php`.

Test files: **C** `tests/Feature/ChatsTest.php`, **LS** `ListStateTest.php`, **SS** `ChatsSearchSessionTest.php`, **CR** `Rendering/ConversationResultsTest.php`, **LQ** `Database/ListQueryTest.php`.

## Lifecycle hooks and computed (not client-callable as actions)

| Method | Responsibility / callers | Reads → writes | SQL | Tests |
|---|---|---|---|---|
| `mount` :107 | Livewire. Auth, host overrides, search normalisation, selection from route/query, session handoffs, resets paging | panel, host args, session → `featureOverrides`, `chatsSearch`, `search`, `selectedConversationId`, `pending*`, paging fields | none directly | C:26, C:40; LS:118; SS |
| `hydrate` :158 | Livewire. Re-auth, restore overrides, drop search when disabled | `featureOverrides` → `chatsSearch`, `createChatAction`, `redirectToHomeAction`, `search`, paging | none | LS:25, LS:76, LS:92 |
| `updatedSelectedConversationId` :173 | Hook and `mount`. Shape check (string/int) | `selectedConversationId` | none | C:58 (indirect) |
| `updatedSearch` :419 | Hook. Normalise, reset to page 1, try island-only render | `search` → paging fields | via `refreshResults` | C:1721, C:1911; CR |
| `searchSessionScope` :185 | Computed (uncached). Session key: hash of panel, guard, morph class, key, widget | panel, guard, user | none beyond auth | SS; LS:44 |
| `auth` :238 | Computed. Current user | guard | auth lookup | `tests/Unit/AuthComputedTest.php` |
| `conversations` :271 | Computed. Initial discovery, membership recheck, unread, previews, ordering | `conversationIds` (may write paging fields) | see 03, steps 2-4 | C:888-1500; `Database/ListPreviewsTest.php`; LQ:109 |

## Public methods reachable from the browser

| Method | Responsibility / callers | Reads → writes | SQL | Tests |
|---|---|---|---|---|
| `loadMore` :408 | Scroll handler and button (`chats.blade.php:54-63`, `load-more-button.blade.php:3`) | `canLoadMore` → `conversationIds`, cursor | discovery + hydrate | C:1627, C:1655; LS:150; LQ:17; CR |
| `pendingMessageRequestsCount` :243 | `ChatsHeader` composer (`ChatsHeader.php:44`) | panel, user | one `count` with `whereHas('conversation')` :253-262 | C:85; CR:56 (`pending`) |
| `refreshLoadedChats` :474 | `#[On('refresh')]` (Chat, Group\Info); internal. Reload from top keeping depth | `conversationIds`, `reloadDepth` → paging | on next render | C:1880, C:1897; LS:162; LQ:17 |
| `hardRefresh` :483 | `#[On('hardRefresh')]`; search; hydrate. Reset to page 1 | → paging, `reloadDepth=0` | on next render | C:1692; LS:162 |
| `refreshChats` :495 | `#[On('refresh-chats')]` (`Group/Links/Send.php:191`, `notifications.blade.php:37`) | as `refreshLoadedChats` | on next render | C:1202-1260; LS:150 |
| `chatDeleted` :501 | `#[On('chat-deleted')]` (Chat, Info, Group\Info). Drops the id locally | `conversationIds` | on next render | C:1673; `Chat/InfoTest.php`, `Chat/Group/InfoTest.php` |
| `chatExited` :515 | `#[On('chat-exited')]` (Group\Info). Delegates | same | same | `Chat/Group/InfoTest.php:1036-1100` |
| `refreshComponent` :524 | Echo `NotifyParticipant` and `MessageRequestUpdated` (`getListeners`). Skips reload if `is_request`, but still renders | as `refreshLoadedChats` | on next render | `ChatsTest.php:1897` (non-request event only) |
| `getListeners` :209 | Livewire. Echo channel `{panel}.participant.{type}.{id}` | panel, user | none | `ComponentListenersTest.php:19` (event names) |
| `render` :594 | Livewire. `initialize()` then root view | all | computed + composers | most of the above |

## Protected and private

| Method | Responsibility / callers | Reads → writes | SQL | Tests |
|---|---|---|---|---|
| `consumeHandoffs` :142 | `mount` | session → `pending*` | session | LS:118 |
| `resolvePanelId` :199 | `mount`, `searchSessionScope` | `panel` | none | SS (panels) |
| `loadConversationIds` :326 | `conversations`, `loadMore`. Discovery and cursor | search, cursor, ids, depth → `conversationIds`, cursor, `canLoadMore` | 03 step 2 | C:1520-1750; LQ:17, :37; LS:150, :172 |
| `refreshResults` :429 | `loadMore`, `updatedSearch`. Render only the island when the request is one call, header is unchanged and every id is visible | `headerSignature`, computed | runs `conversations` and header values early | CR:21, :48, :56, :92 |
| `wirechatViewData` :446 | `ComponentViewData` on root render. Clears signature, keeps a host collection | → `headerSignature=null`, `rootConversations` | none | CR:84 |
| `conversationResults` :457 | Island body (`chats.blade.php:113`). `skipRender` for island-only | `rootConversations` or computed | computed | CR |
| `normalizeSearch` :466 | `mount`, `updatedSearch`. 100 chars or null | `search` | none | LS:67; SS:72 |
| `initialize` :533 | `render`, `refreshResults`. Header defaults and creation policy | → `heading`, `createChatAction`, `chatsSearch`, `redirectToHomeAction` | policy-dependent | LS:92, :103; C:558-880 |
| `applySearchConditions` :551 | `loadConversationIds` | search, panel attributes | 10 | C:1752-1860; LQ:70; `SearchCaseTest.php:40` |
| `columnExists` :587 | `ParticipantSearch` callback; host override point | column cache | schema listing only if not prefilled | LQ:87 covers `ParticipantSearch` without it |
| `liveScopes` :603, `liveConversationId` :608, `applyLiveState` :613 | Live updates: participant scopes `membership`, `join-request`, `details`; any conversation; full depth-preserving reload | paging | on next render | `LiveComponentsTest.php:250, :261, :283` |

## Inherited from traits

| Trait | Methods (file:line) | Notes |
|---|---|---|
| `HasPanel` | `wirechatGuard` :31, `bootHasPanel` :37, `exceptionHasPanel` :63, `dehydrateHasPanel` :73, `restoreWirechatContext` :78, `mountHasPanel` :95, `hydrateHasPanel` :105, `authorizePanelAccess` :118, `hasPanelAccess` :123, `initializePanel` :137, computed `panel` :160 | Panel, guard and access on every request. `initializePanel` is public; it refuses a panel change after hydration (:148) |
| `Widget` | `isWidget` :24, `callWidget` :39, `handleComponentTermination` :44, `navigateToChat` :68, `usesInternalWirechatNavigation` :81, `dispatchWidgetEvents` :89, `openChat` :109, `closeChat` :117, `resolveConversationId` :125 | `callWidget` blocks browser calls to the termination helper (`ClientCallSurfaceTest.php:17`, exercised on `Chat`) |
| `InteractsWithUI` | `getUiClass` :18, `getUiStyles` :23, `formatUiStyles` :31, `normalizeUiStyles` :50 | Shell class/style (C:536) |
| `ReceivesLiveUpdates` | `syncLiveState` :38, `noteAccessLostDuringLiveUpdate` :65, `liveUpdatesConfig` :73, `liveThrottleFactor` :125, `holdsLiveUpdatesWhileTyping` :131, `syncsAfterReconnect` :137, `reviewsJoinRequests` :146, `liveTypedProperties` :167, `closeAfterLiveAccessLoss` :172 | `syncLiveState` is the browser entry; unknown scopes are discarded |
| `InspectsRequest` | `requestIsSingleCall` :17, `requestCanRenderIsland` :31, `singleWirechatCall` :39, `wirechatRequestEntry` :50 | Decides island-only renders |
