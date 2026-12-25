# Participants and groups (baseline b7e36f4)

STATIC_ANALYSIS_ONLY unless marked.

## Types and polymorphism

- Conversation types `self`, `private`, `group` (`Enums/ConversationType.php`); private holds at most 2 participants, self 1 (`Conversation::insertParticipant`, 243-322).
- Participant = `participantable_type` + `participantable_id` + `role` (`owner`, `admin`, `participant`). Any authenticatable model with `InteractsWithWirechat` works; comparisons use morph class and key together.
- Global scopes hide exited (`exited_at`) and admin-removed (action scope) participants (`Models/Participant.php:105-135`). Removed and banned are rows in `actions`.
- Channel names use the encoded morph type; participant channel authorization compares `$user->id`, not `getKey()` (`routes/channels.php:88`, WC-LW-017).

## Membership lifecycle

```mermaid
stateDiagram-v2
  [*] --> Member: addParticipant() / join()
  Member --> Exited: exitConversation()
  Member --> Removed: removeByAdmin()
  Member --> Banned: banByAdmin()
  Removed --> Member: addParticipant(undoAdminRemovalAction) by admin
  Removed --> Member: join() via invite
  Exited --> Member: join() via invite
  Removed --> Banned: banByAdmin()
  Banned --> Exited: liftBanByAdmin()
```

After an unban the person counts as "left": an admin cannot add them again from the member search, only an invite link readmits them (`Participant::liftBanByAdmin`, `insertParticipant` `hasExited` abort). This follows from the code; whether intended is a product question. The owner cannot exit or be removed, and no ownership transfer exists in `src/`.

## Roles and permissions

Decisions go through `Support/Access` and `Policies/GroupPolicy` (overridable).

| Ability | Owner | Admin | Member |
|---|---|---|---|
| managePermissions, manageAdmins, deleteGroup | yes | no | no |
| manageMembers, manageInvites, manageJoinRequests | yes | yes | no |
| addMembers, inviteViaLink, editGroupInfo, send messages | yes | yes | if the group flag allows |

Group flags: `allow_members_to_send_messages`, `..._add_others`, `..._edit_group_info`, `..._invite_others_via_link`, `admins_must_approve_new_members`. Admins cannot remove or ban admins (`Members::authorizeAdminAction`).

## Joining by invite

```mermaid
flowchart TD
  L[invite link] --> IC[InviteController show/join] --> SS[session pending token] --> CH[Chats x-init] --> LB[Lobby::proceed]
  LB -->|approval on| RQ[Group::requestToJoin] --> AR[Join\Requests approve] --> J
  LB -->|approval off| J[Conversation::join under lock] --> U[Invite::markUsed]
```

## Limits and scaling with member count

| Aspect | Behaviour |
|---|---|
| Member limit | panel `maxGroupMembers`, default 50 (`Panel/Concerns/HasGroups.php`); enforced in `ensureGroupHasRoom()` with the **current** panel; none when no current panel |
| Member list | pages of 10, excluding loaded ids; list grows in state |
| Past members | offset pagination then PHP filter |
| Banned members; message-request lists | unbounded `get()` |
| Lobby | 6 preview members + count |
| Notifications | 4 queries and 1 synchronous broadcast per recipient (VERIFIED: 28 queries at 5 members, 188 at 45; WC-LW-010) |
| Live updates | one event per 100 recipient channels (`LiveUpdates::CHANNELS_PER_EVENT`) |
| Join-request bulk approve | `chunkById(100)`, one transaction per request |

## Duplicated business rules

| Rule | Places |
|---|---|
| Member limit | `Conversation::ensureGroupHasRoom`, `AddMembers` (two checks), `New\Group` (three checks) |
| Send + broadcast + notify | `Chat::persistSend/dispatchMessageCreatedEvent`, `Chat::sendLike`, `InteractsWithWirechat::sendMessageTo/broadcastSentMessage`, `Links\Send::save` |
| Group photo store | `createGroup()` (no store check) vs `Group\Info::updatedPhoto` (checks and cleans up) |
| Exit / delete chat | `Chat` and `Chat\Info` / `Group\Info` |
| Member search over `searchableAttributes` | `Members`, `PastMembers`, `Banned`, `Chats` |

## Strengths

Permissions are decided server side per request and re-checked inside locks where it matters; invite approval, join and link reset are serialized on the conversation row; removed, exited and banned are distinct and preserved as history.
