# 04 • Public methods and supported calls

## Counting rules

`surface.php` loads Composer, reflects the exact component classes and asks Livewire's `Drawer/Utils::getPublicMethodsDefinedBySubClass` for its method list. The tables count one declaration per defining file and method name, including inherited traits. The same method on two independent classes counts twice. Static methods and the shared `Livewire\Component` implementation do not count as actions.

The 273 declarations contain 218 non-static candidates after subtracting `render` and `with`, per `Mechanisms/HandleComponents/HandleComponents::callMethods`. Livewire adds `__dispatch` separately. `SupportEvents` resolves only a registered listener. Class-level `#[On]` refreshes are framework events, without a new declared action. See the [Livewire action guide](https://livewire.laravel.com/docs/4.x/actions), [event catalog](06-event-catalog.md) and [lifecycle order](03-lifecycle-hooks.md).

**113 application interactions** comprise 84 actions, 25 handlers and 4 compatibility methods. **150 dispatch candidates after name and attribute checks** also include 11 extension methods, 10 framework helpers, 11 upload or pagination calls and 5 trait hook names. These 150 declarations occur 514 times across concrete classes. Passing the name check alone does not ensure the required types, authorization or state. In particular two exception hooks require an actual Throwable. No caller should treat them as package actions.

| Definition relative to app/Livewire or installed Livewire | Classification | Browser dispatch | Methods |
|---|---|---|---|
| `Account/Profile` | Action | Candidate | `save` |
| `Account/Profile` | Framework | Excluded | `render` |
| `Account/Profile` | Hook | Lifecycle restriction | `mount` |
| `Chat/Chat` | Action | Candidate | `acceptMessageRequest`, `cancelEditingMessage`, `clearConversation`, `deleteConversation`, `deleteForEveryone`, `deleteForMe`, `dismissMessageRequest`, `downloadMessageAttachment`, `exitConversation`, `finalizeConversationState`, `handleOpenChat`, `loadLatestWindow`, `loadNewer`, `loadOlder`, `reactToMessage`, `removeReply`, `resetAttachmentErrors`, `resyncConversation`, `sendLike`, `sendMessage`, `setReply`, `startEditingMessage`, `updateMessage` |
| `Chat/Chat` | Computed | Computed restriction | `auth` |
| `Chat/Chat` | Event | Candidate | `appendNewMessage`, `handleMessageRequestUpdated`, `jumpToMessage`, `refreshChangedMessage`, `removeDeletedMessage` |
| `Chat/Chat` | Extension | Candidate | `canPostMessages`, `canSendMessage` |
| `Chat/Chat` | Framework | Candidate | `getListeners`, `messages`, `placeholder` |
| `Chat/Chat` | Framework | Excluded | `render` |
| `Chat/Chat` | Hook | Lifecycle restriction | `hydrate`, `hydrateLoadedMessages`, `mount`, `updatedFiles`, `updatedMedia` |
| `Chat/Chat` | Legacy | Candidate | `loadMessages`, `loadMore` |
| `Chat/Drawer` | Action | Candidate | `resetState`, `returnToDialog` |
| `Chat/Drawer` | Event | Candidate | `destroyChatDrawer`, `openChatDrawer` |
| `Chat/Drawer` | Framework | Excluded | `render` |
| `Chat/Drawer` | Static API | Excluded | `modalAttributes` |
| `Chat/Group/Info` | Action | Candidate | `deleteGroup`, `deletePhoto`, `exitConversation`, `saveDescription`, `updateGroupName` |
| `Chat/Group/Info` | Event | Candidate | `participantsCountUpdated` |
| `Chat/Group/Info` | Framework | Candidate | `messages`, `placeholder` |
| `Chat/Group/Info` | Framework | Excluded | `render` |
| `Chat/Group/Info` | Hook | Lifecycle restriction | `mount`, `updatedDescription`, `updatedPhoto` |
| `Chat/Group/Info` | Static API | Excluded | `closeModalOnEscapeIsForceful` |
| `Chat/Group/Join/Lobby` | Action | Candidate | `proceed` |
| `Chat/Group/Join/Lobby` | Framework | Excluded | `render` |
| `Chat/Group/Join/Lobby` | Hook | Lifecycle restriction | `hydrate`, `mount` |
| `Chat/Group/Join/Lobby` | Static API | Excluded | `modalAttributes` |
| `Chat/Group/Join/Requests` | Action | Candidate | `approve`, `approveAll`, `dismiss`, `dismissAll`, `loadMore` |
| `Chat/Group/Join/Requests` | Framework | Excluded | `render` |
| `Chat/Group/Join/Requests` | Hook | Lifecycle restriction | `mount` |
| `Chat/Group/Join/Requests` | Static API | Excluded | `modalAttributes` |
| `Chat/Group/Links/Create` | Action | Candidate | `createLink` |
| `Chat/Group/Links/Create` | Framework | Excluded | `render` |
| `Chat/Group/Links/Create` | Hook | Lifecycle restriction | `mount` |
| `Chat/Group/Links/Create` | Static API | Excluded | `modalAttributes` |
| `Chat/Group/Links/Links` | Action | Candidate | `resetLink` |
| `Chat/Group/Links/Links` | Framework | Excluded | `render` |
| `Chat/Group/Links/Links` | Hook | Lifecycle restriction | `mount` |
| `Chat/Group/Links/Links` | Static API | Excluded | `modalAttributes` |
| `Chat/Group/Links/ListLinks` | Action | Candidate | `loadMore` |
| `Chat/Group/Links/ListLinks` | Framework | Excluded | `render` |
| `Chat/Group/Links/ListLinks` | Hook | Lifecycle restriction | `mount` |
| `Chat/Group/Links/Send` | Action | Candidate | `save`, `toggleMember` |
| `Chat/Group/Links/Send` | Framework | Excluded | `render` |
| `Chat/Group/Links/Send` | Hook | Lifecycle restriction | `mount`, `updatedSearch` |
| `Chat/Group/Links/Send` | Static API | Excluded | `modalAttributes` |
| `Chat/Group/Links/Show` | Action | Candidate | `revokeLink` |
| `Chat/Group/Links/Show` | Framework | Excluded | `render` |
| `Chat/Group/Links/Show` | Hook | Lifecycle restriction | `mount` |
| `Chat/Group/Links/Show` | Static API | Excluded | `modalAttributes` |
| `Chat/Group/Members/AddMembers` | Action | Candidate | `save`, `toggleMember` |
| `Chat/Group/Members/AddMembers` | Framework | Excluded | `render` |
| `Chat/Group/Members/AddMembers` | Hook | Lifecycle restriction | `mount`, `updatedSearch` |
| `Chat/Group/Members/AddMembers` | Static API | Excluded | `closeModalOnEscape`, `closeOnClickAway`, `modalAttributes` |
| `Chat/Group/Members/Banned` | Action | Candidate | `liftBan` |
| `Chat/Group/Members/Banned` | Framework | Excluded | `render` |
| `Chat/Group/Members/Banned` | Hook | Lifecycle restriction | `mount`, `updatedSearch` |
| `Chat/Group/Members/Banned` | Static API | Excluded | `modalAttributes` |
| `Chat/Group/Members/Members` | Action | Candidate | `banMember`, `dismissAdmin`, `loadMore`, `makeAdmin`, `removeFromGroup`, `sendMessage` |
| `Chat/Group/Members/Members` | Extension | Candidate | `canMessageParticipant` |
| `Chat/Group/Members/Members` | Framework | Excluded | `render` |
| `Chat/Group/Members/Members` | Hook | Lifecycle restriction | `mount`, `updatedSearch` |
| `Chat/Group/Members/Members` | Legacy | Candidate | `blockMember` |
| `Chat/Group/Members/Members` | Static API | Excluded | `closeModalOnClickAway`, `closeModalOnEscape` |
| `Chat/Group/Members/PastMembers` | Action | Candidate | `loadMore` |
| `Chat/Group/Members/PastMembers` | Framework | Excluded | `render` |
| `Chat/Group/Members/PastMembers` | Hook | Lifecycle restriction | `mount`, `updatedSearch` |
| `Chat/Group/Members/PastMembers` | Static API | Excluded | `modalAttributes` |
| `Chat/Group/Permissions` | Framework | Excluded | `render` |
| `Chat/Group/Permissions` | Hook | Lifecycle restriction | `mount`, `updating` |
| `Chat/Group/Permissions` | Static API | Excluded | `closeModalOnEscape`, `closeModalOnEscapeIsForceful`, `modalAttributes` |
| `Chat/Info` | Action | Candidate | `deleteChat` |
| `Chat/Info` | Framework | Candidate | `placeholder` |
| `Chat/Info` | Framework | Excluded | `render` |
| `Chat/Info` | Hook | Lifecycle restriction | `mount` |
| `Chat/Info` | Static API | Excluded | `closeModalOnEscapeIsForceful` |
| `Chats/Chats` | Action | Candidate | `loadMore`, `pendingMessageRequestsCount` |
| `Chats/Chats` | Computed | Computed restriction | `auth`, `conversations`, `searchSessionScope` |
| `Chats/Chats` | Event | Candidate | `chatDeleted`, `chatExited`, `hardRefresh`, `refreshChats`, `refreshComponent`, `refreshLoadedChats` |
| `Chats/Chats` | Framework | Candidate | `getListeners` |
| `Chats/Chats` | Framework | Excluded | `render` |
| `Chats/Chats` | Hook | Lifecycle restriction | `hydrate`, `mount`, `updatedSearch`, `updatedSelectedConversationId` |
| `Chats/ChatsDrawer` | Action | Candidate | `resetState`, `returnToDialog` |
| `Chats/ChatsDrawer` | Event | Candidate | `destroyChatListDrawer`, `openChatListDrawer` |
| `Chats/ChatsDrawer` | Framework | Excluded | `render` |
| `Chats/ChatsDrawer` | Static API | Excluded | `modalAttributes` |
| `Chats/Requests` | Action | Candidate | `openConversation`, `setActiveTab` |
| `Chats/Requests` | Computed | Computed restriction | `auth`, `currentEmptyState`, `currentRequests`, `hasRequests`, `incomingRequests`, `outgoingRequests` |
| `Chats/Requests` | Event | Candidate | `refreshFromJs`, `refreshFromNotify`, `refreshRequests` |
| `Chats/Requests` | Framework | Candidate | `getListeners` |
| `Chats/Requests` | Framework | Excluded | `render` |
| `Chats/Requests` | Hook | Lifecycle restriction | `hydrate`, `mount` |
| `Chats/Requests` | Static API | Excluded | `modalAttributes` |
| `Chats/Settings/Index` | Framework | Excluded | `render` |
| `Chats/Settings/Notifications` | Action | Candidate | `toggleNotificationSetting` |
| `Chats/Settings/Notifications` | Framework | Excluded | `render` |
| `Chats/Settings/Notifications` | Hook | Lifecycle restriction | `mount` |
| `Chats/Settings/SecurityPrivacy` | Action | Candidate | `toggleGroupsCanAddMe`, `toggleReadReceipts` |
| `Chats/Settings/SecurityPrivacy` | Framework | Excluded | `render` |
| `Chats/Settings/SecurityPrivacy` | Hook | Lifecycle restriction | `mount` |
| `Chats/Settings/SettingsPage` | Hook | Lifecycle restriction | `hydrate`, `mount` |
| `Chats/Settings/SettingsPage` | Static API | Excluded | `modalAttributes` |
| `Concerns/HandlesWirechatActionErrors` | Hook | Hook name only | `callHandlesWirechatActionErrors`, `exceptionHandlesWirechatActionErrors` |
| `Concerns/HasPanel` | Computed | Computed restriction | `panel` |
| `Concerns/HasPanel` | Extension | Candidate | `initializePanel` |
| `Concerns/HasPanel` | Hook | Hook name only | `exceptionHasPanel` |
| `Concerns/HasPanel` | Hook | Lifecycle restriction | `bootHasPanel`, `dehydrateHasPanel`, `hydrateHasPanel`, `mountHasPanel` |
| `Concerns/InteractsWithAttachmentDownloads` | Action | Candidate | `download` |
| `Concerns/InteractsWithUI` | Extension | Candidate | `getUiClass`, `getUiStyles` |
| `Concerns/ModalComponent` | Action | Candidate | `closeChatDrawer`, `closeChatListDrawer`, `closeModalWithEvents`, `closeWirechatModal`, `destroySkippedModals`, `forceClose`, `skipPreviousModals` |
| `Concerns/ModalComponent` | Framework | Candidate | `jsonSerialize` |
| `Concerns/ModalComponent` | Legacy | Candidate | `skipPreviousModal` |
| `Concerns/ModalComponent` | Static API | Excluded | `modalAttributes` |
| `Concerns/ReauthorizesDialog` | Hook | Lifecycle restriction | `hydrateReauthorizesDialog` |
| `Concerns/ReceivesLiveUpdates` | Event | Candidate | `syncLiveState` |
| `Concerns/ResolvesComponentArguments` | Hook | Hook name only | `callResolvesComponentArguments` |
| `Concerns/ResolvesComponentArguments` | PHP only | Package denies | `getPublicPropertyTypes`, `resolveComponentProps` |
| `Concerns/ResolvesPanelSearchResults` | Hook | Lifecycle restriction | `updatingSearch` |
| `Concerns/Widget` | Action | Candidate | `closeChat`, `navigateToChat`, `openChat` |
| `Concerns/Widget` | Extension | Candidate | `isWidget` |
| `Concerns/Widget` | Hook | Hook name only | `callWidget` |
| `Concerns/Widget` | PHP only | Package denies | `handleComponentTermination` |
| `Livewire/HandlesPagination` | Livewire | Candidate | `getPage`, `gotoPage`, `nextPage`, `previousPage`, `queryStringHandlesPagination`, `resetPage`, `setPage` |
| `Livewire/WithFileUploads` | Livewire | Candidate | `_finishUpload`, `_removeUpload`, `_startUpload`, `_uploadErrored` |
| `Modals/Concerns/ManagesDialogStack` | Hook | Lifecycle restriction | `hydrateManagesDialogStack` |
| `Modals/Modal` | Action | Candidate | `resetState`, `returnToDialog` |
| `Modals/Modal` | Event | Candidate | `destroyWirechatModal`, `openWirechatModal` |
| `Modals/Modal` | Framework | Excluded | `render` |
| `New/Chat` | Action | Candidate | `createConversation` |
| `New/Chat` | Framework | Excluded | `render` |
| `New/Chat` | Hook | Lifecycle restriction | `mount`, `updatedSearch` |
| `New/Chat` | Static API | Excluded | `modalAttributes` |
| `New/Group` | Action | Candidate | `addMember`, `create`, `deletePhoto`, `removeMember`, `toggleMember`, `validateDetails` |
| `New/Group` | Framework | Candidate | `messages` |
| `New/Group` | Framework | Excluded | `render` |
| `New/Group` | Hook | Lifecycle restriction | `mount`, `updatedSearch` |
| `New/Group` | Static API | Excluded | `modalAttributes` |
| `Pages/Chat` | Framework | Excluded | `render` |
| `Pages/Chat` | Hook | Lifecycle restriction | `mount` |
| `Pages/Chats` | Framework | Excluded | `render` |
| `Widgets/Wirechat` | Action | Candidate | `resetState` |
| `Widgets/Wirechat` | Event | Candidate | `closeChatWidget`, `destroyChatWidget`, `openChatWidget` |
| `Widgets/Wirechat` | Extension | Candidate | `getChatUiClass`, `getChatUiStyles`, `getChatsUiClass`, `getChatsUiStyles` |
| `Widgets/Wirechat` | Framework | Excluded | `render` |
| `Widgets/Wirechat` | Hook | Lifecycle restriction | `hydrateActiveWirechatWidgetComponent`, `mount`, `updatedSelectedConversationId` |
| `Widgets/Wirechat` | Static API | Excluded | `modalAttributes` |

## Decisions on helper methods

- In `Features/SupportLifecycleHooks`, direct boot, mount, hydrate, dehydrate and property hooks are refused. `Features/SupportComputed/BaseComputed::call` refuses direct computed calls. `ClientCallSurfaceTest` checks four hook names and three computed values, plus browser termination and PHP termination. `ShellLifecycleTest` checks the other two PHP-only helpers. `initializePanel` remains callable for consumers, but cannot change panel on an update.
- The three `call…` methods check a method name or record the current request's toast context. They run again for each action. They do not confer permission. Exception hooks retain required framework signatures. The placeholder, translation and listener methods return skeleton views, translated rules or the current scoped listener map. `ModalComponent::jsonSerialize` returns null, including when a fluent action returns the dialog.
- Presentation helpers return host styles or booleans. A supplied participant must match the actor and conversation for posting. A peer lookup must match the member dialog's group. Neither response grants write permission. `getListeners` is also read at render time. Rendering broadcast-disabled components produces no Echo targets.
- `WithPagination` contributes seven methods to Chat and Members. Their current message and member queries use independent cursor or loaded-id state. `WithFileUploads` supplies four methods on Chat, Group Info and New Group as well as Members, AddMembers and Permissions. The last three have no stock file inputs. These inherited integrations have been retained for published views and subclasses, as recorded in `docs/livewire/PROGRESS.md`. A temporary transfer by itself never saves an attachment.

## Action checks and effects

For each group below, [01](01-component-inventory.md) gives the concrete authorization and tests. [13](13-authorization-review.md) records guard and failure semantics. A normal action renders its owner unless redirected, specifically scoped or marked below. The class hooks recheck feature and user access before a deferred field can be persisted. Use [05](05-main-chat-review.md) for all chat writes, signals, history, idempotency and composer controls.

| Entry points | Input and authority | Result and duplicate handling |
|---|---|---|
| Chats list, count and refresh methods | Locked cursor, normalized search, feature and user scope, optional conversation id | Load after the last ordered tuple, rebuild visible depth, remove an id or reset to the first page. Count reads both directions. Ignore irrelevant signals without suppressing a bundled mutation. |
| Requests tabs, refresh and open | Enum, current pending request and conversation access. Event hints cannot grant access. | Recompute affected request lists, select the non-empty tab when needed, navigate or stay put. |
| Settings and profile | Known switch, enabled parent preference, current Eloquent owner. Local name and photo changes use the versioned app service. | Persist intended display value and re-read settings. Closing the window is separate from changing a value. Profile conflicts return errors. |
| New chat and group | Resolve the model and key through the current search. Recheck create, contact and group-add rules, limits and selection. | Resolve or create a conversation or request, or create a group with photo cleanup, close and navigate. Rate limits and existing relationship checks complement disabled controls. |
| Group metadata and deletion | Current group, membership, edit or owner rights, uploaded image, validated text | Update or remove the cover, save changed details, refresh relevant list, or terminate a deleted or exited group. Participant count signals re-read authoritative state. |
| Member search and load, add, remove, ban, restore, roles and direct chat | Group-scoped participant or selected morph and key, current role, target, privacy and capacity | Page with stable identity. Admin actions set the requested role, refresh the same dialog, omit its first HTML only on standalone calls. Member changes signal the group. Direct chat uses the current contact policy. |
| Permissions | GroupPermission field and real boolean on updating, transaction and locked current participant | Store one permitted setting, refresh invite UI. Re-read persisted state on lock failure. No separate save action. |
| Create, list, reset, show, revoke and share invites | Feature, group, scoped invite or token, allowed presets, recipient state and quota | Issue or revoke a link, load the next page, send to eligible recipients. New list content rechecks manageInvites on render. Revoked or expired targets stop. |
| Lobby and request decisions | Current token or group-bound request, applicant state, invitation policy and capacity | Join, redirect, request review or report a blocked join. Review operates on still-pending rows. Approval and dismissal recheck the role and locked state. |
| Info, modal, drawer and widget methods | Locked host stack. Validate shape, allowed class and arguments. Built-ins and settings recheck the viewer on reuse. Widget chooses the registered chat only. | Open by stable key, navigate back, remove a matching entry or reset. Stale destruction cannot replace the active selection. Closing helpers and arbitrary host events are UI signals. Receiving components authorize independently. |
| Widget navigation and downloads | Configured route, authorized target on entry. Downloads require current panel, scoped attachment, membership and visibility. | Navigate internally or redirect through panel configuration. Both file actions return response effects. 4.4.13 skips the root when all calls in the entry are renderless. Missing stored files give 404. |
| Shared live updates | Filter scope strings, guard refresh and rendering independently, reject ambiguous passive requests | No changes to draft or account ownership. Close stale dialogs when permitted. Ordinary mutations keep the appropriate exception path. |

HTTP failures, active policy denials, validation, translation and concurrency handling differ deliberately. There is no global suppression, new service layer or implied exactly-once guarantee for every button.
