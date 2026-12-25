# Livewire work: progress

Start here. AUDIT.md (components), DEPENDENCIES.md (events), PLAN.md (stages), FEATURE_MATRIX.md (Livewire 4 features) and PERFORMANCE.md (measurements) are the background. Verify a claim against the code before acting on it.

## Done

| Commit | Change | Regression test |
|---|---|---|
| `3af9183` | Livewire 4.4.13 or newer required (before this work) | |
| `d293225` | `makeAdmin` and `dismissAdmin` set a role instead of toggling it | Info/MembersTest |
| `be14d2d` | Both drawers drop unregistered `panel` arguments, like the modal | Security/DrawerPanelTest |
| `14ccf01` | Group info recounts members on every later render | Chat/Group/InfoTest |
| `8cf2c56` | Chat list keeps its loaded depth on `refresh`, `refresh-chats` and notifications | ChatsTest |
| `3d0c388` | Saving the group name no longer saves the description | Chat/Group/InfoTest |
| `59a3c52` | No query growth: member paging, add members / send invite / new group search, banned list | QueryCountTest |
| `fd5918f` | The batched lookups group ids by morph type (`Support\MorphPairs`), so more than 1000 results do not exceed SQLite's expression limit. Also covers the older contact lookup with message requests on | QueryCountTest |

Behaviour to know about:

- `WirechatSettingsManager::forMany()` is new. A subclass of the manager is still asked per owner through `for()`.
- Search results check membership against a copy of the conversation that holds only the results' participants, so a user model's own `belongsToConversation()` still runs.
- The `refresh` event is now handled by `Chats::refreshLoadedChats()`, which calls `hardRefresh()`, so a subclass override of the latter still runs.
- Published copies of `chat/group/info.blade.php` keep the old save button until republished.

## Code review fixes (`.unlazy/REVIEW.md`)

Behaviour changes are in `CHANGELOG.md`. Tests: `tests/Feature/ReviewFixesTest.php` unless named.

| Commit | Finding |
|---|---|
| `e69e096` | H1: typed text that looks like an encrypted body is not decrypted (Unit/Models/MessageModelTest) |
| `3fbaee3` | H2: "delete for me" keeps a pending request (MessageRequestFirstContactTest) |
| `65ffdcf`, `2dfeb78` | H3, R1-R5, R7: parallel writes take turns (`Support\WriteTransaction`, Security/ConcurrentWritesTest) |
| `81b4704`, `5110153` | "Database is locked" shows a toast in the group dialogs |
| `b951982`, `5ca591c`, `8424139`, `4bcc6c2`, `14ec25a` | M1-M5 |
| `c473df3`, `dee994b`, `33fb85b`, `5f24943`, `3a01665` | M3 follow-up (read marking), M6-M9 |
| `b2f23c2`, `89001e2` | Low list (non-ASCII case-insensitive search was fixed later, see below) |

Known limits:

- Attachment files are removed as soon as their row is deleted. If the surrounding transaction finally rolls back, the row stays without its file.
- The "busy" toast covers `Chat\Group\*` components only, and not their authorization on hydrate. Accepting or dismissing a message request and the new chat and new group dialogs can still answer 500 if the database stays locked through the retries.
- `createChatAction="true"` on the chat list component still shows the button on a panel without `createChatAction()`; the dialog answers 403.
- `Chat::finalizeConversationState()` stays public: it only touches the caller's own read state, as opening the chat does.
- PHPStan can run out of its 256M limit with a cold result cache; `--memory-limit=1G` passes.

## Other toggle-style actions, checked and left as they are

| Action | Why |
|---|---|
| Settings toggles (notifications, groups can add me, read receipts) | The new value is the opposite of what this dialog shows, not of what is stored, so a stale dialog still does what its switch says. A double click toggles twice. |
| `toggleMember` (new group, add members, send invite) | Selection held by the dialog; nothing stored |
| `reactToMessage` | One button adds and removes by design. It compares with the stored reaction, so a tab that missed a reaction of the same user removes it on click. |

## Stages 1 to 4a (second session)

| Commit | Change | Regression test |
|---|---|---|
| `823d9be` | Description saved once (checked in Chrome: check button and click away each send one `$commit`) | Chat/Group/InfoTest |
| see `git log` | No render for an ignored Echo event; `refresh` targeted to chat and list; no second request in `blockMember`; one `refreshGroupInfo`; invite link name without `.live`; message id encrypted once | RedundantRenderTest |

Skipped, with reason:

- `skipRender()` in `resetAttachmentErrors`: its only caller is a button shown when there are errors, so it never has nothing to do.
- Web push "double refresh": checked in Chrome with real Reverb delivery. The Echo listener and `Livewire.dispatch('refresh-chats')` go out in one request with one render, so dropping the dispatch would only break host listeners.
- Cap on search results (stage 3): the package's own search already has `limit(20)`; only a host's `searchUsersUsing()` callback is unlimited, and the host controls it. Left to the owner.
- 4b island for the message list: prototyped and clicked in Chrome. Reply, react and edit start inside the island, so only its fragment is rendered (about 150 KB of 188 KB) and the footer is not updated (no reply bar). Forcing the full render would send the list twice. Only `removeReply` gains (188 KB to 38 KB). Not adopted.
- Compression is a web server matter. On the demo nginx compresses HTML pages but not the Livewire update JSON (`encodedBodySize` equals `decodedBodySize`): add `application/json` to `gzip_types`. EnvKit config was not changed.

## Stages 5 to 7

| Commit | Change | Regression test |
|---|---|---|
| `39f4955`, `a556510` | Stage 5: controls disabled while their request runs; abort messages and page title translated | LoadingStateTest, TranslationTest |
| `bd2e5c9` | Stage 6.0 server: panel `liveUpdates()`, two events, `Support\LiveUpdates`, model hooks | LiveUpdatesTest (includes a queue worker run) |
| `d91c54a`, `2ce8ee5`, `8ce1053` | Stage 6 client: `x-wirechat::live`, `ReceivesLiveUpdates`, listeners on chat, lists and dialogs | LiveComponentsTest, JavaScript/live-updates.test.mjs |
| `77f4d3e` | Stage 7: termination helper refused from the browser; server-owned properties locked | ClientCallSurfaceTest |

Deviations from PLAN.md:

- The listener script is loaded with `@assets` from its own component, not from `@wirechatAssets`, so a host layout without that directive keeps working.
- A group chat is one render: it is skipped unless the group, its cover or the user's role changed. A rename or a permission change renders the whole chat (about 100 KB in the demo).
- ListLinks has no listener; Links refreshes it while the viewer may manage invites.

Skipped, with reason:

- `wire:offline` line (optional in the plan): no observed problem.
- Removing the duplicated drawer `attributes` key, unused traits and public properties: published views and subclasses may use them.

Checked in Chrome with real Reverb. The other side was `artisan tinker`, and once a second HTTP session (`exitConversation`):

- Group info member count; a member change that leaves the chat unrendered; a rename with a draft and focus in the composer.
- A rename with 30 messages loaded and the list scrolled to the middle: same `scrollTop`, same first visible message, same loaded count, draft and focus kept.
- A half-typed group name held until blur; a burst gives at most one request per second; the join request banner updates without a chat render.
- Permission switches follow an outside change, including one clicked just before.
- Full page: removing the user with drawer and members modal open redirects to the chat list (the reload means requests and console of that step were not observed).
- Widget (temporary route, removed): members modal follows a join and a removal and keeps the search; removing the user closes the chat, drawer and modal with no console errors; the chat list follows being added.
- A group without a visible message does not appear in the chat list when the user is added (`withoutBlanks()`, unchanged behaviour).

A hidden tab was simulated by overriding `document.hidden`: no request while hidden; on return the chat and group info batch (with the existing resync), then a chat list dispatch.

Not checked in a browser: a queue worker (covered by a test only), invite links, past and banned lists, join request list, lobby, focus inside the members search.

## Fourth session

| Change | Test |
|---|---|
| Sender runs found with `Collection::chunkBy()` in `MessageList` (day grouping stays `groupBy`: it is merged by key) | MessageRunsTest |
| Search folds case for all letters on SQLite (`Support\Like`) | SearchCaseTest |
| Panel `middleware()` and `chatMiddleware()` run on Livewire updates (`PersistPanelMiddleware`); `routes/app.php` no longer overrides the package's panel routes | PersistentMiddlewareTest |
| Group rename or photo updates the members' chat list (`details`, one event per 100 members) | LiveUpdatesTest, LiveComponentsTest |
| Panel `imageThumbnails()`: WebP copies through Illuminate Image | ImageThumbnailsTest |
| CSP, upload limits and compression written down in HOSTING.md | |

Checked in Chrome on the demo (temporary panel changes reverted, demo data restored): the renamed group appeared in the open chat list without a reload; a 2400x1600 JPEG was shown from a 960x640 WebP; with `csp_safe` the views break.

Not applied:

- `Cache::memo()->tags()`: no fitting value (PERFORMANCE.md).
- Thumbnails of users' avatars: `wirechat_avatar_url` is an address the host gives, not a file of the package, and fetching it would let user data steer requests of the server. Group photos on pages for non-members and in notifications keep the public address.
- Imagick was not run here (the extension is not installed).

## Remaining

Left to the owner: a cap on a host's `searchUsersUsing()` results. In the environment, not in the repository: `application/json` in nginx `gzip_types`. Widgets get no panel middleware, as they live on the host's pages.
