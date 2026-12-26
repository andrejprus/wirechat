# Livewire component audit

Audited at commit `20c4713`; items marked **Fixed** or "now" were updated after `59a3c52` (see PROGRESS.md). Other text describes the audited commit. Livewire 4.4.13. 28 concrete components and 2 abstract bases. Paths are under `app/Livewire` and `resources/views/livewire`; tests under `tests/`.

Numbers are in PERFORMANCE.md, events in DEPENDENCIES.md. "Lk" = `#[Locked]`. "Re-render" says whether an action needs one. "Snap" = measured snapshot bytes. Tests listed are files that import the class; this does not show which methods they cover.

## Registered names

Primary names are in each section. Legacy aliases (public, keep): `wirechat.chat.group.add-members` (AddMembers), `.group.members` (Members), `.group.past-members`, `.group.banned-members`, `.group.link.list`, `.group.invite-link` (Links\Links), `.group.link.create`, `.group.create-invite-link` (Links\Create), `.group.link.show`, `.group.invite-link-details` (Links\Show), `.group.link.send`, `.group.send-invite-link` (Links\Send).

| Component | Name | Class (app/Livewire) | View (resources/views/livewire) |
|---|---|---|---|
| Past | wirechat.chat.group.members.past | Chat/Group/Members/PastMembers | chat/group/members/past |
| Banned | wirechat.chat.group.members.banned | Chat/Group/Members/Banned | chat/group/members/banned |
| Lobby | wirechat.chat.group.join.lobby | Chat/Group/Join/Lobby | chat/group/join/lobby |
| Join requests | wirechat.chat.group.join.requests | Chat/Group/Join/Requests | chat/group/join/requests |
| Links | wirechat.chat.group.links.links | Chat/Group/Links/Links | chat/group/links/links |
| ListLinks | wirechat.chat.group.links.list | Chat/Group/Links/ListLinks | chat/group/links/list |
| Create | wirechat.chat.group.links.create | Chat/Group/Links/Create | chat/group/links/create |
| Show | wirechat.chat.group.links.show | Chat/Group/Links/Show | chat/group/links/show |
| Send | wirechat.chat.group.links.send | Chat/Group/Links/Send | chat/group/links/send |
| New chat / group | wirechat.new.chat / .new.group | New/Chat, New/Group | new/chat, new/group |
| Settings | wirechat.chats.settings[.notifications, .security-privacy] | Chats/Settings/* | chats/settings/* |

## Measured queries per component (large dataset at `20c4713`; see PERFORMANCE.md for later figures)

| Component | Queries |
|---|---|
| Chat | open 19, refresh 15, send 21, older 25 |
| Chats | open 8, refresh 7, search 12, more 11 |
| Group Info | open 6, rename 18 |
| Members | now (`59a3c52`): open 6, refresh 5, load more 7 on every page |
| PastMembers | open 10, refresh 10 |
| Banned (20 rows) | now (`59a3c52`): open 10, refresh 9 |
| AddMembers | refresh 11 (5 selected); now (`59a3c52`): search 12 |
| Send | now (`59a3c52`): search 10 |
| New Chat / New Group | search 1 / now (`59a3c52`) 3 |
| Lobby | open 12 |
| Drawer (opening an entry) | 6 to 10, including the child |
| ChatsDrawer, Modal, Widget, Pages (2), Chat Info, Permissions, Join Requests, Links, ListLinks, Create, Show, Requests, Settings (3) | NOT MEASURED |

## Shared traits (apply to every component that uses them)

- `HasPanel`: `panel` (Panel|string, Lk, ~6 B); `initializePanel()` public, refuses a different panel after hydration; `panel()` `#[Computed(cache: false)]`; re-authorizes panel access on hydrate.
- `Widget`: `widget` (bool, Lk). Public `openChat`, `closeChat`, `navigateToChat`, `handleComponentTermination`, `isWidget`. **Problem**: `handleComponentTermination($redirect, $events)` is callable from the browser and redirects to any URL (verified). It only affects the caller's own tab, so low severity.
- `InteractsWithUI`: `class`, `styles` (Lk).
- `ModalComponent` (abstract): `forceClose`, `skipModals`, `destroySkipped` (unlocked; affect only the client's own dialogs); public close helpers; `HandlesWirechatActionErrors` turns HTTP errors into toasts for classes under `Chat\Group\`.
- `ReauthorizesDialog`: repeats the access check on every later request.
- `SettingsPage` (abstract): mount requires auth and `panel()->hasSettings()`.

## Chat: `wirechat.chat`, Chat/Chat.php, chat/chat.blade.php + partials
Purpose: conversation screen. Parents: Pages\Chat, demo page, Wirechat widget. Children: chat.drawer (full page only). Uses WithFileUploads, WithPagination.

| Property | Type | Lk | Note |
|---|---|---|---|
| conversation | model | yes | restored by query |
| conversationId, TYPE, receiver | mixed | yes | TYPE unused in package |
| body | string | no | entangled in footer |
| sendAttempt | ?string | yes | retry key |
| loadedMessages | Collection of EloquentCollections by day | yes | 530 B at 10 messages; one query per day group on each request |
| chunk, paginate_var | int | chunk only | paginate_var unused |
| canLoadMore/Older/Newer, older*/newer*, anchorId | bool/?string/?int | no | cursors are client-writable but queries stay inside the conversation |
| totalMessageCount | int | yes | never read by the package |
| media, files | array | no | uploads |
| authParticipant, receiverParticipant | model | yes | |
| replyMessage | ?Message | yes | |
| canRespondToMessageRequest | bool | yes | |
| hasPendingOutgoingMessageRequest, editingMessageId, editBody | | editingMessageId yes | |

Snap 1.8 to 3.1 KB.

| Action | Authorization | Validation | Re-render |
|---|---|---|---|
| sendMessage, sendLike | auth, participant, canSendMessage, fresh posting participant, panel attachment flags, rate limit, pending-request slots | body and files rules | yes |
| setReply, removeReply | panel flag, membership, Access::message / none | id decrypt | footer only |
| startEditingMessage, cancelEditingMessage, updateMessage | resolveEditableMessage / none | editBody | list |
| reactToMessage | membership, panel flag, emoji allow-list, rate limit | yes | one message |
| deleteForMe, deleteForEveryone | panel flag, message in conversation, Access::message | | list |
| download, downloadMessageAttachment | auth + conversation access | | `#[Renderless]` |
| clearConversation, deleteConversation, exitConversation, accept/dismissMessageRequest | auth + type/role checks | | redirect or close |
| loadOlder, loadNewer, loadLatestWindow, loadMore, loadMessages, jumpToMessage, resyncConversation | canStillRead / viewChat | | yes |
| appendNewMessage, removeDeletedMessage, refreshChangedMessage, handleMessageRequestUpdated | conversation id match, access | event payload | **not on early returns** |
| handleOpenChat | auth, rate limit, decrypt, panel | token regex | no |
| canPostMessages, canSendMessage, resetAttachmentErrors, finalizeConversationState | own user only / none | | finalizeConversationState is public and writes read state without an access check of its own |

Listens: see DEPENDENCIES. Queries: open 19, refresh 15, send 21, older 25 (large). Directives: wire:click/submit/model/confirm/loading/target/key/ignore/navigate, `@teleport`, `@script`, `@assets`, `$wire.entangle('body')` (JS API, supported; not the removed `@entangle`).
Tests: ChatTest, Chat/*, Security/*, QueryCountTest, ViewTest, HostOverrideTest and others.
Problems:
1. Any action re-sends the whole chat: 227 KB at 10 messages, 732 KB at 40.
2. Early-returning event handlers still render everything.
3. Every render calls `encrypt()` for each action of each message; the ciphertext differs each time, so morph rewrites those attributes on every row (browser cost not measured).
4. `placeholder()` is unused (nothing loads it lazily); it matters only if a host mounts `lazy`.
5. `WithPagination` adds `paginators` to the snapshot and nothing pages with it.
6. Send button and reaction buttons: reactions have no loading guard, a double click toggles twice.

## Chats: `wirechat.chats`, Chats/Chats.php, chats/chats.blade.php
Parents: pages, widget. Child: chats.drawer. Properties: search; conversationIds (Lk array, 10 per page); canLoadMore, cursorUpdatedAt/CreatedAt/Id, selectedConversationId (unlocked); pendingInvite*/pendingConversation* (unlocked, from session); createChatAction, chatsSearch, redirectToHomeAction, heading (Lk). `conversations` `#[Computed]`. Snap ~956.
Actions: loadMore (re-render yes); hardRefresh, refreshChats, chatDeleted, chatExited (yes); refreshComponent; pendingMessageRequestsCount. Query scope `whereHasParticipant` authorizes every render; mount requires auth.
Queries 7 to 12. Directives: wire:model.live.debounce, wire:loading(.delay.long), wire:navigate, wire:navigate:scroll, wire:key, wire:ignore (heading).
Tests: ChatsTest, QueryCountTest, IndexTest and others.
Problems:
1. **Fixed** (`8cf2c56`). A `refresh`, `refresh-chats` or incoming notification collapsed the list to the first 10. It now reloads as many as were loaded (`refreshLoadedChats()`); a new search and `hardRefresh` still start over.
2. With web push on, one notification reaches the list twice (Echo listener and `refresh-chats` from the assets script). Browser; from code.
3. Row `wire:key` includes last message id and unread state, so a changed row is replaced, not morphed.
4. `render()` mutates state (`initialize()`); an island-only request would not run it.

## ChatsDrawer: `wirechat.chats.drawer`, Chats/ChatsDrawer.php, chats/drawer.blade.php
activeDrawerComponent (unlocked string), drawerComponents (Lk array). openChatListDrawer (ModalComponent subclass check), destroyChatListDrawer, resetState; public helpers resolveComponentProps, getPublicPropertyTypes. Re-render yes. No queries of its own.
Tests: ChatsDrawerTest, ModalTest, Security/AccessControlTest.
Problem: **Fixed** (`be14d2d`): the `panel` argument was passed on unchecked; the modal and both drawers now use `Concerns/ChecksPanelArgument` (the widget passes no browser arguments on to its children). Remaining: repeated code in Drawer, Modal and widget.

## Drawer: `wirechat.chat.drawer`, Chat/Drawer.php, chat/drawer.blade.php
Same shape as ChatsDrawer. Each entry stores the arguments twice (`attributes`, marked deprecated, and `arguments`). Snap 1,161 with one entry, 2,748 with four. The unchecked `panel` argument is **fixed** (`be14d2d`). Tests: ChatDrawerTest, ModalTest, AccessControlTest.

## Modal: `wirechat.modal`, Modals/Modal.php, modals/modal.blade.php
activeComponent, components (Lk). openWirechatModal (class check, panel check), destroyWirechatModal, resetState. Tests: ModalTest, Security/ModalPanelTest. No problem found beyond the duplication.

## Wirechat widget: `wirechat`, Widgets/Wirechat.php, widgets/wire-chat.blade.php
activeWirechatWidgetComponent, selectedConversationId (unlocked); widgetComponents, chatsClass, chatsStyles, chatClass, chatStyles (Lk). openChatWidget (conversation authorized by the child's mount), closeChatWidget, destroyChatWidget, resetState. No panel access renders an empty div. Children: chats, chat, drawer. Uses `x-on:close-chat.stop.window`, `x-on:keydown.escape.stop.window`. Tests: WireChatTest, AccessControlTest.
Problem: `openChatWidget` for a forbidden conversation errors in the child during the widget request. Not measured.

## Pages\Chats / Pages\Chat: `wirechat.pages.index` / `.view`, pages/*.blade.php
Full-page shells; `#[Title('Chats')]` (literal, not translated); layout from panel. Pages\Chat: conversation (Lk), mount checks auth and viewChat. No actions. Tests: IndexTest (Chats); no test imports Pages\Chat.

## Chat\Info: `wirechat.chat.info`, chat/info.blade.php
conversation (Lk). deleteChat (auth, panel flag, membership, type). Receiver queried each render. ReauthorizesDialog. Directives: wire:click, wire:confirm, `$dispatch`. Tests: Chat/InfoTest.

## Group\Info: `wirechat.chat.group.info`, chat/group/info.blade.php
conversation, group, cover_url (Lk); description, groupName, photo, totalParticipants, pendingJoinRequestsCount (unlocked). Actions: updatedDescription/saveDescription, updateGroupName (Access editGroupInfo, validate), updatedPhoto, deletePhoto, deleteGroup (role, no members left), exitConversation, participantsCountUpdated. `#[On('refresh')]`, `#[On('refreshGroupInfo')]`. Snap 826. Open 6 queries, rename 18.
Tests: Chat/Group/InfoTest, InviteFeatureTest, Security/*.
Problems:
1. **Fixed** (`14ccf01`). The member count is now read from the database on every later render. It still needs something to make the dialog render (see "stays stale" below). `totalParticipants` is client-writable (display only).
2. **Fixed** (`3d0c388`). The group name save button also called `$wire.saveDescription()`. Published copies of the view keep the old call.
3. Description: `wire:model.live.blur` saves, then the check button saves again (from code).
4. Untargeted `refresh`.
5. `render()` counts pending requests that `mount()` also counts, and reassigns `group`.

## Permissions: `...group.permissions`, chat/group/permissions.blade.php
conversation (Lk); group; users, search, selectedMembers (unused); 5 boolean toggles. `updating()` allows only GroupPermission fields with bool values and authorizes inside a transaction with a row lock. mount checks managePermissions. `wire:model.live.debounce` on checkboxes (150 ms debounce, harmless). Dispatches `refreshGroupInvites`. No ReauthorizesDialog, but `updating()` re-checks. `WithFileUploads` unused. Tests: PermissionsTest.

## Members: `...members.list` (aliases `...group.members`), chat/group/members/list.blade.php
conversation, group, participants (EloquentCollection), perPage, newTotalCount (Lk); totalMembersCount, users, search, selectedMembers, canLoadMore (unlocked); `protected $page`. Actions: updatedSearch, loadMore, sendMessage, makeAdmin, dismissAdmin, removeFromGroup, blockMember/banMember (all authorized); canMessageParticipant (scoped to this group). `#[On('refresh')]`. Snap 982, +40 per page. Open 7, refresh 5 queries, 75 to 82 KB for 10 to 20 rows. wire:confirm, wire:key.
Tests: Info/MembersTest, QueryCountTest, Security/*.
Problems:
1. **Fixed** (`59a3c52`). Further pages now leave out the loaded members: 7 queries on every click, and nobody is skipped after removals or role changes. `$page` is unused and kept for subclasses.
2. **Fixed** (`d293225`). `makeAdmin` only promotes and `dismissAdmin` only demotes.
3. `blockMember` dispatches `refresh` to itself after already updating the list: a second request.
4. ~7.5 KB per member row; no loading state on load more or actions.
5. `WithPagination`, `WithFileUploads` not needed (`paginate()` is used with an explicit page).

## AddMembers: `...members.add`, members/add.blade.php
conversation, group, selectedMembers (Collection of models), newTotalCount, exitingMembersCount (Lk); users, search, participants (unused), primaryInviteUrl (unlocked, display). toggleMember, save (authorized, re-counted, transaction). Snap 2,366 with 5 selected, 25,068 with 111 results.
Tests: Info/AddMembersTest, Security/*.
Problems: the 4 queries per search result are **fixed** (`59a3c52`). Still open: no result cap; mount may create the primary invite (write on open).

## PastMembers: `...members.past`
conversation, group, pastMembers, perPage (Lk); search, page, canLoadMore. updatedSearch, loadMore. Authorized on mount and every request. Snap 910, 10 queries. wire:key. No loading state. `LIKE` search. Tests: MembersTest, QueryCountTest. Problem: client can set `page`; harmless.

## Banned: `...members.banned`
conversation, group, bannedMembers (Lk); search. liftBan (authorized, participant checked). Not paginated. The query growth on refresh is **fixed** (`59a3c52`). Error messages are hard-coded English (`'You do not have permission to ...'`; same in ListLinks). Tests: MembersTest, Security/*.

## Join\Lobby: `...group.join.lobby`
token (Lk string); invite, conversation, group, isMember, requiresApproval, hasPendingJoinRequest, joinBlocked (unlocked). proceed (re-reads invite and group, recomputes flags, rate limit, lock). wire:loading on the button, wire:ignore, wire:key. Open 12 queries.
Tests: InviteFeatureTest, LimitsTest, QueryCountTest.
Note: model properties were not replaceable from the client in the test; `#[Locked]` would state the intent. Does not receive the approval result: the requester sees "pending" until reopened.

## Join\Requests: `...group.join.requests`
conversation, visibleRequestCount, loadedRequestIds, group (Lk); hasMoreRequests. approve, dismiss, approveAll, dismissAll (authorized), loadMore. wire:confirm, wire:loading, wire:key. Tests: InviteFeatureTest, Security/*.
Problems: `refreshGroupInfo` sent twice in approveAll/dismissAll; new requests do not appear until an action; `dismissAll` uses a bulk update (no model events). Queries not measured.

## Links\Links: `...links.links`
conversation, group, invite (Lk). resetLink (manageInvites). `#[On('refreshGroupInvites')]`. Child: links.list (keyed). render does `fresh()` on group and invite (2 queries). No loading state on reset. Tests: InviteFeatureTest, Security/*.

## Links\ListLinks: `...links.list`
conversation, perPage (Lk). loadMore. Authorizes in mount, action and render (3 times per load more). Plain Component, so errors are not turned into toasts. Tests: InviteFeatureTest, HardeningTest.

## Links\Create
conversation, group (Lk); name, expiryPreset, usagePreset. createLink (authorized, validated). `wire:model.live="name"` sends a request and full render while typing for no visible effect; slider calls `$wire.set` (live). Tests: InviteFeatureTest, GroupInvitePolicyTest.

## Links\Show
conversation, invite, group (Lk). revokeLink (manageInvites, not primary). wire:confirm. Tests: InviteFeatureTest.

## Links\Send
conversation, invite, group, selectedMembers (Lk); users, search. toggleMember, save (authorized, rate limited per recipient). Sends synchronously in a loop. The 3 queries per search result are **fixed** (`59a3c52`). Tests: InviteFeatureTest, MessageRequestSafetyTest.

## New\Chat: `wirechat.new.chat`
users (array), search. updatedSearch, createConversation (re-resolves from the panel search, canSendMessageTo, rate limit). 1 query per search; snapshot 17 KB at 111 results. `mount` only checks auth: the panel's create-chat flag hides the button but is not checked here or in createConversation (from code; confirm before changing, hosts may rely on it). No loading state on a result click. Tests: NewChatTest.

## New\Group: `wirechat.new.group`
users, search, selectedMembers (Lk), name, description, photo (`#[Validate]`), showAddMembers. addMember, removeMember, toggleMember, validateDetails, create (authorized, limits, transaction), deletePhoto. The settings query per result is **fixed** (`59a3c52`). `description` and `name` use deferred `wire:model` (good). Tests: NewGroupTest.

## Requests: `wirechat.chats.requests`, chats/requests.blade.php
activeTab. computed incoming/outgoing/current/hasRequests/emptyState. setActiveTab, openConversation (scoped to own requests), refreshRequests, refreshFromNotify, refreshFromJs. Unpaginated. Double refresh with web push (as Chats). No loading state. Tests: ChatsTest, MessageRequestFirstContactTest.

## Settings\Index / Notifications / SecurityPrivacy
Index: navigation only. Notifications: 5 bools; toggleNotificationSetting (enum, stored value decides). SecurityPrivacy: 2 bools, two toggles. All write only the signed-in user's settings. No loading state: a double click toggles twice. Tests: ChatsTest, EnumComponentArgumentsTest, ViewBugFixesTest.

## What updates over Echo and what stays stale

Updates live today (needs Echo and, for queued events, a worker):
- Open chat: new messages from others, deletions by others, edits and reactions (panel features), message request accepted or dismissed; resync on reconnect or tab visible.
- Chat list: on NotifyParticipant (new message to you) and message request updates; after local actions.
- Requests dialog: request updates and request notifications.

Stale until reload or an unrelated re-render:

| Data | Where | Why |
|---|---|---|
| Member count | Group info | correct on the next render of the dialog; nothing makes it render when another user joins |
| Member list, past and banned lists | dialogs | no events |
| Pending join request count and banner | chat header, Group info, Links, Join requests | only the approver's browser gets the window event; the banner keeps its count in `x-data`, which a morph does not reinitialise |
| New join request | admins | none |
| Join request approved or rejected | requester (lobby, chat list) | none |
| Added to a group, removed, banned | chat list, open chat | none (chat bounces the user only at the next message event or action) |
| Group name, photo, description | other members' header, info, list | none |
| Permissions and roles | footer composer, menus, dialogs | none; server still enforces on action |
| Invite link reset or revoked | Links, ListLinks | local only |
| Own messages and deletions in the same user's other tabs or devices | chat | handlers drop events for own messages |
| Edit or delete in a chat that is not open | list preview | list does not listen to conversation channels |
| Read state across tabs | list unread badge | none |
