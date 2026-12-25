# Modernization plan

Rows marked **Done** are fixed; PROGRESS.md tracks what remains. Line-level details describe commit `20c4713`.

Ranked: confirmed defects, redundant requests, query growth, payload, live updates, clean-up. One stage = one commit (stage 6 may be split per block). Public names, events, mount arguments, panel methods and view variables stay. New tests go beside the named files. APIs cited were found in the installed Livewire 4.4.13 / Laravel source.

## 1. Confirmed defects

| Change | Files | Regression test | Compatibility risk |
|---|---|---|---|
| **Done** `d293225`. `dismissAdmin` only demotes, `makeAdmin` only promotes (no-op otherwise) | Members.php | Info/MembersTest: dismiss on a participant keeps the role | host code relying on the toggle |
| **Done** `14ccf01`. Member count recomputed in `Group\Info::render()` (or on `refreshGroupInfo`) | Chat/Group/Info.php | Group/InfoTest: join, dispatch, count is 2 | `participantsCountUpdated` stays; one query |
| **Done** `59a3c52`. Load more by exclusion, as `Join\Requests::syncLoadedRequests()` does: `whereKeyNot(loaded ids)`, same order, `limit(perPage + 1)`; no page state, no re-read loop. Do **not** just persist the page: offset paging over a role/`updated_at` order skips members after removals or role changes | Members.php | MembersTest: load 2 pages, remove 2, load more, nobody missing; QueryCountTest: click 3 costs as much as click 1 | subclass reading `$page` or overriding `loadParticipants()` (keep its signature and int return) |
| **Done** `3d0c388`. Group name: keep the submit button, remove only its `$wire.saveDescription()` call | group/info.blade.php | Group/InfoTest asserts markup; renaming leaves the description untouched | published view keeps the old behaviour, which still works |
| Description saved once: keep `.live.blur` (click-away closes the editor, so blur is the save); the check button only closes the editor | group/info.blade.php | browser check: click away and check button each save once | `saveDescription()` stays for published views |
| **Done** `8cf2c56`, without a cap (every render already loads all listed rows). Chat list keeps its loaded depth on refresh (a new search still resets to 10: `updatedSearch` shares `hardRefresh`): reload `count(conversationIds)` (at least 10) | Chats.php | ChatsTest: loadMore twice, `refresh`, 30 ids | higher cost after deep scroll; cap it (for example 100) |
| **Done** `be14d2d`. `Drawer`/`ChatsDrawer` drop unregistered `panel` like `Modal` (share the check in a concern) | Drawer.php, ChatsDrawer.php, Modal.php | Security/ModalPanelTest cases for both drawers | host passing a provider class it has not registered |

## 2. Redundant requests and renders

| Change | Files | Test | Risk |
|---|---|---|---|
| Skip the render on early returns of the four Echo handlers and `resetAttachmentErrors`. `skipRender()` is one flag for the whole request (`HandleComponents::callMethods` only protects the `#[Renderless]` attribute and modifier), so a plain call would drop the HTML of an action batched with it. Skip only when this call is the only one in the component's update; `forceRender()` does not undo an earlier skip | Chat.php | ignored event alone: no `html`; ignored event plus a state change in one update: `html` present | medium; drop the item if the sole-call check proves awkward. Host subclass that changes state then calls parent |
| Group info: `refresh` targeted to chat, chats, members, self | Group/Info.php | assertDispatched with target | host listeners of the global event: keep a note in CHANGELOG; this is the main risk |
| Drop `dispatch('refresh')->self()` in `blockMember` (keep for toggleAdmin, or update the loaded model instead) | Members.php | assertNotDispatched; row gone | none |
| One `refreshGroupInfo` in approveAll/dismissAll | Join/Requests.php | dispatched once | none |
| Web push double refresh: the assets script stops dispatching `refresh-chats`/`refresh-requests` when the component already listens on Echo (keep both events and handlers) | WirechatServiceProvider.php | provider output test; browser check | pages with only a host listener for these events: verify before merging, or debounce client-side instead |
| `Links\Create` name: `wire:model` instead of `.live` | links/create.blade.php | createLink still receives name | published view unaffected |

## 3. Query growth

| Change | Files | Test (QueryCountTest) | Risk |
|---|---|---|---|
| **Done** `59a3c52`. AddMembers search: load the participants of all results in one query (`isBanned`, belongs) | AddMembers.php | 10 vs 50 results, same count (today 4 per result) | `formatSearchResult` is private; array keys unchanged |
| **Done** `59a3c52`. Send invite search: same batching in the filter | Links/Send.php | same (3 per result) | keep `canReceiveInviteLink` signature |
| **Done** `59a3c52`. New group: batch `groups_can_add_me` | ProtectsGroupAddPrivacy.php | same (1 per result) | custom settings model override: resolve through the settings manager |
| **Done** `59a3c52`. Banned: `loadMissing(['participantable','actions.actor.participantable'])` in render | Banned.php | refresh count independent of rows | none |
| Cap rendered search results in the package (config or panel method, default e.g. 30) | HasUsersSearch or callers | callback returning 100 renders 30 | changes what hosts see: additive option, decide with owner |

## 4. Payload

**4a. Cheap, first.** Enable or document response compression (238 KB -> 34.5 KB gzip for one render; web server setting, not package code). Compute `encrypt($message->id)` once per message in `View/Composers/MessageList.php` and pass it as a new row key (18 KB per 10 messages in 92 payloads; keep inline `encrypt` working in published views). Trim indentation-heavy markup in `body.blade.php` only if a view test stays green (whitespace is 33 % raw, far less compressed). Risk: low; new composer variable is additive.

**4b. Island for the message list.** Measured only for `$refresh` and `removeReply` (no island origin): 227 KB -> 36 KB (10 messages), 732 KB -> 38 KB (40). No gain when the list changes; queries do not drop. Reply, start editing, react and delete start inside the list, so the client attaches the island name and the list fragment renders anyway: **gain for those NOT MEASURED, possibly none**.

docs/MODERNIZATION_PLAN.md rejected it for publishable-view behaviour, `wire:ignore`, Echo and scrolling, with no measurement. Re-checked against the source: the gain is real, and the cautions stand with three specific traps.

1. A normal parent render sends the island in `skip` mode (`HandlesIslands::renderIslandDirective`). A list that changed stays stale.
2. An action triggered from an element inside an island is scoped to the island and the full render is skipped (`supportIslands.js`, `SupportIslands::call`). Reply, edit, react and delete live inside the list and also change the footer.
3. The island view sees public properties only; validation errors and edit state in the list must count as changes.

Design that answers them (compile and skip behaviour run; scoping handled from source reading, not executed):
- wrap the `@include` of the body in `chat.blade.php` (the composer of the partial still runs);
- `always: $this->messageListChanged()`: a signature of loaded ids and `updated_at`, reactions, editing id, error bag, own role and group permissions, stored `#[Locked]`. Defaults to rendering when unknown, so host subclasses that change messages stay correct;
- `$this->forceRender()` (Component::forceRender) on island-scoped requests, so header and footer still update. Risk: with `always` true the list is then sent twice (in `html` and as a fragment).
- Alternative to prototype, unverified: `wire:island="<a name no island has>"` on the in-list buttons. The client takes that name first, and `SupportIslands::call` does nothing for an unknown one, leaving the normal render and `always` in charge.
- `always` is evaluated twice (directive and compiled island scope), so `messageListChanged()` must not change state.

A published `chat.blade.php` without the island keeps today's full render. Test: component test that `removeReply` response has no `data-message-id` and `sendMessage` response has; **gate: browser test** of scroll position on load older, reply, edit, react, incoming message, widget mode. Risk: high; do not merge without the browser gate. Append/prepend island modes: not applicable now (day separators, grouping and `loadedMessages` shape need the whole list).

Islands elsewhere: chat list, member lists, group info: **no**. Responses are dominated by the list itself or are small (19 KB).

## 5. Loading and error states

`wire:loading.attr="disabled"` on settings toggles, reaction buttons, members actions and load more, past members load more, new chat result, reset link. Test: view assertion. Risk: none.
`wire:offline`: one "offline" line in chat and list (new translation key in every `lang/`); test markup. Optional.
Translate the hard-coded abort messages in Banned, ListLinks and `#[Title('Chats')]`; TranslationTest.

## 6. Live updates (Livewire 4 equivalent of Inertia::live)

Requested: a block declares which event makes it stale; only it re-renders; no polling; throttle 1/s by default; pause when hidden, run on return; loading state; payload free of viewer data; per panel/guard channel authorization; toOthers; works with queues and with broadcasting off.

Livewire's `echo-private:` listeners call the server on every event and offer no throttle or visibility gate, so the gate is a small Alpine module; the server side is ordinary Livewire.

**6.0 Foundation**
- Events (additive public API), both `ShouldBroadcast`, `ShouldDispatchAfterCommit`, `ShouldRescue`, `InteractsWithSockets`, on the panel's events queue:
  - `ConversationStateChanged` on `{panel}.conversation.{id}`, payload `{conversation_id, changed: ['info'|'members'|'permissions'|'join-requests'|'invites']}`;
  - `ParticipantStateChanged` on `{panel}.participant.{type}.{id}`, payload `{conversation_id, changed: ['membership'|'join-request']}`.
  Both channels exist in `routes/channels.php`; no new authorization. Ids and scope names only: each viewer re-renders with its own permissions.
- Sender `Support\LiveUpdates`: does nothing when `broadcasting(false)`; `broadcast()->toOthers()` (Livewire already sends `X-Socket-ID` when `window.Echo` exists); coalesced per request with `defer()`; broadcasts to every registered panel with broadcasting on, since participants may use another panel.
- Call it from model hooks (Participant, Action, Group, JoinRequest, Invite, group cover Attachment) so host code and the HTTP invite join are covered, **filtered by column**: create, delete, or `wasChanged()` of visible state only (participant `role`, `exited_at`; group name, description, permission flags; request `status`; invite revocation, limit, expiry). Exclude read, last-active, cleared and deleted timestamps and invite use counters: `markAsRead()` and `finalizeConversationState()` update the participant row on every open and incoming message, which would otherwise broadcast to every member and expose private activity. Test: opening or reading a chat broadcasts no state event. call it explicitly after the bulk update in `Join\Requests::dismissAll`. `toOthers` excludes the whole sending tab, so keep every existing local Livewire event.
- Listener `wirechatLive({channel, events, scopes, method, throttle})`, shipped with `@wirechatAssets`: `Echo.private().listen`, cleanup with `stopListening` (never `leave`, Livewire shares the channel); trailing throttle; while `document.hidden` only mark stale and run once on `visibilitychange`; run once on reconnect; call `$wire.syncLiveState(scopes)`; absent `window.Echo` does nothing.
- Panel API: `liveUpdates(bool|Closure $condition = true, int $throttle = 1000)`.
- Each component: `syncLiveState(array $scopes = [])` (allow-list scopes, recheck access; if lost, close instead of erroring). `wire:loading wire:target="syncLiveState"` with `.delay`.
- No worker: events wait in the queue, the page behaves as today. Broadcast failure is rescued.
- Published views lack the `x-data` and keep today's behaviour.

Tests for 6.0: `LiveUpdatesTest` (Event::fake: channel names per panel, payload keys, nothing when broadcasting off, one event per request, after commit, socket excluded); BroadcastChannelsTest for the two events; `tests/JavaScript/live-updates.test.mjs` (throttle, hidden, return, cleanup) with `node --test`.

**Blocks** (C = conversation event, P = participant event; throttle 1000 ms unless noted)

| Block | Event / scope | Listener and re-render | Throttle | Regression test |
|---|---|---|---|---|
| Group info: count, name, photo, description | C info, members | Group\Info root: reload group and count | 1000 | after another user's join, syncLiveState shows new count |
| Member list | C members | Members root: reload loaded pages | 2000 | removed member disappears, depth kept (needs stage 1 paging) |
| Past and banned lists | C members | those roots | 5000 | list reloads; non-admin gets no data |
| Pending requests in drawer | C join-requests | Join\Requests: `syncLoadedRequests()` | 1000 | new request appears |
| Header banner | C join-requests | Chat: `syncLiveState` dispatches the existing `wirechat-join-requests-banner-updated` window event; skip the render only if `join-requests` is the sole scope and the sole call (see stage 2) | 1000 | manager gets count, member gets nothing |
| Count in Group info and Links | C join-requests | those roots | 1000 | count changes |
| Invite links | C invites | Links, ListLinks | 2000 | revoked link leaves the list |
| Chat header name/photo, footer permission, menus, roles | C info, permissions, members | Chat: `refreshConversationContext()`; with 4b only header and footer render | 1000 | member muted by permission change loses the composer |
| Permissions dialog | C permissions | Permissions root | 1000 | toggles reflect new values |
| Removed or banned in open chat | C members | Chat: `restoreAccessibleConversation()` bounces | 0 delay, throttled | removed user gets close-chat/redirect |
| Added, removed, banned: chat list | P membership | Chats: reload at current depth | 1000 | added group appears |
| Lobby result for requester | P join-request | Lobby: `syncState()`; Chats reload | 1000 | approval turns pending into member |
| Group rename/photo in chat list | P info (optional) | Chats | 5000 | fan-out equals member count: only with owner's agreement, otherwise leave stale |

Already live (messages, deletions, edits, reactions, message requests): leave on the current Livewire listeners; do not move them. Other-tab own messages: separate decision (the handlers drop them on purpose today). Cross-device read state: not planned.

Risks: a new default-on behaviour adds requests (off switch above); subscribers keep access to scope notices until reload (ids only); `ReauthorizesDialog` aborts on hydrate after access loss, so dialogs must be closed by the Chat's bounce or an interceptor, otherwise the user sees an error toast; browser behaviour must be verified against a running Reverb.

## 7. Clean-up (low value)
Hardening: refuse client calls to `handleComponentTermination` (it only redirects the caller's own tab) with a `callWidget($method)` trait hook, as `HandlesWirechatActionErrors` does; the `call` hook runs for client calls only, so the method stays public for PHP. Test: Testable call refused, `deleteConversation` still redirects.

Drawer entries: stop duplicating `attributes` (check published shells read `arguments`; keep the key if unsure). `#[Locked]` on Lobby's models and Group\Info `totalParticipants` (defence only). Remove `WithFileUploads`/`WithPagination` where unused: **not recommended** without a major version (public methods and `paginators` disappear for subclasses). Unused public properties (`paginate_var`, `TYPE`, `totalMessageCount`): keep.

## Verdicts

| Topic | Verdict |
|---|---|
| lazy / defer | Not applicable now. The chat is the page's main content, so lazy adds a request. Dialogs are mounted by the shell on demand already. `placeholder()` methods stay for hosts. |
| `#[Computed]` | Already used where repeated (auth, panel, lists). Little to gain; group `participant()` lookups are passed through view data. |
| Public state / snapshot | Snapshots are 1 to 3 KB, except search results (up to 25 KB): solved by the result cap. Do not convert `users`: published views read it. |
| wire:model modifiers | Only Links\Create name and the group description (stages 1, 2). Search debounce is right. |
| Form Objects | Not applicable: forms have 1 to 3 fields and moving them changes property names that published views bind. |
| `#[Renderless]` | Already on downloads. For the rest use conditional `skipRender()` (stage 2). |
| wire:key | Present on the loops checked. Chat list row key replaces rows on change: keep. |
| Polling | Not applicable; stage 6 is event driven. |
| Pagination | `WithPagination` not useful here: cursor and accumulate patterns. Fix Members paging (stage 1); banned and requests lists unpaginated, add only if large groups matter. |
| Uploads | `$wire.upload` per file and `removeUpload` are current APIs. No change. Upload re-renders the chat (covered by 4b). |
| Legacy APIs | No `@entangle`, `wire:model.defer/lazy`, `emit` or `$listeners` found. `$wire.entangle('body')` works; no change. |
| wire:navigate | Already on list rows and back link, scroll kept with `wire:navigate:scroll`. `@persist` for the list: not now; it needs host layout cooperation. |
| `#[Async]`, `#[Isolate]`, streaming | No use case found. |
