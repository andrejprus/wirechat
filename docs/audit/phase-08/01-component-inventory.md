# 01 • Livewire component inventory

## Registration contract

`app/WirechatServiceProvider.php::boot` calls `loadLivewireComponents` outside the console and asset publication branches. Its 40 explicit registrations name 28 concrete package classes. The other 12 names point to those same classes. `app/Providers/AuthServiceProvider.php` adds one host alias. No panel configuration registers another PHP class at runtime. The dialog finder and widget select already resolvable components. An application can register a custom dialog or override a name after provider boot. `ComponentRegistrationTest` instantiates all names without mounting them, tests a single-name override and checks that the package alone does not register the profile.

The first name in each row is current. Compatibility names have the same behavior and remain valid. The general integration surfaces are `wirechat`, `wirechat.chats`, `wirechat.chat`, the two `wirechat.pages.*` aliases and `wirechat.modal`. The rest are also registered names used for nested lists, drawers and dialog navigation. This describes use, without withdrawing support for direct mounts. In particular the legacy singular `link.list` selects the link manager, while plural `links.list` selects the paged sublist.

| Current alias | Compatibility aliases | Class | Owner |
|---|---|---|---|
| `wirechat.pages.index` | — | `Wirechat\Wirechat\Livewire\Pages\Chats` | Package |
| `wirechat.pages.view` | — | `Wirechat\Wirechat\Livewire\Pages\Chat` | Package |
| `wirechat.chats` | — | `Wirechat\Wirechat\Livewire\Chats\Chats` | Package |
| `wirechat.chats.drawer` | — | `Wirechat\Wirechat\Livewire\Chats\ChatsDrawer` | Package |
| `wirechat.chats.requests` | — | `Wirechat\Wirechat\Livewire\Chats\Requests` | Package |
| `wirechat.chats.settings` | — | `Wirechat\Wirechat\Livewire\Chats\Settings\Index` | Package |
| `wirechat.chats.settings.notifications` | — | `Wirechat\Wirechat\Livewire\Chats\Settings\Notifications` | Package |
| `wirechat.chats.settings.security-privacy` | — | `Wirechat\Wirechat\Livewire\Chats\Settings\SecurityPrivacy` | Package |
| `wirechat.modal` | — | `Wirechat\Wirechat\Livewire\Modals\Modal` | Package |
| `wirechat.new.chat` | — | `Wirechat\Wirechat\Livewire\New\Chat` | Package |
| `wirechat.new.group` | — | `Wirechat\Wirechat\Livewire\New\Group` | Package |
| `wirechat.chat` | — | `Wirechat\Wirechat\Livewire\Chat\Chat` | Package |
| `wirechat.chat.info` | — | `Wirechat\Wirechat\Livewire\Chat\Info` | Package |
| `wirechat.chat.group.info` | — | `Wirechat\Wirechat\Livewire\Chat\Group\Info` | Package |
| `wirechat.chat.drawer` | — | `Wirechat\Wirechat\Livewire\Chat\Drawer` | Package |
| `wirechat.chat.group.members.add` | `wirechat.chat.group.add-members` | `Wirechat\Wirechat\Livewire\Chat\Group\Members\AddMembers` | Package |
| `wirechat.chat.group.members.list` | `wirechat.chat.group.members` | `Wirechat\Wirechat\Livewire\Chat\Group\Members\Members` | Package |
| `wirechat.chat.group.members.past` | `wirechat.chat.group.past-members` | `Wirechat\Wirechat\Livewire\Chat\Group\Members\PastMembers` | Package |
| `wirechat.chat.group.members.banned` | `wirechat.chat.group.banned-members` | `Wirechat\Wirechat\Livewire\Chat\Group\Members\Banned` | Package |
| `wirechat.chat.group.permissions` | — | `Wirechat\Wirechat\Livewire\Chat\Group\Permissions` | Package |
| `wirechat.chat.group.links.links` | `wirechat.chat.group.link.list`, `wirechat.chat.group.invite-link` | `Wirechat\Wirechat\Livewire\Chat\Group\Links\Links` | Package |
| `wirechat.chat.group.links.list` | — | `Wirechat\Wirechat\Livewire\Chat\Group\Links\ListLinks` | Package |
| `wirechat.chat.group.links.create` | `wirechat.chat.group.link.create`, `wirechat.chat.group.create-invite-link` | `Wirechat\Wirechat\Livewire\Chat\Group\Links\Create` | Package |
| `wirechat.chat.group.links.show` | `wirechat.chat.group.link.show`, `wirechat.chat.group.invite-link-details` | `Wirechat\Wirechat\Livewire\Chat\Group\Links\Show` | Package |
| `wirechat.chat.group.join.lobby` | — | `Wirechat\Wirechat\Livewire\Chat\Group\Join\Lobby` | Package |
| `wirechat.chat.group.join.requests` | — | `Wirechat\Wirechat\Livewire\Chat\Group\Join\Requests` | Package |
| `wirechat.chat.group.links.send` | `wirechat.chat.group.link.send`, `wirechat.chat.group.send-invite-link` | `Wirechat\Wirechat\Livewire\Chat\Group\Links\Send` | Package |
| `wirechat` | — | `Wirechat\Wirechat\Livewire\Widgets\Wirechat` | Package |
| `app.settings.profile` | — | `App\Livewire\Account\Profile` | Application |

## Review by class

Each entry includes inherited fields and computed values. The named interactions below include callable extension methods. Shared modal, widget, upload and pagination methods and the exact callable surface are grouped by their defining file in [04](04-public-actions.md). [02](02-state-ownership.md) classifies each field and [12](12-shared-concerns.md) lists the internal state and contracts added by each trait. Dispatches cover direct PHP emissions and the principal calls through shared helpers. The [event catalog](06-event-catalog.md) also covers subscriptions, template listeners and browser events. Arrows mark navigation or composition, with exact nesting in [07](07-component-tree.md).

Test names are relative to `tests/Feature` unless prefixed with `Application/`. Issue codes link to [14](14-implementation-log.md). Every class below was reviewed. A dash in the issue column means existing behavior preserved.

### wirechat.pages.index

**Select list layout** · Full page → Chats/Chats. `app/Livewire/Pages/Chats.php` extends `Component`. View `resources/views/livewire/pages/chats.blade.php`.

- Public fields — `panel`, `wirechatViewer`. Class-local internal fields — —. Computed — `panel`.
- Direct callable methods — —. Hooks — `bootHasPanel`, `dehydrateHasPanel`, `mountHasPanel`, `hydrateHasPanel`.
- Listens — —. Emits — —.
- Authorization — Panel and route guards. Dependencies — Panel::getLayout. Traits — `HasPanel`.
- Coverage — IndexTest, PersistentMiddlewareTest. Verified fixes — A01 A02.

### wirechat.pages.view

**Authorize a conversation URL and select layout** · Full page → Chats/Chats and Chat/Chat. `app/Livewire/Pages/Chat.php` extends `Component`. View `resources/views/livewire/pages/chat.blade.php`.

- Public fields — `conversation`, `panel`, `wirechatViewer`. Class-local internal fields — —. Computed — `panel`.
- Direct callable methods — —. Hooks — `mount`, `bootHasPanel`, `dehydrateHasPanel`, `mountHasPanel`, `hydrateHasPanel`.
- Listens — —. Emits — —.
- Authorization — Access::viewChat and panel on current guard. Dependencies — Panel, configured Conversation, route middleware. Traits — `HasPanel`.
- Coverage — ViewTest, PersistentMiddlewareTest, PanelLifecycleTest. Verified fixes — A01 A02.

### wirechat.chats

**List, search and cursor refresh** · Page or widget → Chats/ChatsDrawer. `app/Livewire/Chats/Chats.php` extends `Component`. View `resources/views/livewire/chats/chats.blade.php`.

- Public fields — `search`, `conversationIds`, `canLoadMore`, `selectedConversationId`, `pendingInviteToken`, `pendingInvitePanel`, `pendingConversationId`, `pendingConversationPanel`, `cursorUpdatedAt`, `cursorCreatedAt`, `cursorId`, `createChatAction`, `chatsSearch`, `featureOverrides`, `redirectToHomeAction`, `heading`, `panel`, `wirechatViewer`, `class`, `styles`, `widget`. Class-local internal fields — `reloadDepth`. Computed — `searchSessionScope`, `auth`, `conversations`, `panel`.
- Direct callable methods — `getListeners`, `pendingMessageRequestsCount`, `loadMore`, `refreshLoadedChats`, `hardRefresh`, `refreshChats`, `chatDeleted`, `chatExited`, `refreshComponent`. Hooks — `mount`, `hydrate`, `updatedSelectedConversationId`, `updatedSearch`, `bootHasPanel`, `dehydrateHasPanel`, `mountHasPanel`, `hydrateHasPanel`, `callWidget`.
- Listens — `Echo MessageRequestUpdated`, `Echo NotifyParticipant`, `chat-deleted`, `chat-exited`, `hardRefresh`, `refresh`, `refresh-chats`. Emits — —.
- Authorization — Viewer, panel features, membership-filtered query. Dependencies — Conversation queries, PanelRegistry, ChatsHeader. Traits — `HasPanel`, `InteractsWithUI`, `Widget`, `ReceivesLiveUpdates`, `InspectsRequest`.
- Coverage — ChatsTest, ChatsSearchSessionTest, ListStateTest, Database/ListQueryTest. Verified fixes — A01 A02 L01–L04 L07.

### wirechat.chats.drawer

**List and settings stack** · Chats → Requests, settings or host pages. `app/Livewire/Chats/ChatsDrawer.php` extends `Component`. View `resources/views/livewire/chats/drawer.blade.php`.

- Public fields — `panel`, `activeDrawerComponent`, `drawerComponents`. Class-local internal fields — —. Computed — —.
- Direct callable methods — `resetState`, `openChatListDrawer`, `destroyChatListDrawer`, `returnToDialog`. Hooks — `hydrateManagesDialogStack`, `callResolvesComponentArguments`.
- Listens — `destroyChatListDrawer`, `openChatListDrawer`. Emits — `activeChatListDrawerComponentChanged`.
- Authorization — Authorized panel on built-ins, active id and child context. Dependencies — ManagesDialogStack. Traits — `ManagesDialogStack`, `ChecksPanelArgument`, `ResolvesComponentArguments`.
- Coverage — ChatsDrawerTest, SettingsWindowTest, ShellLifecycleTest. Verified fixes — W01–W08.

### wirechat.chats.requests

**Incoming and outgoing tabs, navigate to pending chat** · List drawer → chat. `app/Livewire/Chats/Requests.php` extends `Concerns/ModalComponent`. View `resources/views/livewire/chats/requests.blade.php`.

- Public fields — `activeTab`, `panel`, `wirechatViewer`, `widget`, `forceClose`, `skipModals`, `destroySkipped`. Class-local internal fields — —. Computed — `auth`, `incomingRequests`, `outgoingRequests`, `currentRequests`, `hasRequests`, `currentEmptyState`, `panel`.
- Direct callable methods — `getListeners`, `setActiveTab`, `refreshRequests`, `refreshFromNotify`, `refreshFromJs`, `openConversation`. Hooks — `mount`, `hydrate`, `bootHasPanel`, `dehydrateHasPanel`, `mountHasPanel`, `hydrateHasPanel`, `callWidget`, `callHandlesWirechatActionErrors`, `exceptionHandlesWirechatActionErrors`.
- Listens — `Echo MessageRequestUpdated`, `Echo NotifyParticipant`, `refresh-requests`. Emits — `closeChatListDrawer`, `open-chat`.
- Authorization — Enabled requests, viewer morph and key, pending status and viewChat. Dependencies — MessageRequest, MessageRequestTab, Access. Traits — `HandlesWirechatActionErrors`, `HasPanel`, `InspectsRequest`, `Widget`.
- Coverage — ListStateTest, MessageRequestFirstContactTest. Verified fixes — L01 L05 L08.

### wirechat.chats.settings

**Localized settings search and navigation** · List drawer → Notifications, SecurityPrivacy or host page. `app/Livewire/Chats/Settings/Index.php` extends `Chats/Settings/SettingsPage`. View `resources/views/livewire/chats/settings/index.blade.php`.

- Public fields — `panel`, `wirechatViewer`, `widget`, `forceClose`, `skipModals`, `destroySkipped`. Class-local internal fields — —. Computed — `panel`.
- Direct callable methods — —. Hooks — `mount`, `hydrate`, `bootHasPanel`, `dehydrateHasPanel`, `mountHasPanel`, `hydrateHasPanel`, `callWidget`, `callHandlesWirechatActionErrors`, `exceptionHandlesWirechatActionErrors`.
- Listens — —. Emits — —.
- Authorization — SettingsPage viewer and feature checks. Dependencies — ComponentViewData, NotificationSetting. Traits — `HandlesWirechatActionErrors`, `HasPanel`, `Widget`.
- Coverage — SettingsWindowTest, ListStateTest, Application/SettingsTest. Verified fixes — A01 L01 W08.

### wirechat.chats.settings.notifications

**Master and four dependent toggles** · List drawer from settings or search. `app/Livewire/Chats/Settings/Notifications.php` extends `Chats/Settings/SettingsPage`. View `resources/views/livewire/chats/settings/notifications.blade.php`.

- Public fields — `enabled`, `messages`, `groups`, `previews`, `sound`, `panel`, `wirechatViewer`, `widget`, `forceClose`, `skipModals`, `destroySkipped`. Class-local internal fields — —. Computed — `panel`.
- Direct callable methods — `toggleNotificationSetting`. Hooks — `mount`, `hydrate`, `bootHasPanel`, `dehydrateHasPanel`, `mountHasPanel`, `hydrateHasPanel`, `callWidget`, `callHandlesWirechatActionErrors`, `exceptionHandlesWirechatActionErrors`.
- Listens — —. Emits — —.
- Authorization — SettingsPage, settingsOwner, persisted master switch. Dependencies — WirechatSettingsManager, NotificationSetting. Traits — `HandlesWirechatActionErrors`, `HasPanel`, `Widget`.
- Coverage — SettingsWindowTest, ListStateTest. Verified fixes — L06.

### wirechat.chats.settings.security-privacy

**Group invitations and read receipts preferences** · List drawer from settings or search. `app/Livewire/Chats/Settings/SecurityPrivacy.php` extends `Chats/Settings/SettingsPage`. View `resources/views/livewire/chats/settings/security-privacy.blade.php`.

- Public fields — `groupsCanAddMe`, `readReceipts`, `panel`, `wirechatViewer`, `widget`, `forceClose`, `skipModals`, `destroySkipped`. Class-local internal fields — —. Computed — `panel`.
- Direct callable methods — `toggleGroupsCanAddMe`, `toggleReadReceipts`. Hooks — `mount`, `hydrate`, `bootHasPanel`, `dehydrateHasPanel`, `mountHasPanel`, `hydrateHasPanel`, `callWidget`, `callHandlesWirechatActionErrors`, `exceptionHandlesWirechatActionErrors`.
- Listens — —. Emits — —.
- Authorization — SettingsPage and settingsOwner. Dependencies — WirechatSettingsManager. Traits — `HandlesWirechatActionErrors`, `HasPanel`, `Widget`.
- Coverage — SettingsWindowTest, ListStateTest. Verified fixes — L06.

### wirechat.modal

**Page-level dynamic modal host** · Layout or installed assets → dialog by alias. `app/Livewire/Modals/Modal.php` extends `Component`. View `resources/views/livewire/modals/modal.blade.php`.

- Public fields — `activeComponent`, `components`. Class-local internal fields — —. Computed — —.
- Direct callable methods — `resetState`, `openWirechatModal`, `destroyWirechatModal`, `returnToDialog`. Hooks — `hydrateManagesDialogStack`, `callResolvesComponentArguments`.
- Listens — `destroyWirechatModal`, `openWirechatModal`. Emits — `activeWirechatModalComponentChanged`.
- Authorization — Concrete ModalComponent, bound viewer for built-in or settings children. Dependencies — ManagesDialogStack, Livewire finder. Traits — `ManagesDialogStack`, `ChecksPanelArgument`, `ResolvesComponentArguments`.
- Coverage — ModalTest, EnumComponentArgumentsTest, ShellLifecycleTest. Verified fixes — W01–W08.

### wirechat.new.chat

**Search eligible accounts and open a conversation** · List → modal → chat or New/Group. `app/Livewire/New/Chat.php` extends `Concerns/ModalComponent`. View `resources/views/livewire/new/chat.blade.php`.

- Public fields — `users`, `search`, `panel`, `wirechatViewer`, `widget`, `forceClose`, `skipModals`, `destroySkipped`. Class-local internal fields — —. Computed — `panel`.
- Direct callable methods — `createConversation`. Hooks — `updatedSearch`, `mount`, `bootHasPanel`, `dehydrateHasPanel`, `mountHasPanel`, `hydrateHasPanel`, `hydrateReauthorizesDialog`, `updatingSearch`, `callWidget`, `callHandlesWirechatActionErrors`, `exceptionHandlesWirechatActionErrors`.
- Listens — —. Emits — `closeWirechatModal`, `open-chat`, `wirechat-toast`.
- Authorization — Panel action, createChats, callback membership and canSendMessageTo. Dependencies — ResolvesPanelSearchResults, panel search, MessageRequest. Traits — `HandlesWirechatActionErrors`, `HasPanel`, `RateLimitsActions`, `ReauthorizesDialog`, `ResolvesPanelSearchResults`, `Widget`.
- Coverage — NewChatTest, Chat/Group/DialogStateTest. Verified fixes — A06 G04 G07 G08.

### wirechat.new.group

**Group details, image, selection and creation** · List or New/Chat → modal → chat. `app/Livewire/New/Group.php` extends `Concerns/ModalComponent`. View `resources/views/livewire/new/group.blade.php`.

- Public fields — `users`, `search`, `selectedMembers`, `name`, `description`, `photo`, `showAddMembers`, `panel`, `wirechatViewer`, `widget`, `forceClose`, `skipModals`, `destroySkipped`. Class-local internal fields — —. Computed — `panel`.
- Direct callable methods — `messages`, `deletePhoto`, `addMember`, `removeMember`, `toggleMember`, `validateDetails`, `create`. Hooks — `updatedSearch`, `mount`, `bootHasPanel`, `dehydrateHasPanel`, `mountHasPanel`, `hydrateHasPanel`, `hydrateReauthorizesDialog`, `updatingSearch`, `callWidget`, `callHandlesWirechatActionErrors`, `exceptionHandlesWirechatActionErrors`.
- Listens — —. Emits — `closeWirechatModal`, `open-chat`, `show-member-limit-error`, `wirechat-toast`.
- Authorization — Panel groups, action and createGroups, owner-inclusive cap, privacy and image validation. Dependencies — InteractsWithWirechat::createGroup, Group, ProtectsGroupAddPrivacy. Traits — `HandlesWirechatActionErrors`, `HasPanel`, `ProtectsGroupAddPrivacy`, `RateLimitsActions`, `ReauthorizesDialog`, `ResolvesPanelSearchResults`, `Widget`, `WithFileUploads`.
- Coverage — NewGroupTest, Chat/Group/DialogStateTest, UploadsAndFormsTest. Verified fixes — A06 G08–G10.

### wirechat.chat

**Conversation and message window** · Pages/Chat or Widgets/Wirechat → Chat/Drawer on page. `app/Livewire/Chat/Chat.php` extends `Component`. View `resources/views/livewire/chat/chat.blade.php`.

- Public fields — `conversation`, `conversationId`, `TYPE`, `receiver`, `body`, `sendAttempt`, `loadedMessages`, `chunk`, `paginate_var`, `canLoadMore`, `canLoadOlder`, `canLoadNewer`, `olderCreatedAt`, `olderId`, `newerCreatedAt`, `newerId`, `anchorId`, `totalMessageCount`, `media`, `files`, `authParticipant`, `receiverParticipant`, `replyMessage`, `liveSignature`, `canRespondToMessageRequest`, `hasPendingOutgoingMessageRequest`, `editingMessageId`, `editBody`, `panel`, `wirechatViewer`, `class`, `styles`, `widget`, `paginators`. Class-local internal fields — `windowChanged`, `conversationUnavailable`, `uploadFailed`, `directParticipants`. Computed — `auth`, `panel`.
- Direct callable methods — `getListeners`, `removeDeletedMessage`, `appendNewMessage`, `setReply`, `removeReply`, `resetAttachmentErrors`, `deleteConversation`, `clearConversation`, `messages`, `exitConversation`, `sendMessage`, `deleteForMe`, `deleteForEveryone`, `downloadMessageAttachment`, `startEditingMessage`, `cancelEditingMessage`, `updateMessage`, `reactToMessage`, `refreshChangedMessage`, `canPostMessages`, `loadLatestWindow`, `sendLike`, `jumpToMessage`, `loadOlder`, `loadNewer`, `loadMore`, `loadMessages`, `placeholder`, `finalizeConversationState`, `handleOpenChat`, `canSendMessage`, `resyncConversation`, `acceptMessageRequest`, `dismissMessageRequest`, `handleMessageRequestUpdated`. Hooks — `updatedFiles`, `updatedMedia`, `hydrateLoadedMessages`, `mount`, `hydrate`, `callHandlesWirechatActionErrors`, `exceptionHandlesWirechatActionErrors`, `bootHasPanel`, `dehydrateHasPanel`, `mountHasPanel`, `hydrateHasPanel`, `callWidget`.
- Listens — `Echo MessageCreated`, `Echo MessageDeleted`, `Echo MessageReactionUpdated`, `Echo MessageRequestUpdated`, `Echo MessageUpdated`, `open-attachment`, `refresh`. Emits — `MessageCreated`, `MessageDeleted`, `MessageReactionUpdated`, `MessageUpdated`, `chat-deleted`, `chat-exited`, `close-chat`, `focus-input-field`, `older-loaded`, `open-chat`, `openWirechatModal`, `refresh`, `scroll-bottom`, `scroll-to-message`, `wirechat-join-requests-banner-updated`, `wirechat-toast`.
- Authorization — Access::viewChat, participant, posting and per-message policy, request state. Dependencies — MessageHistory, MessageWindow, MessageRequest, Storage, cache locks, ChatFooter, MessageList. Traits — `HandlesWirechatActionErrors`, `HasPanel`, `InteractsWithAttachmentDownloads`, `InteractsWithUI`, `ReceivesLiveUpdates`, `Widget`, `WithFileUploads`, `WithPagination`, `InspectsRequest`.
- Coverage — ChatTest, Chat/WindowStateTest, Chat/MessageActionsTest, LiveComponentsTest, UploadsAndFormsTest. Verified fixes — A01 A02 C01–C10 U01 U02.

### wirechat.chat.info

**Direct peer details and delete** · Conversation drawer. `app/Livewire/Chat/Info.php` extends `Concerns/ModalComponent`. View `resources/views/livewire/chat/info.blade.php`.

- Public fields — `conversation`, `panel`, `wirechatViewer`, `widget`, `forceClose`, `skipModals`, `destroySkipped`. Class-local internal fields — —. Computed — `panel`.
- Direct callable methods — `deleteChat`, `placeholder`. Hooks — `mount`, `bootHasPanel`, `dehydrateHasPanel`, `mountHasPanel`, `hydrateHasPanel`, `hydrateReauthorizesDialog`, `callWidget`, `callHandlesWirechatActionErrors`, `exceptionHandlesWirechatActionErrors`.
- Listens — —. Emits — `chat-deleted`, `close-chat`.
- Authorization — Member and viewChat, private or self only, deletion flag. Dependencies — Access, Conversation::peerParticipant. Traits — `HandlesWirechatActionErrors`, `HasPanel`, `ReauthorizesDialog`, `Widget`.
- Coverage — ChatTest, PanelLifecycleTest. Verified fixes — A08.

### wirechat.chat.group.info

**Group metadata, member count, photo, deletion and exit** · Conversation drawer → member, link, join and permissions dialogs. `app/Livewire/Chat/Group/Info.php` extends `Concerns/ModalComponent`. View `resources/views/livewire/chat/group/info.blade.php`.

- Public fields — `conversation`, `group`, `description`, `groupName`, `photo`, `cover_url`, `totalParticipants`, `pendingJoinRequestsCount`, `storedDetails`, `panel`, `wirechatViewer`, `widget`, `forceClose`, `skipModals`, `destroySkipped`. Class-local internal fields — `participantsCounted`, `viewer`. Computed — `panel`.
- Direct callable methods — `participantsCountUpdated`, `messages`, `saveDescription`, `updateGroupName`, `deletePhoto`, `deleteGroup`, `exitConversation`, `placeholder`. Hooks — `updatedDescription`, `updatedPhoto`, `mount`, `bootHasPanel`, `dehydrateHasPanel`, `mountHasPanel`, `hydrateHasPanel`, `hydrateReauthorizesDialog`, `callWidget`, `callHandlesWirechatActionErrors`, `exceptionHandlesWirechatActionErrors`.
- Listens — `participantsCountUpdated`, `refresh`, `refreshGroupInfo`. Emits — `chat-deleted`, `chat-exited`, `close-chat`, `refresh`.
- Authorization — Group member plus per-control Access checks, edit or delete rights, owner exit guard. Dependencies — Group::storeCoverPhoto, LiveUpdates, Access. Traits — `HandlesWirechatActionErrors`, `HasPanel`, `ReauthorizesDialog`, `ReceivesLiveUpdates`, `Widget`, `WithFileUploads`, `InspectsRequest`.
- Coverage — Chat/Group/InfoTest, Chat/Group/DialogStateTest. Verified fixes — A03 A04 G07 G09.

### wirechat.chat.drawer

**Conversation dialog stack** · Chat/Chat or widget → dialog by alias. `app/Livewire/Chat/Drawer.php` extends `Component`. View `resources/views/livewire/chat/drawer.blade.php`.

- Public fields — `panel`, `activeDrawerComponent`, `drawerComponents`. Class-local internal fields — —. Computed — —.
- Direct callable methods — `resetState`, `openChatDrawer`, `destroyChatDrawer`, `returnToDialog`. Hooks — `hydrateManagesDialogStack`, `callResolvesComponentArguments`.
- Listens — `destroyChatDrawer`, `openChatDrawer`. Emits — `activeChatDrawerComponentChanged`.
- Authorization — Locked entries, bound panel, allowed modal class, child authorization. Dependencies — ManagesDialogStack, PanelRegistry. Traits — `ManagesDialogStack`, `ChecksPanelArgument`, `ResolvesComponentArguments`.
- Coverage — ChatDrawerTest, ShellLifecycleTest. Verified fixes — W01–W08.

### wirechat.chat.group.members.add

**Search and add current eligible accounts** · Group info or members → modal. `app/Livewire/Chat/Group/Members/AddMembers.php` extends `Concerns/ModalComponent`. View `resources/views/livewire/chat/group/members/add.blade.php`.

- Public fields — `conversation`, `group`, `users`, `search`, `selectedMembers`, `participants`, `newTotalCount`, `exitingMembersCount`, `primaryInviteUrl`, `panel`, `wirechatViewer`, `forceClose`, `skipModals`, `destroySkipped`. Class-local internal fields — `authParticipant`, `selectionHistory`. Computed — `panel`.
- Direct callable methods — `toggleMember`, `save`. Hooks — `updatedSearch`, `mount`, `bootHasPanel`, `dehydrateHasPanel`, `mountHasPanel`, `hydrateHasPanel`, `hydrateReauthorizesDialog`, `updatingSearch`, `callHandlesWirechatActionErrors`, `exceptionHandlesWirechatActionErrors`.
- Listens — —. Emits — `closeWirechatModal`, `participantsCountUpdated`, `show-member-limit-error`, `wirechat-toast`.
- Authorization — addMembers, current membership, privacy, exact model and key, limit. Dependencies — ProtectsGroupAddPrivacy, GroupMembership, WriteTransaction. Traits — `HandlesWirechatActionErrors`, `CreatesGroupInvites`, `HasPanel`, `LoadsSearchParticipants`, `ProtectsGroupAddPrivacy`, `ReauthorizesDialog`, `ResolvesPanelSearchResults`, `WithFileUploads`.
- Coverage — Info/AddMembersTest, Chat/Group/DialogStateTest. Verified fixes — G06 G08.

### wirechat.chat.group.members.list

**Page members, open direct chats, manage roles or remove** · Group info → add, banned and past members. `app/Livewire/Chat/Group/Members/Members.php` extends `Concerns/ModalComponent`. View `resources/views/livewire/chat/group/members/list.blade.php`.

- Public fields — `conversation`, `group`, `totalMembersCount`, `users`, `search`, `selectedMembers`, `participants`, `canLoadMore`, `perPage`, `newTotalCount`, `panel`, `wirechatViewer`, `widget`, `paginators`, `forceClose`, `skipModals`, `destroySkipped`. Class-local internal fields — `page`, `loadedFreshList`, `mayManageMembers`, `mayManageAdmins`. Computed — `panel`.
- Direct callable methods — `sendMessage`, `canMessageParticipant`, `dismissAdmin`, `makeAdmin`, `removeFromGroup`, `blockMember`, `banMember`, `loadMore`. Hooks — `updatedSearch`, `mount`, `bootHasPanel`, `dehydrateHasPanel`, `mountHasPanel`, `hydrateHasPanel`, `hydrateReauthorizesDialog`, `callWidget`, `callHandlesWirechatActionErrors`, `exceptionHandlesWirechatActionErrors`.
- Listens — `refresh`. Emits — `open-chat`, `participantsCountUpdated`, `refresh`, `wirechat-toast`.
- Authorization — Group access, role and target checks, messaging policy. Dependencies — GroupMembership, ParticipantSearch, WriteTransaction. Traits — `HandlesWirechatActionErrors`, `HasPanel`, `RateLimitsActions`, `ReauthorizesDialog`, `ReceivesLiveUpdates`, `Widget`, `WithFileUploads`, `WithPagination`, `InspectsRequest`.
- Coverage — Info/MembersTest, Chat/Group/DialogStateTest. Verified fixes — G05 G07 G08 G12.

### wirechat.chat.group.members.past

**Search previous members** · Members → drawer. `app/Livewire/Chat/Group/Members/PastMembers.php` extends `Concerns/ModalComponent`. View `resources/views/livewire/chat/group/members/past.blade.php`.

- Public fields — `conversation`, `group`, `search`, `pastMembers`, `perPage`, `page`, `canLoadMore`, `panel`, `wirechatViewer`, `forceClose`, `skipModals`, `destroySkipped`. Class-local internal fields — `authParticipant`, `skippedIds`. Computed — `panel`.
- Direct callable methods — `loadMore`. Hooks — `mount`, `updatedSearch`, `bootHasPanel`, `dehydrateHasPanel`, `mountHasPanel`, `hydrateHasPanel`, `hydrateReauthorizesDialog`, `callHandlesWirechatActionErrors`, `exceptionHandlesWirechatActionErrors`.
- Listens — —. Emits — —.
- Authorization — Group access, left or removed accounts, omit rejoined rows. Dependencies — Participant, ParticipantSearch. Traits — `HandlesWirechatActionErrors`, `HasPanel`, `ReauthorizesDialog`, `ReceivesLiveUpdates`, `InspectsRequest`.
- Coverage — Info/MembersTest, UploadsAndFormsTest. Verified fixes — G08.

### wirechat.chat.group.members.banned

**Review bans and unblock** · Members → drawer. `app/Livewire/Chat/Group/Members/Banned.php` extends `Concerns/ModalComponent`. View `resources/views/livewire/chat/group/members/banned.blade.php`.

- Public fields — `conversation`, `group`, `search`, `bannedMembers`, `panel`, `wirechatViewer`, `forceClose`, `skipModals`, `destroySkipped`. Class-local internal fields — `authParticipant`. Computed — `panel`.
- Direct callable methods — `liftBan`. Hooks — `mount`, `updatedSearch`, `bootHasPanel`, `dehydrateHasPanel`, `mountHasPanel`, `hydrateHasPanel`, `hydrateReauthorizesDialog`, `callHandlesWirechatActionErrors`, `exceptionHandlesWirechatActionErrors`.
- Listens — —. Emits — `refresh`, `wirechat-toast`.
- Authorization — Admin rights and currently banned target. Dependencies — Participant actions, ParticipantSearch. Traits — `HandlesWirechatActionErrors`, `HasPanel`, `ReauthorizesDialog`, `ReceivesLiveUpdates`, `InspectsRequest`.
- Coverage — Info/MembersTest, Chat/Group/DialogStateTest. Verified fixes — G05 G08.

### wirechat.chat.group.permissions

**Five permission controls** · Group info, links → drawer or modal. `app/Livewire/Chat/Group/Permissions.php` extends `Concerns/ModalComponent`. View `resources/views/livewire/chat/group/permissions.blade.php`.

- Public fields — `conversation`, `group`, `users`, `search`, `selectedMembers`, `allow_members_to_send_messages`, `allow_members_to_add_others`, `allow_members_to_invite_others_via_link`, `allow_members_to_edit_group_info`, `admins_must_approve_new_members`, `panel`, `wirechatViewer`, `forceClose`, `skipModals`, `destroySkipped`. Class-local internal fields — `authParticipant`, `saveFailed`. Computed — `panel`.
- Direct callable methods — —. Hooks — `updating`, `mount`, `bootHasPanel`, `dehydrateHasPanel`, `mountHasPanel`, `hydrateHasPanel`, `hydrateReauthorizesDialog`, `callHandlesWirechatActionErrors`, `exceptionHandlesWirechatActionErrors`.
- Listens — —. Emits — `refreshGroupInvites`.
- Authorization — managePermissions on read and locked write, enum and boolean field check. Dependencies — GroupPermission, WriteTransaction. Traits — `HandlesWirechatActionErrors`, `HasPanel`, `ReauthorizesDialog`, `ReceivesLiveUpdates`, `WithFileUploads`, `InspectsRequest`.
- Coverage — Chat/Group/PermissionsTest, Chat/Group/DialogStateTest. Verified fixes — G04.

### wirechat.chat.group.links.links

**Primary invitation and link management** · Group info → ListLinks, Show, Send, Create, Permissions, Join/Requests. `app/Livewire/Chat/Group/Links/Links.php` extends `Concerns/ModalComponent`. View `resources/views/livewire/chat/group/links/links.blade.php`.

- Public fields — `conversation`, `group`, `invite`, `panel`, `wirechatViewer`, `forceClose`, `skipModals`, `destroySkipped`. Class-local internal fields — `authParticipant`, `viewer`. Computed — `panel`.
- Direct callable methods — `resetLink`. Hooks — `mount`, `bootHasPanel`, `dehydrateHasPanel`, `mountHasPanel`, `hydrateHasPanel`, `hydrateReauthorizesDialog`, `callHandlesWirechatActionErrors`, `exceptionHandlesWirechatActionErrors`.
- Listens — `refreshGroupInvites`. Emits — `refreshGroupInvites`, `wirechat-toast`.
- Authorization — InviteViaLink, manageInvites on reset, separate review and send policies. Dependencies — CreatesGroupInvites, ChecksInviteContext, Access. Traits — `HandlesWirechatActionErrors`, `ChecksInviteContext`, `CreatesGroupInvites`, `HasPanel`, `ReauthorizesDialog`, `ReceivesLiveUpdates`, `InspectsRequest`.
- Coverage — Chat/Group/InviteFeatureTest, Chat/Group/DialogStateTest. Verified fixes — G01 G06 G07.

### wirechat.chat.group.links.list

**Page of additional links** · Links → modal details. `app/Livewire/Chat/Group/Links/ListLinks.php` extends `Component`. View `resources/views/livewire/chat/group/links/list.blade.php`.

- Public fields — `conversation`, `perPage`, `panel`, `wirechatViewer`. Class-local internal fields — `perPageStep`. Computed — `panel`.
- Direct callable methods — `loadMore`. Hooks — `mount`, `bootHasPanel`, `dehydrateHasPanel`, `mountHasPanel`, `hydrateHasPanel`.
- Listens — `refreshGroupInvites`. Emits — —.
- Authorization — Feature and group policy on render, current panel only. Dependencies — Group::inviteLinks. Traits — `HasPanel`.
- Coverage — Chat/Group/InviteFeatureTest, Chat/Group/DialogStateTest. Existing behavior preserved — —.

### wirechat.chat.group.links.create

**Additional link presets** · Links → modal. `app/Livewire/Chat/Group/Links/Create.php` extends `Concerns/ModalComponent`. View `resources/views/livewire/chat/group/links/create.blade.php`.

- Public fields — `conversation`, `group`, `name`, `expiryPreset`, `usagePreset`, `panel`, `wirechatViewer`, `forceClose`, `skipModals`, `destroySkipped`. Class-local internal fields — `authParticipant`. Computed — `panel`.
- Direct callable methods — `createLink`. Hooks — `mount`, `bootHasPanel`, `dehydrateHasPanel`, `mountHasPanel`, `hydrateHasPanel`, `hydrateReauthorizesDialog`, `callHandlesWirechatActionErrors`, `exceptionHandlesWirechatActionErrors`.
- Listens — —. Emits — `closeWirechatModal`, `refreshGroupInvites`, `wirechat-toast`.
- Authorization — Invitations enabled, group matches, manageInvites. Dependencies — CreatesGroupInvites, Invite. Traits — `HandlesWirechatActionErrors`, `CreatesGroupInvites`, `HasPanel`, `ReauthorizesDialog`.
- Coverage — Chat/Group/InviteFeatureTest, Chat/Group/DialogStateTest. Verified fixes — G01 G02.

### wirechat.chat.group.links.show

**Inspect, share or revoke a link** · ListLinks → modal → Send. `app/Livewire/Chat/Group/Links/Show.php` extends `Concerns/ModalComponent`. View `resources/views/livewire/chat/group/links/show.blade.php`.

- Public fields — `conversation`, `invite`, `group`, `panel`, `wirechatViewer`, `forceClose`, `skipModals`, `destroySkipped`. Class-local internal fields — `authParticipant`. Computed — `panel`.
- Direct callable methods — `revokeLink`. Hooks — `mount`, `bootHasPanel`, `dehydrateHasPanel`, `mountHasPanel`, `hydrateHasPanel`, `hydrateReauthorizesDialog`, `callHandlesWirechatActionErrors`, `exceptionHandlesWirechatActionErrors`.
- Listens — —. Emits — `closeWirechatModal`, `refreshGroupInvites`, `wirechat-toast`.
- Authorization — manageInvites, current invite context, primary-link guard. Dependencies — Invite::revoke, Access. Traits — `HandlesWirechatActionErrors`, `ChecksInviteContext`, `HasPanel`, `ReauthorizesDialog`.
- Coverage — Chat/Group/InviteFeatureTest, Chat/Group/DialogStateTest. Verified fixes — G01 G02 G06 G07.

### wirechat.chat.group.join.lobby

**Invite preview, request or enter** · Modal from invite handoff or message → chat. `app/Livewire/Chat/Group/Join/Lobby.php` extends `Concerns/ModalComponent`. View `resources/views/livewire/chat/group/join/lobby.blade.php`.

- Public fields — `token`, `invite`, `conversation`, `group`, `isMember`, `requiresApproval`, `hasPendingJoinRequest`, `joinBlocked`, `panel`, `wirechatViewer`, `widget`, `forceClose`, `skipModals`, `destroySkipped`. Class-local internal fields — —. Computed — `panel`.
- Direct callable methods — `proceed`. Hooks — `mount`, `hydrate`, `bootHasPanel`, `dehydrateHasPanel`, `mountHasPanel`, `hydrateHasPanel`, `hydrateReauthorizesDialog`, `callWidget`, `callHandlesWirechatActionErrors`, `exceptionHandlesWirechatActionErrors`.
- Listens — —. Emits — `closeWirechatModal`, `open-chat`, `wirechat-toast`.
- Authorization — Active panel and bound token, ban, membership, capacity and approval. Dependencies — Invite, Group, WriteTransaction, LiveUpdates. Traits — `HandlesWirechatActionErrors`, `ChecksInviteContext`, `HasPanel`, `RateLimitsActions`, `ReauthorizesDialog`, `ReceivesLiveUpdates`, `Widget`, `InspectsRequest`.
- Coverage — Chat/Group/InviteFeatureTest, Chat/Group/DialogStateTest. Verified fixes — G01 G02.

### wirechat.chat.group.join.requests

**Page, approve and dismiss pending requests** · Group info or links in drawer or modal. `app/Livewire/Chat/Group/Join/Requests.php` extends `Concerns/ModalComponent`. View `resources/views/livewire/chat/group/join/requests.blade.php`.

- Public fields — `conversation`, `visibleRequestCount`, `loadedRequestIds`, `hasMoreRequests`, `group`, `panel`, `wirechatViewer`, `forceClose`, `skipModals`, `destroySkipped`. Class-local internal fields — `authParticipant`, `perPageStep`, `bulkActionChunkSize`. Computed — `panel`.
- Direct callable methods — `approve`, `dismiss`, `approveAll`, `dismissAll`, `loadMore`. Hooks — `mount`, `bootHasPanel`, `dehydrateHasPanel`, `mountHasPanel`, `hydrateHasPanel`, `hydrateReauthorizesDialog`, `callHandlesWirechatActionErrors`, `exceptionHandlesWirechatActionErrors`.
- Listens — —. Emits — `refreshGroupInfo`, `wirechat-join-requests-banner-updated`, `wirechat-toast`.
- Authorization — Group reviewer, pending applicant, invite relation and current capacity under lock. Dependencies — JoinRequest, Invite, WriteTransaction. Traits — `HandlesWirechatActionErrors`, `HasPanel`, `ReauthorizesDialog`, `ReceivesLiveUpdates`, `InspectsRequest`.
- Coverage — Chat/Group/InviteFeatureTest, Chat/Group/DialogStateTest. Verified fixes — G01 G02 G11.

### wirechat.chat.group.links.send

**Search for recipients and share** · Links or Show → modal. `app/Livewire/Chat/Group/Links/Send.php` extends `Concerns/ModalComponent`. View `resources/views/livewire/chat/group/links/send.blade.php`.

- Public fields — `conversation`, `invite`, `group`, `users`, `search`, `selectedMembers`, `panel`, `wirechatViewer`, `forceClose`, `skipModals`, `destroySkipped`. Class-local internal fields — `authParticipant`, `searchParticipants`. Computed — `panel`.
- Direct callable methods — `toggleMember`, `save`. Hooks — `updatedSearch`, `mount`, `bootHasPanel`, `dehydrateHasPanel`, `mountHasPanel`, `hydrateHasPanel`, `hydrateReauthorizesDialog`, `updatingSearch`, `callHandlesWirechatActionErrors`, `exceptionHandlesWirechatActionErrors`.
- Listens — —. Emits — `closeWirechatModal`, `refresh-chats`, `wirechat-toast`.
- Authorization — Current panel, invite context, eligible morph identities, messaging policy, quota. Dependencies — ResolvesPanelSearchResults, LoadsSearchParticipants, RateLimitsActions. Traits — `HandlesWirechatActionErrors`, `ChecksInviteContext`, `HasPanel`, `LoadsSearchParticipants`, `RateLimitsActions`, `ReauthorizesDialog`, `ResolvesPanelSearchResults`.
- Coverage — Chat/Group/InviteFeatureTest, Chat/Group/DialogStateTest. Verified fixes — G01–G04 G08.

### wirechat

**Embedded list and selected chat** · Host → Chats/Chats, Chat/Chat and Chat/Drawer. `app/Livewire/Widgets/Wirechat.php` extends `Component`. View `resources/views/livewire/widgets/wire-chat.blade.php`.

- Public fields — `activeWirechatWidgetComponent`, `selectedConversationId`, `widgetComponents`, `chatsClass`, `chatsStyles`, `chatClass`, `chatStyles`, `panel`, `wirechatViewer`, `class`, `styles`. Class-local internal fields — `mountedChatKey`. Computed — `panel`.
- Direct callable methods — `getChatsUiClass`, `getChatsUiStyles`, `getChatUiClass`, `getChatUiStyles`, `resetState`, `openChatWidget`, `destroyChatWidget`, `closeChatWidget`. Hooks — `hydrateActiveWirechatWidgetComponent`, `updatedSelectedConversationId`, `mount`, `bootHasPanel`, `dehydrateHasPanel`, `mountHasPanel`, `hydrateHasPanel`, `callResolvesComponentArguments`.
- Listens — `closeChatWidget`, `destroyChatWidget`, `open-chat`, `openChatWidget`. Emits — `activeChatWidgetComponentChanged`.
- Authorization — First access can render empty, later access enforced, keyed child rechecked. Dependencies — PanelRegistry, Access, ResolvesComponentArguments. Traits — `HasPanel`, `InteractsWithUI`, `ResolvesComponentArguments`.
- Coverage — WireChatTest, ShellLifecycleTest, PanelLifecycleTest. Verified fixes — A01 A02 W01 W03–W06.

### app.settings.profile

**Edit local name and avatar** · Settings index in the list drawer. `app/Livewire/Account/Profile.php` extends `Chats/Settings/SettingsPage`. View `app/views/settings/profile.blade.php`.

- Public fields — `name`, `owner`, `version`, `panel`, `wirechatViewer`, `widget`, `forceClose`, `skipModals`, `destroySkipped`. Class-local internal fields — —. Computed — `panel`.
- Direct callable methods — `save`. Hooks — `mount`, `hydrate`, `bootHasPanel`, `dehydrateHasPanel`, `mountHasPanel`, `hydrateHasPanel`, `callWidget`, `callHandlesWirechatActionErrors`, `exceptionHandlesWirechatActionErrors`.
- Listens — —. Emits — `wc-profile-updated`.
- Authorization — App verified owner and version, photo token. Dependencies — UpdateProfile, ProfilePhoto. Traits — `HandlesWirechatActionErrors`, `HasPanel`, `Widget`.
- Coverage — Application/SettingsTest, Application/ProfilePhotoTest. Verified fixes — A01 W08.

## Abstract and test-only components

`Wirechat\Wirechat\Livewire\Concerns\ModalComponent` and `Wirechat\Wirechat\Livewire\Chats\Settings\SettingsPage` are abstract. Neither has a standalone view, route or alias. The first provides the fluent closing and event protocol, including null JSON serialization. The second requires authentication and panel settings on mount and every update.

The following fixtures are isolated to the test process and excluded from production counts. A subclass inherits the production entry above except for the differences recorded below. A missing alias means a class-based test mount.

| Fixture | Base | Under tests/ | Purpose and status |
|---|---|---|---|
| `ChatWithSendHook` | `Chat` | `Feature/Chat/AttachmentSendTest.php` | Chat with a protected message-created hook to check ordering and rollback. Same view and authorization. |
| `HostChat` | `Chat` | `Feature/HostOverrideTest.php` | Overrides render to exercise the shipped view, component data, inherited properties and policy checks. |
| `HostInfo` | `Info` | `Feature/HostOverrideTest.php` | Overrides render to exercise the shipped view, component data, inherited properties and policy checks. |
| `HostCreate` | `Create` | `Feature/HostOverrideTest.php` | Overrides render to exercise the shipped view, component data, inherited properties and policy checks. |
| `HostAddMembers` | `AddMembers` | `Feature/HostOverrideTest.php` | Overrides render to exercise the shipped view, component data, inherited properties and policy checks. |
| `HostMembers` | `Members` | `Feature/HostOverrideTest.php` | Overrides render to exercise the shipped view, component data, inherited properties and policy checks. |
| `HostRequests` | `Requests` | `Feature/HostOverrideTest.php` | Overrides render to exercise the shipped view, component data, inherited properties and policy checks. |
| `HostSecurity` | `SecurityPrivacy` | `Feature/HostOverrideTest.php` | Overrides render to exercise the shipped view, component data, inherited properties and policy checks. |
| `HostDeletedGroupInfo` | `HostInfo` | `Feature/HostOverrideTest.php` | HostInfo with loseGroup to exercise a removed relation. |
| `HostOwnValue` | `SecurityPrivacy` | `Feature/HostOverrideTest.php` | Overrides render to exercise the shipped view, component data, inherited properties and policy checks. |
| `HostNewGroup` | `NewGroup` | `Feature/HostOverrideTest.php` | Overrides render to exercise the shipped view, component data, inherited properties and policy checks. |
| `WirechatUnsafeModalTestComponent` | `Component` | `Feature/ModalTest.php` | wirechat.tests.unsafe-modal, inline render only. A non-modal target must be refused. |
| `SecurityHostComponent` | `Component` | `Feature/Security/AccessControlTest.php` | security-host-component. Untrusted who field, inline render, non-modal target denied. |
| `SecondPassFluentDialog` | `ModalComponent` | `Feature/Security/SecondPassTest.php` | second-pass-fluent-dialog. Nullable test user and finish action check that fluent dialog returns do not serialize model attributes. |
| `HostSettingsIndex` | `Index` | `Feature/SettingsWindowTest.php` | Index with a render override for the host profile label. Same settings guards. Also registered as host.settings.index in its reuse case. |
| `AbstractShellDialog` | `ModalComponent` | `Feature/ShellLifecycleTest.php` | host.abstract-dialog. Abstract, refused by the host before resolution. |
| `WirechatShellDialog` | `ModalComponent` | `Feature/ShellLifecycleTest.php` | host.shell-dialog, inline view. Locked section, nullable tab enum and conversation. A synthetic modal without a host policy exercises argument binding and reuse. |
| `IslandProbe` | `Component` | `Fixtures/Islands/IslandProbe.php` | Isolated island fixture. input and revision, internal trace, computed label, advance, save, restricted, acknowledge, refreshIncluded and with. Traces mount, hydrate, updatedInput, rendering, rendered and dehydrate in Fixtures/Islands/views. Used by Rendering tests. |
| `ScaledConversations` | `Chats` | `Performance/ScaleTest.php` | List with a mount depth argument, same search and list view. Performance probe only. |
| `LoadingExperiment` | `Component` | `Performance/ScaleTest.php` | Synthetic strategy and member collection, mount and inline render. Compares lazy behavior without production routing. |
