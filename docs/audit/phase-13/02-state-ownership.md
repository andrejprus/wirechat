# 02 · State ownership: `Chats`

Line numbers are of `app/Livewire/Chats/Chats.php` unless a file is named. Owner classes follow `docs/audit/phase-08/02-state-ownership.md:98-104`. "Snapshot" means the value travels to the browser and back on every request.

## Public (snapshot)

| Property | Type | Attribute | Owner / mutation | Class |
|---|---|---|---|---|
| `search` :43 | untyped (`?string` after normalising) | `#[Session]`, key scoped by `searchSessionScope` | Browser `wire:model.live.debounce` (`header.blade.php:115`); `normalizeSearch` | Session, client-writable |
| `conversationIds` :51 | `array<int,int\|string>` | Locked | discovery append, `chatDeleted`, resets. Grows with each page, no upper bound | Page |
| `canLoadMore` :54 | `bool` | Locked | discovery, reset | Page |
| `selectedConversationId` :56 | untyped | none | route/query at mount; Alpine setter (`chats.blade.php:5`) | UI hint, client-writable; never used to load data |
| `pendingInviteToken` :59, `pendingInvitePanel` :62, `pendingConversationId` :66, `pendingConversationPanel` :69 | `?string`, id | Locked | `mount`/`consumeHandoffs`, once | Context |
| `cursorUpdatedAt` :73, `cursorCreatedAt` :76, `cursorId` :80 | `?string`, id | Locked | discovery, reset | Page |
| `createChatAction` :83 | `?bool` | Locked | host arg, `hydrate`, `initialize` (now ANDed with `Access::createChats`, :541) | Parent |
| `chatsSearch` :86 | `?bool` | Locked | host arg, `mount`, `hydrate` | Parent |
| `featureOverrides` :90 | `array<string,bool>` | Locked | `mount` | Parent |
| `redirectToHomeAction` :93 | `?bool` | Locked | host arg, `hydrate`, `initialize` | Parent |
| `heading` :96 | `?string` | Locked | host arg, `initialize` | Parent |
| `headerSignature` :102 | `?string` | Locked | `ChatsHeader` composer sets it, `wirechatViewData` clears it | Sync (render decision only) |
| `panel` (`HasPanel.php:18`) | `Panel\|string\|null` | Locked | `initializePanel` | Context |
| `wirechatViewer` (`HasPanel.php:21`) | `?string` | Locked | `bootHasPanel`; mismatch aborts 403 | Identity |
| `widget` (`Widget.php:16`) | `bool` | Locked | parent | Context |
| `class` (`InteractsWithUI.php:10`), `styles` (:16) | `string`, `array\|string\|null` | Locked | parent | Parent/UI |

Locked writes are tested for cursor, `canLoadMore`, handoffs and `featureOverrides` (`tests/Feature/ListStateTest.php:134-148`).

## Request-local (not in the snapshot)

| Property | Visibility | Meaning |
|---|---|---|
| `reloadDepth` :99 | protected | Page size of the next reload from the top. Consumed by discovery (:332-333) |
| `rootConversations` :105 | private | Collection a host `render()` passed, reused by the island body |
| `wirechatPanelHydrated` (`HasPanel.php:28`), `previousWirechatGuard`, `previousWirechatPanel` (:23-25) | protected/private | Request context restore |
| `liveAccessLost` (`ReceivesLiveUpdates.php:23`) | protected | Unused by `Chats` in the list path |

## Computed

| Name | Cache | Invalidation |
|---|---|---|
| `conversations` :270 | per request | `unset` in `loadMore` :415, `hardRefresh` :485, `chatDeleted` :507 |
| `auth` :237 | per request | none |
| `searchSessionScope` :184, `panel` (`HasPanel.php:159`) | none | n/a |

## Client state (Alpine, `chats.blade.php:2-65`)

`accessDenied`, `scrollTimer`, `inviteTimer`, `conversationTimer`, `loadingMore`; `selectedConversationId` is a getter/setter over `$wire`.
