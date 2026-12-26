# 01 · Rendering inventory

## What the numbers cover

[The machine-readable inventory](inventory.json) records the shared checkout surveyed on 26 December 2026 before the Phase 10 production experiments. The base revision was `73e2e30` with local edits. The table and primary measurements describe that baseline. The integration notes identify subsequent additions, also tagged in the JSON.

| Surface | Count | Reconciliation |
| --- | ---: | --- |
| Livewire classes with a UI | 29 | 28 package classes and one application profile editor |
| Registered names | 41 | 29 primary names and 12 compatibility aliases |
| Other PHP under `app/Livewire` | 19 | 17 traits and two abstract bases, `ModalComponent` and `SettingsPage` |
| Package Blade files | 107 | 28 Livewire roots, 15 partials, three route pages, one layout and 60 anonymous components |
| Application Blade files | 16 | Ten auth views, the settings override, profile editor and four supporting settings views |
| Regions beyond the 29 roots | 114 | 94 remaining Blade files plus 20 inline subtrees in six files |
| View composers | 13 concrete | Ten package classes, three application classes and a separate abstract base. [21 named bindings](04-view-composer-compatibility.md) |

`components` and `regions` are the detailed index. Each row gives the UI purpose, declaring or owning class, Blade file, inputs, actions, incoming and outgoing events, composer, SQL dependencies, JavaScript, render frequency, measured contribution, risk, suitability, decision and reason. `public_state` lists public application and package fields including inherited fields. `actions` identifies interaction methods, with hooks, implicit model updates and direct client actions described separately in the records. The `direct` block records source sites in that file, without recursively counting nested includes. `server` captures listeners, dispatches, skips and renderless methods declared on the class. Follow `livewire_support` for shared traits and base classes.

A region ID after `#` identifies an inline measurement. Its composer is the containing view's composer. Empty owner lists indicate standalone Blade or helpers with no resolved Livewire owner. Shared helpers can have several owners. Frequency describes triggers or multiplicity, based on the code and fixture calls. No user traffic was sampled. Risk estimates the consequence of a stale or lost update. `retain` preserves a boundary, `defer` calls for evidence before changing it, and `implement` requires a verified change. Baseline suitability alone cannot authorize a change.

## Component and view map

The package class prefix is `Wirechat\Wirechat\Livewire\`. Short templates resolve under `resources/views/livewire/` with the suffix `.blade.php`. `app/` paths start at the project root. Sizes are inclusive Blade bytes for the alias mount, with the primary fixture described below.

| Primary name | Class | Template | UI | Bytes | Risk |
| --- | --- | --- | --- | --- | --- |
| `wirechat.pages.index` | `Pages\Chats` | `pages/chats` | List page component | 81,961 | low |
| `wirechat.pages.view` | `Pages\Chat` | `pages/chat` | Conversation page component | 355,892 | high |
| `wirechat.chats` | `Chats\Chats` | `chats/chats` | Chat list | 77,048 | high |
| `wirechat.chats.drawer` | `Chats\ChatsDrawer` | `chats/drawer` | List drawer and settings window | 1,985 | high |
| `wirechat.chats.requests` | `Chats\Requests` | `chats/requests` | Incoming and outgoing first contacts | 6,582 | high |
| `wirechat.chats.settings` | `Chats\Settings\Index` | `chats/settings/index` | Settings home and search | 20,218 | medium |
| `wirechat.chats.settings.notifications` | `Chats\Settings\Notifications` | `chats/settings/notifications` | Notification controls | 8,081 | medium |
| `wirechat.chats.settings.security-privacy` | `Chats\Settings\SecurityPrivacy` | `chats/settings/security-privacy` | Privacy controls | 4,955 | medium |
| `wirechat.modal` | `Modals\Modal` | `modals/modal` | Global dialog stack | 2,146 | high |
| `wirechat.new.chat` | `New\Chat` | `new/chat` | Contact search and first conversation | 4,512 | medium |
| `wirechat.new.group` | `New\Group` | `new/group` | Group details and member selection | 10,144 | high |
| `wirechat.chat` | `Chat\Chat` | `chat/chat` | Active private, self or group chat | 262,993 | high |
| `wirechat.chat.info` | `Chat\Info` | `chat/info` | Private or self chat details | 2,816 | high |
| `wirechat.chat.group.info` | `Chat\Group\Info` | `chat/group/info` | Group profile, media and member controls | 19,236 | high |
| `wirechat.chat.drawer` | `Chat\Drawer` | `chat/drawer` | Chat-side drawer | 1,471 | high |
| `wirechat.chat.group.members.add` | `Chat\Group\Members\AddMembers` | `chat/group/members/add` | Choose additional members | 7,101 | high |
| `wirechat.chat.group.members.list` | `Chat\Group\Members\Members` | `chat/group/members/list` | Active group members | 18,772 | high |
| `wirechat.chat.group.members.past` | `Chat\Group\Members\PastMembers` | `chat/group/members/past` | Past members | 7,828 | high |
| `wirechat.chat.group.members.banned` | `Chat\Group\Members\Banned` | `chat/group/members/banned` | Blocked members | 6,365 | high |
| `wirechat.chat.group.permissions` | `Chat\Group\Permissions` | `chat/group/permissions` | Group permission switches | 14,874 | high |
| `wirechat.chat.group.links.links` | `Chat\Group\Links\Links` | `chat/group/links/links` | Primary invite and management controls | 22,647 | high |
| `wirechat.chat.group.links.list` | `Chat\Group\Links\ListLinks` | `chat/group/links/list` | Additional active invite links | 6,821 | high |
| `wirechat.chat.group.links.create` | `Chat\Group\Links\Create` | `chat/group/links/create` | New invite form | 11,006 | medium |
| `wirechat.chat.group.links.show` | `Chat\Group\Links\Show` | `chat/group/links/show` | Invite details and revoke | 8,721 | high |
| `wirechat.chat.group.join.lobby` | `Chat\Group\Join\Lobby` | `chat/group/join/lobby` | Join or request membership | 8,566 | high |
| `wirechat.chat.group.join.requests` | `Chat\Group\Join\Requests` | `chat/group/join/requests` | Review join requests | 10,862 | high |
| `wirechat.chat.group.links.send` | `Chat\Group\Links\Send` | `chat/group/links/send` | Invite recipients | 2,723 | high |
| `wirechat` | `Widgets\Wirechat` | `widgets/wire-chat` | Embedded chat widget | 97,838 | high |
| `app.settings.profile` | `App\Livewire\Account\Profile` | `app/views/settings/profile` | Application account editor | 7,847 | high |

### Registration and dynamic entry points

`app/WirechatServiceProvider.php` registers the package names. `app/Providers/AuthServiceProvider.php` registers `app.settings.profile` and prepends the application's view overrides. All compatibility names map to the same underlying classes as their corresponding primary names. The singular `link.list` opens the main invitation controls. The plural `links.list` opens `ListLinks`.

| Primary name | Other registered names |
| --- | --- |
| `wirechat.chat.group.members.add` | `wirechat.chat.group.add-members` |
| `wirechat.chat.group.members.list` | `wirechat.chat.group.members` |
| `wirechat.chat.group.members.past` | `wirechat.chat.group.past-members` |
| `wirechat.chat.group.members.banned` | `wirechat.chat.group.banned-members` |
| `wirechat.chat.group.links.links` | `wirechat.chat.group.link.list`, `wirechat.chat.group.invite-link` |
| `wirechat.chat.group.links.create` | `wirechat.chat.group.link.create`, `wirechat.chat.group.create-invite-link` |
| `wirechat.chat.group.links.show` | `wirechat.chat.group.link.show`, `wirechat.chat.group.invite-link-details` |
| `wirechat.chat.group.links.send` | `wirechat.chat.group.link.send`, `wirechat.chat.group.send-invite-link` |

- `routes/web.php` selects `wirechat::pages.chats` and `wirechat::pages.chat`. The similarly named `wirechat.pages.index` and `wirechat.pages.view` are also registered as standalone Livewire components. Counting both paths as simultaneous children would double count. The public invite page posts a form to the join controller. An invite opened in a message can launch the separate `wirechat.chat.group.join.lobby` modal for a nonmember.
- `wirechat` is the widget. It keeps a list, an active chat when open and a chat drawer outside the chat. The full page delegates that drawer to `wirechat.chat`. List settings and requests use `wirechat.chats.drawer`. The global `wirechat.modal` and toast enter via authenticated `@wirechatAssets`.
- `ManagesDialogStack` resolves names and arguments before the stack views mount dynamic children with `@livewire`. Stack identity, child keys, panel, conversation and widget context all matter when opening, returning or closing. Dynamic setup also reaches the host editor through the settings override.
- `HasPanel` and the participating components check the current panel and viewer. Policies must be evaluated using the actual guard and polymorphic actor. A previously displayed action, client event or key cannot establish permission.
- `test_fixtures` separates test-only classes, test aliases and synthetic Blade views found in `tests/` during this survey. The framework probe, subclasses exercising host overrides, scale fixtures and shell tests do not contribute additional production registrations.

## How to read the HTML measurements

A disposable Testbench run used PHP 8.6, Laravel 13.49, Livewire 4.4.13, SQLite in memory and a frozen test clock. The test panel enabled groups, invitations, requests, reactions, editing, copy, download, uploads, emoji, settings and live update controls. An authenticated owner had 12 seeded dialogs, a private conversation and a group with another participant, a removed member, a banned member, an incoming request and a pending join. Twelve group text messages across three days, a reply, image, PDF, video and two invite messages supplied the history. The primary mounts showed ten group messages and ten list rows.

The probe registered a test-only subclass of `ExtendedCompilerEngine`. It called the parent `get()` unchanged and measured `strlen` on the returned string for each real Blade path. `html.bytes` sums the recorded calls for the named scenario. Ranges give per-call extremes. Nested outputs, slots, captured script effects, inherited layouts and included files overlap. A script captured by `@script` can yield zero inline bytes. A nested Livewire mount can include its own attributes before the outer root is decorated. **Do not add rows together or treat these numbers as HTTP response or transfer sizes.**

For `html.method = dom` the probe parsed the returned partial with `Dom\HTMLDocument` and measured the UTF-8 serialization of selected nodes. Selectors used Dusk markers, keys, IDs and action attributes. The reply and accept samples use the second ancestor of their buttons. DOM serialization normalizes markup. These numbers locate large regions and can overlap both each other and the surrounding Blade totals.

Sixty scenarios covered primary mounts, list search and reset, selection, private and incoming chats, reply and edit transitions, reaction, file and image preview, docked emoji, active widget, modal and drawer, package pages, auth forms and the host override. `page.chat` and `page.chats` ran through Testbench routes. `page.invite` and auth forms rendered named views with generated data. The host scenarios booted the auth provider in the same disposable harness. All 123 paths returned a measurement. Ten paths were reached only by direct Blade fixtures under `tools`, comprising five icons, the chat placeholder, three tab helpers and the tooltip. This confirms their rendering cost in the fixture, without implying live use. No real user content, rendered payloads or query bindings were retained.

### Integration notes

The current survey covers **127 Blade paths and 118 regions beyond the roots**. The two extracted partials, the access script and the notification view added in the shared checkout bring the package count to 111. There are 16 application paths. The new `chats.chats` binding brings the composer map to 22 names.

| Added Blade path below `resources/views` | Owner and effect | Inclusive Blade bytes |
|---|---|---:|
| `livewire/chat/partials/previews.blade.php` | Chat. Reply, files and media formerly recorded under `chat.partials.footer`. The form, draft, emoji and transfer state remain outside the boundary. | Reply 1,665. One PDF 4,796. PDF and PNG 8,478. |
| `livewire/chats/partials/results.blade.php` | Chats. Existing list, empty state and page button inside `conversation-results`. | List 41,667. Search 41,893. |
| `livewire/recheck-access.blade.php` | Chat and Chats. A component-scoped error interceptor issues one passive check on a 403. A second denial or a 401 hides matching viewer and panel surfaces. | 0 inline. Livewire sends the script in the initial effects. |
| `components/notifications.blade.php` | Optional script from `WirechatServiceProvider::renderAssets`. Starts one Echo listener per channel, handles preferences and tears down its callback on navigation. | 4,102 with a fixture channel. |

The focused Testbench fixture used 12 conversations plus a group of 12 messages. Cancellation with no remaining content skipped the preview include. See `measurement.integration_samples` for the individual reads excluding Island markers and other effects. `timing = integration` identifies the four additions. The action, event and directive counts below are the original survey. [The dependency map](03-rendering-dependencies.md) and [implementation log](18-implementation-log.md) describe changes after it.

### Named partials at baseline

| Partial | Composer | Scenario | Calls | Bytes |
| --- | --- | --- | --- | --- |
| `chat.partials.body` | `MessageList` | `wirechat.chat` | 1 | 205,456 |
| `chat.partials.file` | `FileAttachment` | `wirechat.chat` | 1 | 2,664 |
| `chat.partials.footer` | `ChatFooter` | `wirechat.chat` | 1 | 25,360 |
| `chat.partials.group-invite` | `GroupInvitePreview` | `wirechat.chat` | 2 | 4,216 |
| `chat.partials.header` | `ChatHeader` | `wirechat.chat` | 1 | 14,798 |
| `chat.partials.image` | `ImageAttachment` | `wirechat.chat` | 1 | 451 |
| `chat.partials.localize-times-js` | — | `wirechat.chat` | 1 | 4,217 |
| `chat.partials.message` | `MessageBubble` | `wirechat.chat` | 7 | 10,786 |
| `chats.partials.header` | `ChatsHeader` | `wirechat.chats` | 1 | 12,904 |
| `chats.partials.list` | `ConversationList` | `wirechat.chats` | 1 | 39,125 |
| `chats.partials.load-more-button` | — | `wirechat.chats` | 1 | 1,882 |
| `chats.partials.loading-indicator` | — | `wirechat.chats` | 1 | 1,507 |
| `chats.partials.message-body` | — | `wirechat.chats` | 10 | 5,611 |
| `modals.partials.dialog` | — | `wirechat.modal` | 1 | 5,841 |
| `modals.partials.drawer` | — | `wirechat.chat.drawer` | 1 | 8,592 |

### Inline regions at baseline

| Region | UI | Scenario | Nodes | DOM bytes |
| --- | --- | --- | --- | --- |
| `chat.partials.body#actions` | Message action menu | `wirechat.chat` | 10 | 125,499 |
| `chat.partials.body#date` | Local date marker | `wirechat.chat` | 10 | 5,166 |
| `chat.partials.body#edit` | Inline edit form | `chat.startEditingMessage` | 1 | 1,763 |
| `chat.partials.body#message` | Keyed message row | `wirechat.chat` | 10 | 166,248 |
| `chat.partials.body#picker` | Reaction choices | `wirechat.chat` | 10 | 36,180 |
| `chat.partials.body#reactions` | Reaction summary | `chat.reactToMessage` | 1 | 1,128 |
| `chat.partials.footer#accept` | Incoming message request | `chat.request` | 1 | 1,261 |
| `chat.partials.footer#emoji` | Docked emoji picker | `chat.docked` | 1 | 2,975 |
| `chat.partials.footer#files` | File preview row | `chat.filePreview` | 1 | 2,441 |
| `chat.partials.footer#input` | Draft and send controls | `wirechat.chat` | 1 | 17,907 |
| `chat.partials.footer#media` | Image preview row | `chat.mediaPreview` | 1 | 1,407 |
| `chat.partials.footer#reply` | Reply preview and cancellation | `chat.setReply` | 1 | 1,050 |
| `chat.partials.header#identity` | Title, avatar and action menu | `wirechat.chat` | 1 | 6,674 |
| `chat.partials.header#joinBanner` | Join request banner | `wirechat.chat` | 1 | 6,652 |
| `chats.chats#empty` | Empty or no matching chats | `list.empty` | 1 | 982 |
| `chats.partials.header#pending` | Pending request count | `wirechat.chats` | 1 | 264 |
| `chats.partials.header#requests` | Requests action | `wirechat.chats` | 1 | 1,708 |
| `chats.partials.header#search` | Chat search input | `wirechat.chats` | 1 | 374 |
| `chats.partials.list#conversation` | Keyed chat row | `wirechat.chats` | 10 | 37,422 |
| `chats.partials.list#unread` | Unread marker | `wirechat.chats` | 8 | 4,752 |

The history alone consumed 78.1% of the chat root in the mixed group fixture. The action menus included reaction pickers, so the 36,180 picker bytes are already inside the 125,499 menu bytes. Reply selection grew the footer from 25,360 to 26,510 Blade bytes, a difference of 1,150 bytes. Its small local change motivated a closer look at reply updates. A full history refresh still has to reconcile neighbors, dates, replies, permissions, reactions and scroll position. Likewise, a list filter affects the visible window, empty state, pagination and loading UI beyond the search field.

For a separate response-level reference, [the before interaction runs](benchmarks/before/interactions.ndjson) record `results.*.html`. These use a different fixture and measurement layer. The scales below are dialogs, history and members. The zero emitted by an ignored event applies to HTML only.

| Scale | Open | Older | List | More | Duplicate |
| --- | ---: | ---: | ---: | ---: | ---: |
| 10 / 50 / 5 | 218,390 | 352,195 | 75,938 | 60,970 | 0 |
| 100 / 500 / 50 | 218,476 | 352,321 | 76,029 | 98,787 | 0 |
| 1,000 / 5,000 / 200 | 218,562 | 352,447 | 76,120 | 98,947 | 0 |

## Client and server boundaries at baseline

The initial scan covered active package and application Blade with comments removed, including forwarded attributes. `source_scan` retains per-directive counts. Hook counts are numbers of distinct files. Shorthand Alpine events are recorded on individual views.

- **Wire sites.** 41 files contained `wire:` attributes. There were 64 clicks, 17 confirmations, 17 models (eight deferred, one live blur and eight live debounce), three submits, 66 loading attributes including modifiers, 41 targets, 35 keys, four ignores and three navigation attributes including scroll. The ignored surfaces were heading text, the emoji picker, video and host profile photo UI. Avoid removing an ignored subtree without first checking its owner and disposal logic.
- **Alpine and scripts.** 38 files used Alpine or shorthand listeners. Direct sites included 39 `x-data`, 75 `x-on`, 14 `x-init`, two `x-effect` and one `x-intersect`. Seven files used `@script`, two `@assets`, one `@teleport` and four `@livewire`. Focus traps, anchors, transitions, entanglement, DOM listeners, observers and delayed callbacks remain relevant even in views with few server actions.
- **Pre-existing skips.** `downloadMessageAttachment` on Chat and `download` in `InteractsWithAttachmentDownloads` used `#[Renderless]`. Eight direct `skipRender()` calls appeared across Chat, `ReceivesLiveUpdates`, the join lobby, active members and requests. The server still has to authorize a download or mutating action. Ignoring a duplicate event must preserve any other work in the same request.
- **Negative checks.** No production Island directives, explicit Island calls or attributes, `wire:poll`, `wire:stream` or `wire:replace` appeared at the survey point. No direct `Alpine.morph`, `Livewire.hook` or `Livewire.on` client integration was found in the application and package source. Livewire still performs its own morphing. The synthetic Island probe is a positive control for the directive search.

| Boundary | Ownership and consequences |
| --- | --- |
| Chat lifecycle | The root dispatches chat and focus events, resyncs on visibility, reconnect or online changes and can register an active conversation with a worker. Private Echo listeners handle message creation, deletion, update, reactions and requests. `components.live` subscribes to scoped state changes, coalesces updates and removes its listeners. |
| History | `date-`, `msg-`, `edit-`, `reactions-` and `reaction-` keys preserve identity. Mutation and resize observers, local-time formatting, older-page anchoring, `older-loaded`, `scroll-bottom` and `scroll-to-message` coordinate rendering. Edits and reactions can change more than one visible row. |
| Chat header and composer | The request banner tracks dismissal and `wirechat-join-requests-banner-updated`. The footer owns entangled text, input focus, IME handling, file and media keys, uploads and removal, validation, targeted loading, emoji listeners and floating teleport. Refreshing only the reply subtree must preserve draft and uploads and still reflect permission changes. |
| Chat list | `conversation-em-` keys carry row identity. Search, pagination, unread markers, incoming requests and selection share a query window. Notifications and request state can invalidate the header and rows together. Widget open and close actions also affect selection. |
| Drawers and modal | `chat-drawer`, `chats-drawer` and `widget-chat-drawer` distinguish shell locations. Keyed dynamic children, active component changes, click-away and Escape callbacks, traps and focus return depend on stack order. |
| Settings and host | The host photo script owns client state. `wc-profile-updated` refreshes the settings index. The editor closes the list drawer through the stack event contract. The provider override delegates package markup by a second view namespace. |
| Assets and notifications | `resources/js/app.js` configures optional Echo. The package provider can dispatch `refresh-requests` or `refresh-chats` on participant notifications. `resources/js/sw.js` is a placeholder. The optional worker setup publishes the two worker templates under `stubs/`. The emoji picker and data are local assets. |

The JSON records the individual action names, browser APIs, target strings, listeners, owner graph and support files. The index establishes which dependencies an experiment must preserve. Browser behavior, permission loss and simultaneous updates need their own tests.
