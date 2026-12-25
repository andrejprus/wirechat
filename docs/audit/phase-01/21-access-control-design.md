# 21. Access-control design

Baseline `b7e36f4`. Design review of intended permissions, implementation and tests. No attack testing.

## Facts

### Layers
1. Route middleware: `web`, panel `middleware()`, `wirechat.setPanel`, `wirechat.panelAccess` (`routes/web.php:58-84`).
2. Panel: `canAccessWirechatPanel()` via `Support/Access::panel` and `HasPanel` on every component.
3. Membership: `Access::isMember`, **outside the Gate**, so `Gate::before` or a custom policy cannot admit a non-member.
4. Policies: `ConversationPolicy`, `GroupPolicy`, `MessagePolicy` (replaceable; may widen or narrow what a member can do).
5. Dialogs re-authorize on every request (`ReauthorizesDialog`); `panel` and page-size properties are not client-writable.

Scopes make former members non-members: `withoutExited` and `WithoutRemovedActionScope` (`Participant.php:111-115`).

### Matrix
Y allowed, N refused, P allowed if a group setting or panel toggle allows it, - not applicable. Columns: G guest, U user without membership, R recipient of a pending request, M member, Au message author, Ad admin, O owner, F former member (left, removed, banned). There is **no application-admin role**: an app admin is an ordinary U unless a host panel, policy or own code says otherwise.

Test files: AC = `Security/AccessControlTest`, H = `Security/HardeningTest`, MT = `Info/MembersTest`, AM = `Info/AddMembersTest`, MA = `Chat/MessageActionsTest`, IF = `Chat/Group/InviteFeatureTest`, CT = `ChatTest` (all under `tests/Feature`).

| Action | G | U | R | M | Au | Ad | O | F | Implementation | Test |
|---|---|---|---|---|---|---|---|---|---|---|
| Open chat | N | N | Y | Y | Y | Y | Y | N | `Pages/Chat.php:27`, `Access::viewChat` | CT:306, CT:4281 |
| Subscribe conversation channel (at subscribe time) | N | N | Y | Y | Y | Y | Y | N | `routes/channels.php:43-67` | BroadcastChannelsTest:14, AC:290 |
| Subscribe participant channel | N | own only | own | own | own | own | own | own | `routes/channels.php:70-92` | AC:290-299 (panel-access denial only); no test of the id/type comparison found |
| Send, like, react | N | N | N (accept first) | P (`send_messages`) | - | Y | Y | N | `Chat.php:423,975,1411,926` | AC:124,149,166; MA:342,350,356 |
| Edit message | N | N | N | N | Y (may still post) | N | N | N | `resolveEditableMessage` `Chat.php:1028` | MA:245,251,274 |
| Reply | N | N | N | P (panel action) | Y | Y | Y | N | `Chat::setReply` `Chat.php:283-300` | CT:3526,3564 |
| Clear / delete private or self chat | N | N | - | P (panel action) | - | - | - | - | `Chat.php:321,342`; `Chat/Info.php:31` | CT:1577,1611,1642 |
| View members | N | N | - | Y | - | Y | Y | N | `Members::authorizeDialog` `Members.php:396` | MT:23 |
| View past / banned members, lift ban | N | N | - | N | - | Y | Y | N | `PastMembers.php:56-70`, `Banned.php:49-103` | MT:998,1024,1063 |
| Delete for me | N | N | - | Y | Y | Y | Y | N | `Chat.php:762`, `MessagePolicy` | CT:4740; MessageModelTest:500 |
| Delete for everyone | N | N | N | N | Y | Y | Y | N | `Chat.php:795`, `MessagePolicy::deleteForEveryone` | AC:181; CT:4407,4431 |
| Download attachment | N | N | N (hidden) | Y | Y | Y | Y | N | `InteractsWithAttachmentDownloads` | Security/AttachmentTest:33; AttachmentRequestTest:72; MessageRequestFirstContactTest:450; MA:441 |
| Accept / dismiss request | N | N | Y | - | - | - | - | - | `Chat.php:1938,1961` | H:275; ConcurrentWritesTest:68,83 |
| Edit group info / photo | N | N | - | P | - | Y | Y | N | `Group/Info.php:289` | AC:194,207,217 |
| Add members | N | N | - | P | - | Y | Y | N | `AddMembers.php:245` | AC:246; AM:324,346,386 |
| Send invite link | N | N | - | P | - | Y | Y | N | `Links/Send.php:273` | GroupInvitePolicyTest:80-103 |
| Create / revoke links | N | N | - | N | - | Y | Y | N | `GroupPolicy::manageInvites` | GroupInvitePolicyTest:85,93 |
| Review join requests | N | N | - | N | - | Y | Y | N | `Join/Requests.php:224` | AC:324; IF:1729,1759 |
| Remove / ban member (never owner or admin) | N | N | - | N | - | Y | Y | N | `Members.php:231,261,294` | MT:802,826,843 |
| Promote / dismiss admin | N | N | - | N | - | N | Y | N | `GroupPolicy::manageAdmins` | H:170; MT:745,764,1104 |
| Change permissions | N | N | - | N | - | N | Y | N | `Permissions.php:74-113` | H:181,197 |
| Delete group (no other members) | N | N | - | N | - | N | Y | N | `Group/Info.php:300-333` | H:208; GroupInvitePolicyTest:140 |
| Leave group | N | - | - | Y | - | Y | N | - | `Participant::exitConversation` `:223` | CT:4319; ChatableTest:930 |
| Rejoin by invite link | N | Y | - | - | - | - | - | left: Y; removed: Y or by request; banned: N | `Group::inviteJoinBlockedFor` `:249` | IF:1618,1649,1681 |
| Invite preview page | Y | Y | - | redirect | - | - | - | Y | `InviteController`, `InviteRequest` | IF:715,1189,1239 |
| Create chat / group | N | Y if `canCreateChats/Groups` | - | - | - | - | - | - | `Access::createChats/createGroups` | ChatableTest:70,914 |

### Differences from the page routes
- The attachment routes and channel authorization run panel guards and `canAccessWirechatPanel()`, **not** the panel's `middleware()`. A restriction placed only in middleware (verification, tenant check) applies to pages and Livewire updates, not to files or subscriptions (STATIC_ANALYSIS_ONLY; WC-ACL-001).
- Channel authorization happens at subscribe time only; removal does not unsubscribe. Conversation payloads carry ids and scope names only.
- PHP API (`sendMessageTo`, `addParticipant`, `turnOnDisappearing`) is server-trusted: `sendMessageTo(Conversation)` checks membership, not group posting settings.
- `EnsureWirechatPanelAccess` calls `canAccessWirechatPanel()` directly, while `Access::panel` allows models without the method (WC-ACL-002).
- The participant channel compares `$user->id`, the channel name uses `getKey()` (WC-ACL-003).

## Strengths
Single `Access` class, membership outside the Gate, re-authorization of open dialogs, uniform 404 for files, rate limits, regression tests for stale-tab cases.

## Recommendations (not implemented)
- Phase 22: document which checks do not use panel middleware and offer a hook for routes and channels.
- Phase 33: add tests for participant-channel authorization with multiple participant types and non-`id` keys.
