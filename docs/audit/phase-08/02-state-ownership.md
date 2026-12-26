# 02 • State ownership

[Inventory](01-component-inventory.md) enumerates uses by class. This register counts declarations once at the defining class or trait, including inherited vendor pagination. Reflection on the installed classes found **172 public instance fields**, **296 placements** on the 29 concrete classes and **130 locked declarations**. It excludes static configuration and Livewire's own Component base. See [the read-only reflection probe](surface.php) and [size measurements](11-hydration-readiness.md).

## How to read the table

A locked field survives requests and may change through a checked PHP operation or mount argument. Its value is visible in the component snapshot. See [Livewire locked properties](https://livewire.laravel.com/docs/4.x/attribute-locked) and [properties](https://livewire.laravel.com/docs/4.x/properties). A writable field can arrive in an update even if no shipped input binds it. The role explains why the property crosses that boundary.

* Input, upload and session carry data the user supplies. Only the list filter uses `#[Session]`. Profile and chat settings persist through host and package models respectively.
* Identity, context and parent are selected on the server or supplied by the embedding component. Model restoration protects a key but does not check the current user's right to use it.
* Derived and sync support display or decisions about refreshing. Page carries the current ordered window. UI carries temporary navigation or selections. URL denotes the vendor paginator integration.
* Compatibility marks an internal detail retained for published templates or old component calls. It does not drive a privileged decision. Moving these fields out of public state needs an explicit compatibility check in Phase 09.

An asterisk after a type means that no PHP declaration default exists. Route or nested parameters supply conversation, invite and token, the primary-link resolver supplies the main invite, profile mount sets owner and version, and initial count and cursor methods initialize totalMembersCount and canLoadMore. Untyped fields appear as `mixed`. Internal per-request state follows the table.

| Owner under app/Livewire | Field and type | Role | Updates | Why retained and how checked |
|---|---|---|---|---|
| `Account/Profile` | `name` `mixed` | Input | Writable | Profile normalizes spacing and validates the name before UpdateProfile. The cropped photo is an action argument, never a public upload. |
| `Account/Profile` | `owner` `string` *, `version` `string` * | Identity | Locked | Host account key and optimistic version. Profile rechecks the verified App user and UpdateProfile rejects stale writes. |
| `Chat/Chat` | `TYPE` `mixed` | Compatibility | Locked | Older bindings may refer to this field. Neither selects a model nor determines the current history size. |
| `Chat/Chat` | `anchorId` `?int`, `canLoadNewer` `bool`, `canLoadOlder` `bool`, `newerCreatedAt` `?string`, `newerId` `?int`, `olderCreatedAt` `?string`, `olderId` `?int` | Page | Locked | Stable timestamp and key for bidirectional history. Rebuild endpoints on merge, jump, visibility change and clear. |
| `Chat/Chat` | `authParticipant` `Participant\|Model\|null`, `receiver` `mixed`, `receiverParticipant` `Participant\|Model\|null` | Context | Locked | Restored models for the header, request flow and peer display. Recheck the actor and posting rights before sending or editing. |
| `Chat/Chat` | `body` `mixed`, `editBody` `string` | Input | Writable | Deferred composer or editor text. Validate string, presence and panel length at submission. A reply is optional. Do not copy drafts to session or URL. |
| `Chat/Chat` | `canLoadMore` `bool` * | Compatibility | Writable | Mirror of canLoadOlder for legacy buttons. The query checks the actual locked endpoint. |
| `Chat/Chat` | `canRespondToMessageRequest` `bool`, `hasPendingOutgoingMessageRequest` `bool` | Derived | Locked | Message request presentation. Resolve current pending records for admission, dismissal and rate limits. |
| `Chat/Chat` | `chunk` `int` | Parent | Locked | History page size chosen at mount. The current bounded window permits a full page on each side of a jump. |
| `Chat/Chat` | `conversation` `mixed`, `conversationId` `mixed` | Identity | Locked | Route, mount or dialog context. Membership and panel policy still required. Chat keeps both the model and stable id for refresh after deletion. |
| `Chat/Chat` | `editingMessageId` `?int`, `replyMessage` `mixed` | Identity | Locked | Selected in this conversation. Scope the target again after hydration and enforce the action policy. Cancel clears only the applicable mode. |
| `Chat/Chat` | `files` `array`, `media` `array` | Upload | Writable | Temporary files only. Check availability and validation at the relevant upload or write, respect disk and panel policy. Reset on success or explicit removal. |
| `Chat/Chat` | `liveSignature` `?string` | Sync | Locked | View-specific digest used for render decisions. It grants no permissions and has no shared cache. |
| `Chat/Chat` | `loadedMessages` `mixed` | Page | Locked | MessageWindow retains day buckets and keys. Read visible rows under the authorized conversation before rendering. Discard missing rows. |
| `Chat/Chat` | `paginate_var` `int` | Compatibility | Writable | Older bindings may refer to this field. Neither selects a model nor determines the current history size. |
| `Chat/Chat` | `sendAttempt` `?string` | Sync | Locked | Retry identity combined with conversation, participant, quote, text and filenames in the send key. Rotate on success. |
| `Chat/Chat` | `totalMessageCount` `mixed` | Derived | Locked | Compatibility count set on open, resync and clear. Cursor probes decide whether another page exists. |
| `Chat/Drawer` | `activeDrawerComponent` `?string` | Identity | Locked | Active key in a server-owned stack. Verify the key before restoring or deleting a child. |
| `Chat/Drawer` | `drawerComponents` `array` | Context | Locked | Resolved class, mount arguments and presentation attributes. Recheck access and ownership on reuse. Host parameters must be safe to serialize. |
| `Chat/Drawer` | `panel` `?string` | Context | Locked | Registered panel id. Re-resolve the guard, current registry selection and model-level access at request time. An optional drawer panel binds the shell to its opener. |
| `Chat/Group/Info` | `conversation` `Conversation` * | Identity | Locked | Route, mount or dialog context. Membership and panel policy still required. Chat keeps both the model and stable id for refresh after deletion. |
| `Chat/Group/Info` | `cover_url` `mixed`, `pendingJoinRequestsCount` `int`, `totalParticipants` `mixed` | Derived | Locked | Prepared group display and count fields. Refresh from affected relations. An event count is not trusted as membership. |
| `Chat/Group/Info` | `description` `mixed`, `groupName` `mixed` | Input | Writable | Group text validated on create or save. Only a current member with the relevant permission may change existing details. |
| `Chat/Group/Info` | `group` `mixed` | Context | Locked | Derived from the authorized conversation. Resolve current roles and group rules before writes. An invitation preview uses its target instead of requiring membership. |
| `Chat/Group/Info` | `photo` `mixed` | Upload | Writable | Temporary files only. Check availability and validation at the relevant upload or write, respect disk and panel policy. Reset on success or explicit removal. |
| `Chat/Group/Info` | `storedDetails` `array` | Sync | Locked | Last saved name and description distinguish in-progress edits from fields safe to refresh. |
| `Chat/Group/Join/Lobby` | `conversation` `?Conversation` | Identity | Locked | Route, mount or dialog context. Membership and panel policy still required. Chat keeps both the model and stable id for refresh after deletion. |
| `Chat/Group/Join/Lobby` | `group` `?Group` | Context | Locked | Derived from the authorized conversation. Resolve current roles and group rules before writes. An invitation preview uses its target instead of requiring membership. |
| `Chat/Group/Join/Lobby` | `hasPendingJoinRequest` `bool`, `isMember` `bool`, `joinBlocked` `bool`, `requiresApproval` `bool` | Derived | Locked | Lobby projection. Refresh the viewer state on admission and recheck invitation limits inside the write. |
| `Chat/Group/Join/Lobby` | `invite` `?Invite`, `token` `string` * | Identity | Locked | An invitation is visible to the authorized recipient. Check active state, panel and polymorphic target, plus token on lobby admission. Keep out of metrics. |
| `Chat/Group/Join/Requests` | `conversation` `Conversation` * | Identity | Locked | Route, mount or dialog context. Membership and panel policy still required. Chat keeps both the model and stable id for refresh after deletion. |
| `Chat/Group/Join/Requests` | `group` `mixed` | Context | Locked | Derived from the authorized conversation. Resolve current roles and group rules before writes. An invitation preview uses its target instead of requiring membership. |
| `Chat/Group/Join/Requests` | `hasMoreRequests` `bool`, `loadedRequestIds` `array`, `visibleRequestCount` `int` | Page | Locked | Review window of pending rows. Requery by group, authorization and current status. Bulk operations also visit rows outside the window. |
| `Chat/Group/Links/Create` | `conversation` `Conversation` * | Identity | Locked | Route, mount or dialog context. Membership and panel policy still required. Chat keeps both the model and stable id for refresh after deletion. |
| `Chat/Group/Links/Create` | `expiryPreset` `string`, `name` `string`, `usagePreset` `string` | Input | Writable | Optional name and supported expiry and use choices for the invite. Validate before persisting. |
| `Chat/Group/Links/Create` | `group` `mixed` | Context | Locked | Derived from the authorized conversation. Resolve current roles and group rules before writes. An invitation preview uses its target instead of requiring membership. |
| `Chat/Group/Links/Links` | `conversation` `Conversation` * | Identity | Locked | Route, mount or dialog context. Membership and panel policy still required. Chat keeps both the model and stable id for refresh after deletion. |
| `Chat/Group/Links/Links` | `group` `mixed` | Context | Locked | Derived from the authorized conversation. Resolve current roles and group rules before writes. An invitation preview uses its target instead of requiring membership. |
| `Chat/Group/Links/Links` | `invite` `Invite` * | Identity | Locked | An invitation is visible to the authorized recipient. Check active state, panel and polymorphic target, plus token on lobby admission. Keep out of metrics. |
| `Chat/Group/Links/ListLinks` | `conversation` `Conversation` * | Identity | Locked | Route, mount or dialog context. Membership and panel policy still required. Chat keeps both the model and stable id for refresh after deletion. |
| `Chat/Group/Links/ListLinks` | `perPage` `int` | Page | Locked | Dialog-specific paging controls. New search resets the corresponding page or projection. Do not accept client page sizes. |
| `Chat/Group/Links/Send` | `conversation` `Conversation` * | Identity | Locked | Route, mount or dialog context. Membership and panel policy still required. Chat keeps both the model and stable id for refresh after deletion. |
| `Chat/Group/Links/Send` | `group` `mixed` | Context | Locked | Derived from the authorized conversation. Resolve current roles and group rules before writes. An invitation preview uses its target instead of requiring membership. |
| `Chat/Group/Links/Send` | `invite` `Invite` * | Identity | Locked | An invitation is visible to the authorized recipient. Check active state, panel and polymorphic target, plus token on lobby admission. Keep out of metrics. |
| `Chat/Group/Links/Send` | `search` `mixed` | Input | Writable | Filter for this dialog only. Type-check and use the panel lookup or scoped member search. Never infer action rights from a result. |
| `Chat/Group/Links/Send` | `selectedMembers` `mixed` | UI | Locked | Server-managed selection. Toggle by morph type and key. Resolve fresh candidates and current rules again on submission. |
| `Chat/Group/Links/Send` | `users` `mixed` | Derived | Locked | Display rows from panel search. Resolve identity and eligibility again before opening a chat or writing membership. |
| `Chat/Group/Links/Show` | `conversation` `Conversation` * | Identity | Locked | Route, mount or dialog context. Membership and panel policy still required. Chat keeps both the model and stable id for refresh after deletion. |
| `Chat/Group/Links/Show` | `group` `mixed` | Context | Locked | Derived from the authorized conversation. Resolve current roles and group rules before writes. An invitation preview uses its target instead of requiring membership. |
| `Chat/Group/Links/Show` | `invite` `Invite` * | Identity | Locked | An invitation is visible to the authorized recipient. Check active state, panel and polymorphic target, plus token on lobby admission. Keep out of metrics. |
| `Chat/Group/Members/AddMembers` | `conversation` `Conversation` * | Identity | Locked | Route, mount or dialog context. Membership and panel policy still required. Chat keeps both the model and stable id for refresh after deletion. |
| `Chat/Group/Members/AddMembers` | `exitingMembersCount` `mixed`, `newTotalCount` `mixed` | Derived | Locked | Selected and persisted membership summaries. Existing member count and panel ceiling are checked before adding. |
| `Chat/Group/Members/AddMembers` | `group` `mixed` | Context | Locked | Derived from the authorized conversation. Resolve current roles and group rules before writes. An invitation preview uses its target instead of requiring membership. |
| `Chat/Group/Members/AddMembers` | `participants` `mixed` | Compatibility | Writable | No membership decisions use this old binding. The actual selection and counts are server maintained. |
| `Chat/Group/Members/AddMembers` | `primaryInviteUrl` `?string` | Derived | Locked | Generated only for the selected panel and eligible member. A displayed invite is still validated at use. |
| `Chat/Group/Members/AddMembers` | `search` `mixed` | Input | Writable | Filter for this dialog only. Type-check and use the panel lookup or scoped member search. Never infer action rights from a result. |
| `Chat/Group/Members/AddMembers` | `selectedMembers` `mixed` | UI | Locked | Server-managed selection. Toggle by morph type and key. Resolve fresh candidates and current rules again on submission. |
| `Chat/Group/Members/AddMembers` | `users` `mixed` | Derived | Locked | Display rows from panel search. Resolve identity and eligibility again before opening a chat or writing membership. |
| `Chat/Group/Members/Banned` | `bannedMembers` `mixed` | Page | Locked | Member projection under group scope. Requery status and role for changes. Preserve independent pages for past and blocked members. |
| `Chat/Group/Members/Banned` | `conversation` `Conversation` * | Identity | Locked | Route, mount or dialog context. Membership and panel policy still required. Chat keeps both the model and stable id for refresh after deletion. |
| `Chat/Group/Members/Banned` | `group` `mixed` | Context | Locked | Derived from the authorized conversation. Resolve current roles and group rules before writes. An invitation preview uses its target instead of requiring membership. |
| `Chat/Group/Members/Banned` | `search` `mixed` | Input | Writable | Filter for this dialog only. Type-check and use the panel lookup or scoped member search. Never infer action rights from a result. |
| `Chat/Group/Members/Members` | `canLoadMore` `mixed`, `perPage` `int` | Page | Locked | Dialog-specific paging controls. New search resets the corresponding page or projection. Do not accept client page sizes. |
| `Chat/Group/Members/Members` | `conversation` `Conversation` * | Identity | Locked | Route, mount or dialog context. Membership and panel policy still required. Chat keeps both the model and stable id for refresh after deletion. |
| `Chat/Group/Members/Members` | `group` `mixed` | Context | Locked | Derived from the authorized conversation. Resolve current roles and group rules before writes. An invitation preview uses its target instead of requiring membership. |
| `Chat/Group/Members/Members` | `newTotalCount` `mixed`, `totalMembersCount` `int` * | Derived | Locked | Selected and persisted membership summaries. Existing member count and panel ceiling are checked before adding. |
| `Chat/Group/Members/Members` | `participants` `mixed` | Page | Locked | Member projection under group scope. Requery status and role for changes. Preserve independent pages for past and blocked members. |
| `Chat/Group/Members/Members` | `search` `mixed` | Input | Writable | Filter for this dialog only. Type-check and use the panel lookup or scoped member search. Never infer action rights from a result. |
| `Chat/Group/Members/Members` | `selectedMembers` `mixed`, `users` `mixed` | Compatibility | Writable | Unused in current row actions. Members operates on scoped participants. Permissions rejects updates outside GroupPermission. Retained for older templates. |
| `Chat/Group/Members/PastMembers` | `canLoadMore` `bool`, `page` `int`, `perPage` `int` | Page | Locked | Dialog-specific paging controls. New search resets the corresponding page or projection. Do not accept client page sizes. |
| `Chat/Group/Members/PastMembers` | `conversation` `Conversation` * | Identity | Locked | Route, mount or dialog context. Membership and panel policy still required. Chat keeps both the model and stable id for refresh after deletion. |
| `Chat/Group/Members/PastMembers` | `group` `mixed` | Context | Locked | Derived from the authorized conversation. Resolve current roles and group rules before writes. An invitation preview uses its target instead of requiring membership. |
| `Chat/Group/Members/PastMembers` | `pastMembers` `mixed` | Page | Locked | Member projection under group scope. Requery status and role for changes. Preserve independent pages for past and blocked members. |
| `Chat/Group/Members/PastMembers` | `search` `mixed` | Input | Writable | Filter for this dialog only. Type-check and use the panel lookup or scoped member search. Never infer action rights from a result. |
| `Chat/Group/Permissions` | `admins_must_approve_new_members` `bool`, `allow_members_to_add_others` `bool`, `allow_members_to_edit_group_info` `bool`, `allow_members_to_invite_others_via_link` `bool`, `allow_members_to_send_messages` `bool` | Input | Writable | Boolean only, GroupPermission allow-list and locked participant check in WriteTransaction. On write failure restore stored values. |
| `Chat/Group/Permissions` | `conversation` `Conversation` * | Identity | Locked | Route, mount or dialog context. Membership and panel policy still required. Chat keeps both the model and stable id for refresh after deletion. |
| `Chat/Group/Permissions` | `group` `mixed` | Context | Locked | Derived from the authorized conversation. Resolve current roles and group rules before writes. An invitation preview uses its target instead of requiring membership. |
| `Chat/Group/Permissions` | `search` `mixed` | Compatibility | Writable | Unused in this dialog. The updating hook accepts only recognized booleans. |
| `Chat/Group/Permissions` | `selectedMembers` `mixed`, `users` `mixed` | Compatibility | Writable | Unused in current row actions. Members operates on scoped participants. Permissions rejects updates outside GroupPermission. Retained for older templates. |
| `Chat/Info` | `conversation` `Conversation` * | Identity | Locked | Route, mount or dialog context. Membership and panel policy still required. Chat keeps both the model and stable id for refresh after deletion. |
| `Chats/Chats` | `canLoadMore` `bool` | Page | Locked | Dialog-specific paging controls. New search resets the corresponding page or projection. Do not accept client page sizes. |
| `Chats/Chats` | `chatsSearch` `?bool`, `createChatAction` `?bool`, `featureOverrides` `array`, `heading` `?string`, `redirectToHomeAction` `?bool` | Parent | Locked | Explicit list options and evaluated header choices. Reconcile panel options and creation policy on subsequent requests. |
| `Chats/Chats` | `conversationIds` `array`, `cursorCreatedAt` `?string`, `cursorId` `mixed`, `cursorUpdatedAt` `?string` | Page | Locked | List ids and deterministic boundary. Refresh keeps depth, a search starts at the top. Custom query modifiers keep their ordering. |
| `Chats/Chats` | `headerSignature` `?string` | Sync | Locked | View-specific digest used for render decisions. It grants no permissions and has no shared cache. |
| `Chats/Chats` | `pendingConversationId` `mixed`, `pendingConversationPanel` `?string`, `pendingInvitePanel` `?string`, `pendingInviteToken` `?string` | Context | Locked | One-time panel-specific handoff from the invite flow. Consume only matching session entries. The destination authorizes again. |
| `Chats/Chats` | `search` `mixed` | Session | Writable | List filter. Scope by canonical panel id, active guard, morph class, key and widget mode. Empty queries reset the cursor. |
| `Chats/Chats` | `selectedConversationId` `mixed` | UI | Writable | Selection hint, including writes by old widget views. Validate shape or derive from the active stack. Never load a conversation using this hint alone. |
| `Chats/ChatsDrawer` | `activeDrawerComponent` `?string` | Identity | Locked | Active key in a server-owned stack. Verify the key before restoring or deleting a child. |
| `Chats/ChatsDrawer` | `drawerComponents` `array` | Context | Locked | Resolved class, mount arguments and presentation attributes. Recheck access and ownership on reuse. Host parameters must be safe to serialize. |
| `Chats/ChatsDrawer` | `panel` `?string` | Context | Locked | Registered panel id. Re-resolve the guard, current registry selection and model-level access at request time. An optional drawer panel binds the shell to its opener. |
| `Chats/Requests` | `activeTab` `string` | UI | Locked | Switch with setActiveTab and MessageRequestTab. Empty tabs may select a fallback after a refresh. |
| `Chats/Settings/Notifications` | `enabled` `bool`, `groups` `bool`, `messages` `bool`, `previews` `bool`, `sound` `bool` | Derived | Locked | Account preferences loaded from Wirechat settings. Change through the typed toggle actions. Notification sound and previews also affect delivery. |
| `Chats/Settings/SecurityPrivacy` | `groupsCanAddMe` `bool`, `readReceipts` `bool` | Derived | Locked | Account preferences loaded from Wirechat settings. Change through the typed toggle actions. Notification sound and previews also affect delivery. |
| `Concerns/HasPanel` | `panel` `Panel\|string\|null` | Context | Locked | Registered panel id. Re-resolve the guard, current registry selection and model-level access at request time. An optional drawer panel binds the shell to its opener. |
| `Concerns/HasPanel` | `wirechatViewer` `?string` | Identity | Locked | Guard, morph identity and model key fingerprint. Recompute and compare before using the draft. It contains no account attributes or secret. |
| `Concerns/InteractsWithUI` | `class` `string`, `styles` `array\|string\|null` | Parent | Locked | Host layout data and widget mode survive morphs. They affect styling or navigation only. Never infer membership from them. |
| `Concerns/ModalComponent` | `destroySkipped` `bool`, `forceClose` `bool`, `skipModals` `int` | UI | Writable | Close options from the chaining API. UI intent only. The server validates retained stack identities and viewers separately. |
| `Concerns/Widget` | `widget` `bool` | Parent | Locked | Host layout data and widget mode survive morphs. They affect styling or navigation only. Never infer membership from them. |
| `Livewire/HandlesPagination` | `paginators` `mixed` | URL | Writable | Livewire WithPagination compatibility. No package history or list cursor reads this array and no chat body is placed in a query string. |
| `Modals/Modal` | `activeComponent` `?string` | Identity | Locked | Active key in a server-owned stack. Verify the key before restoring or deleting a child. |
| `Modals/Modal` | `components` `array` | Context | Locked | Resolved class, mount arguments and presentation attributes. Recheck access and ownership on reuse. Host parameters must be safe to serialize. |
| `New/Chat` | `search` `mixed` | Input | Writable | Filter for this dialog only. Type-check and use the panel lookup or scoped member search. Never infer action rights from a result. |
| `New/Chat` | `users` `mixed` | Derived | Locked | Display rows from panel search. Resolve identity and eligibility again before opening a chat or writing membership. |
| `New/Group` | `description` `mixed` | Input | Writable | Group text validated on create or save. Only a current member with the relevant permission may change existing details. |
| `New/Group` | `name` `mixed` | Input | Writable | Group name is required and bounded. Verify creation rights and input again on the final save. |
| `New/Group` | `photo` `mixed` | Upload | Writable | Temporary files only. Check availability and validation at the relevant upload or write, respect disk and panel policy. Reset on success or explicit removal. |
| `New/Group` | `search` `mixed` | Input | Writable | Filter for this dialog only. Type-check and use the panel lookup or scoped member search. Never infer action rights from a result. |
| `New/Group` | `selectedMembers` `mixed` | UI | Locked | Server-managed selection. Toggle by morph type and key. Resolve fresh candidates and current rules again on submission. |
| `New/Group` | `showAddMembers` `bool` | UI | Writable | Creation step changed by Next and Back. The final action validates all required fields irrespective of the selected step. |
| `New/Group` | `users` `mixed` | Derived | Locked | Display rows from panel search. Resolve identity and eligibility again before opening a chat or writing membership. |
| `Pages/Chat` | `conversation` `mixed` | Identity | Locked | Route, mount or dialog context. Membership and panel policy still required. Chat keeps both the model and stable id for refresh after deletion. |
| `Widgets/Wirechat` | `activeWirechatWidgetComponent` `?string` | Identity | Locked | Active key in a server-owned stack. Verify the key before restoring or deleting a child. |
| `Widgets/Wirechat` | `chatClass` `string`, `chatStyles` `array\|string\|null`, `chatsClass` `string`, `chatsStyles` `array\|string\|null` | Parent | Locked | Host layout data and widget mode survive morphs. They affect styling or navigation only. Never infer membership from them. |
| `Widgets/Wirechat` | `selectedConversationId` `mixed` | UI | Writable | Selection hint, including writes by old widget views. Validate shape or derive from the active stack. Never load a conversation using this hint alone. |
| `Widgets/Wirechat` | `widgetComponents` `array` | Context | Locked | Resolved class, mount arguments and presentation attributes. Recheck access and ownership on reuse. Host parameters must be safe to serialize. |

## Computed and request-local values

| Declared by | Computed method | Dependency and invalidation |
|---|---|---|
| `Concerns/HasPanel` | `panel` | The public panel field is the canonical id. Calling panel() explicitly resolves it. Reading the field is not a request for the computed object. Keep the callable resolver for host PHP and Blade. |
| `Chat/Chat` | `auth` | Current user on the selected guard. Read through $this->auth. Guard and viewer are checked again on every update. |
| `Chats/Chats` | `searchSessionScope` | Resolved before class mount. The session attribute reads this value as a property. Never cache across guards or requests. |
| `Chats/Chats` | `auth` | Current user on the selected guard. Read through $this->auth. Guard and viewer are checked again on every update. |
| `Chats/Chats` | `conversations` | The list projection uses the loaded ids, depth and cursor order. Invalidate on load, hard reset and removal. Refresh reloads from the top to the existing depth. |
| `Chats/Requests` | `auth` | Current user on the selected guard. Read through $this->auth. Guard and viewer are checked again on every update. |
| `Chats/Requests` | `incomingRequests` | Scoped pending requests and last visible messages. Unset by refreshRequests. |
| `Chats/Requests` | `outgoingRequests` | Same rules for sent requests. Unset by refreshRequests. |
| `Chats/Requests` | `currentRequests` | Selected side of the inbox. Unset after a tab change and a refresh. |
| `Chats/Requests` | `hasRequests` | Accounts for either side. Unset together with incoming and outgoing results. |
| `Chats/Requests` | `currentEmptyState` | Tab-specific label. Unset on tab change, including the fallback selected after removal. |

These are 11 declarations and 36 placements. There is no persisted or shared computed cache. The constructor defaults of `BaseComputed` in Livewire 4.4.13 already disable both. [Computed properties](https://livewire.laravel.com/docs/4.x/computed-properties) memoize property access within a request. `Chat::messages()` is the validator's text map. Message restoration, a successful send, a reaction and a deletion update actual window state, so unsetting a hypothetical computed messages collection would be ineffective. Pending counts check viewer and feature state and are prepared for each affected render. Replacing these with cross-request caches would add a membership and panel invalidation problem.

## Reset behavior and form boundaries

* `finishSend` resets media, files and body to declaration defaults and rotates sendAttempt. The grouped history, active conversation and unrelated editor state survive. `removeReply` clears the quote only. `cancelEditingMessage` clears the target, its text and validation key. A failed send keeps recoverable text. A clear in widget mode also replaces the window and both cursors. Details in [05](05-main-chat-review.md).
* `updatedSearch` and `hardRefresh` reset list boundaries explicitly. A session attribute restores previously saved input before mount. Livewire reset uses a new instance and cannot re-create mount values. `ChatsSearchSessionTest` and `ListStateTest` exercise same-session return, clear and isolation. No application conversation id is inferred from a search result.
* `Permissions::updating` enforces a closed enum and a native boolean before writing. Its failure path reloads the actual group if a database exception prevented saving. `Group/Info` uses storedDetails to preserve text edited during a passive update. New group, invite and edit dialogs separately validate at the final operation. Selection identity is resolved again through the panel and group.
* The app's profile stores a normalized name and passes a bounded photo crop to its own service. Keeping it outside the package preserves host freedom. Neither the composer nor group creation shares a complete initialization, validation and reset flow with it. A new Livewire Form would change the published property paths without eliminating the policy or upload work. The existing per-field names and error keys stay intact.
* Only the current bounded selections and authorized display data should persist in a snapshot. Invitation tokens, visible draft text, account keys and selected user projections must never enter diagnostic logs. Server-only helpers use the following private or protected nonstatic fields. They are reconstructed per request or set while preparing the view.

| Owner | Internal fields, never public snapshot state |
|---|---|
| `Chat/Chat` | `windowChanged`, `conversationUnavailable`, `readAccessChecked`, `uploadFailed`, `errorsBeforeUpload`, `directParticipants` |
| `Chat/Group/Info` | `participantsCounted`, `viewer` |
| `Chat/Group/Join/Requests` | `authParticipant`, `perPageStep`, `bulkActionChunkSize` |
| `Chat/Group/Links/Create` | `authParticipant` |
| `Chat/Group/Links/Links` | `authParticipant` |
| `Chat/Group/Links/ListLinks` | `perPageStep` |
| `Chat/Group/Links/Send` | `authParticipant`, `searchParticipants` |
| `Chat/Group/Links/Show` | `authParticipant` |
| `Chat/Group/Members/AddMembers` | `authParticipant`, `selectionHistory` |
| `Chat/Group/Members/Banned` | `authParticipant` |
| `Chat/Group/Members/Members` | `page`, `loadedFreshList`, `mayManageMembers`, `mayManageAdmins` |
| `Chat/Group/Members/PastMembers` | `authParticipant`, `skippedIds` |
| `Chat/Group/Permissions` | `authParticipant`, `saveFailed` |
| `Chats/Chats` | `reloadDepth`, `rootConversations` |
| `Concerns/HandlesWirechatActionErrors` | `wirechatActionMethod` |
| `Concerns/HasPanel` | `previousWirechatGuard`, `previousWirechatPanel`, `wirechatPanelHydrated` |
| `Concerns/ProtectsGroupAddPrivacy` | `groupContacts`, `groupAddSettings` |
| `Concerns/ReceivesLiveUpdates` | `liveAccessLost` |
| `Modals/Concerns/ManagesDialogStack` | `mountedDialogs` |
| `Widgets/Wirechat` | `mountedChatKey` |
