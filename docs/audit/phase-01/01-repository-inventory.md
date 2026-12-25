# 01 — Repository inventory

Baseline `b7e36f471ae90a238f90cfc2d9514b4a860e9d72`. Status: **VERIFIED** (script-generated) unless noted.
Generator: `evidence/inventory.php` (git file list + PHP tokenizer + reflection). Full per-file data: `inventories/files.json`.

## Facts

- 606 tracked files. `src/` has 211; the generator found 209 class-likes: 120 classes, 59 traits, 28 enums, 2 interfaces.
- Methods declared in those files: 940 public, 268 protected, 95 private.
- PHP under `src/`: 24,452 lines (15,994 non-Livewire in 166 files; 8,458 Livewire in 44). PHP tests: 31,173 lines in 107 files.
- Package views: 102 files / 7,502 lines (`resources/views`); 9 more Blade files belong to the demo.
- Runtime requirements: `php ^8.6`, `laravel/framework ^13.47`, `livewire/livewire ^4.4.13`, `laravel/prompts ^0.3.5`; `intervention/image` suggested. 8 dev requirements, 9 npm dev dependencies (`composer.json`, `package.json`).
- Layout: one repository holds the package (`src`, `config`, `database/migrations`, `lang`, `resources`, `routes/web.php`, `routes/channels.php`, `stubs`, `dist`) and a demo application (`app`, `bootstrap`, `public`, `routes/app.php`, `resources/demo`).

## Method and limits

- "comment" counts lines holding only a comment; "blank" counts empty lines.
- "test files" = number of files under `tests/` that name the class, its component alias, view name, facade, or (traits) call one of its public methods. It is **reference evidence, not coverage**: 0 does not prove the code never runs (middleware, composers, policies and concerns are exercised through pages and components), and a method-name match can be coincidental. Line/branch coverage: **NOT_TESTED** (null).
- "imports (pkg)" = top-level `use` statements, of which package-internal; a proxy for dependency count.

## Observations

- Size is concentrated: `Livewire/Chat/Chat.php` (2,144 lines, 82 methods, 55 imports) is 8.8% of `src`; next are `Models/Conversation.php` (1,339) and `Traits/InteractsWithWirechat.php` (867). See 06.
- Longest methods: `renderAssets` 139, `Chat::persistSend` 137, `renderStyles` 115, `UpgradeMorphColumns::handle` 111 lines.
- The two largest Blade files are `chat/partials/footer` (702) and `body` (681).
- Tracked Finder files: `src/.DS_Store`, `database/.DS_Store` (WC-ARCH-011).
- No `declare(strict_types=1)` anywhere in `src` (0 files). PHPStan runs at level 5 on `src/` only (`phpstan.neon`).

## Strengths

- Clear top-level separation (Livewire, Models, Panel concerns, Policies, Support, View composers).
- Test code exceeds source code by lines, with dedicated Security, Queue, Upgrade, Performance and JavaScript areas.
- `tests/Feature/PackageBoundaryTest.php` guards what publish tags may copy.

## Counts

### Categories

| category | files | lines | comment | blank | binary |
|---|--:|--:|--:|--:|--:|
| blade | 111 | 7691 | 361 | 1201 | 0 |
| config | 3 | 184 | 91 | 15 | 0 |
| css | 2 | 436 | 45 | 67 | 0 |
| demo-php | 24 | 945 | 140 | 161 | 0 |
| dist-asset | 13 | 1861 | 29 | 87 | 6 |
| factory-seeder | 14 | 583 | 146 | 87 | 1 |
| js | 5 | 140 | 12 | 19 | 0 |
| js-test | 2 | 417 | 2 | 75 | 0 |
| livewire | 44 | 8458 | 703 | 1766 | 0 |
| markdown | 20 | 3718 | 1 | 855 | 0 |
| migration | 15 | 706 | 98 | 107 | 0 |
| other | 26 | 14484 | 7 | 26 | 3 |
| php | 166 | 15994 | 3227 | 2677 | 0 |
| php-other | 2 | 387 | 30 | 85 | 0 |
| routes | 5 | 247 | 51 | 42 | 0 |
| stub | 6 | 340 | 20 | 44 | 0 |
| test | 107 | 31173 | 1964 | 7755 | 0 |
| test-fixture | 6 | 692 | 0 | 3 | 1 |
| translation | 35 | 4643 | 171 | 207 | 0 |

### Directories

| directory | files | lines |
|---|--:|--:|
| . | 20 | 16145 |
| app | 1 | 16 |
| app/Broadcasting | 1 | 23 |
| app/Http | 11 | 363 |
| app/Models | 2 | 221 |
| app/Providers | 4 | 223 |
| app/View | 2 | 55 |
| bootstrap | 2 | 42 |
| bootstrap/cache | 1 | 2 |
| config | 3 | 184 |
| database | 1 | 0 |
| database/demo-migrations | 3 | 100 |
| database/factories | 3 | 166 |
| database/migrations | 12 | 606 |
| database/package-factories | 8 | 340 |
| database/seeders | 2 | 77 |
| dist | 1 | 5 |
| dist/emoji | 2 | 1302 |
| dist/fonts | 7 | 57 |
| dist/licenses | 3 | 497 |
| docs | 7 | 849 |
| docs/livewire | 7 | 1157 |
| lang/de | 7 | 1103 |
| lang/en | 7 | 1103 |
| lang/fr | 7 | 1064 |
| lang/tr | 7 | 1081 |
| public | 1 | 25 |
| public/brand | 3 | 34 |
| resources | 1 | 0 |
| resources/css | 2 | 436 |
| resources/demo | 16 | 481 |
| resources/js | 2 | 17 |
| resources/views | 102 | 7502 |
| routes | 5 | 247 |
| scripts | 4 | 488 |
| src | 5 | 910 |
| src/Casts | 1 | 86 |
| src/Console | 5 | 602 |
| src/Contracts | 2 | 52 |
| src/Enums | 14 | 214 |
| src/Events | 8 | 690 |
| src/Exceptions | 1 | 13 |
| src/Facades | 3 | 54 |
| src/Helpers | 2 | 100 |
| src/Http | 11 | 520 |
| src/Jobs | 5 | 549 |
| src/Livewire | 44 | 8458 |
| src/Middleware | 4 | 179 |
| src/Models | 15 | 4352 |
| src/Notifications | 1 | 106 |
| src/Panel | 36 | 2194 |
| src/Policies | 3 | 191 |
| src/Services | 6 | 1693 |
| src/Settings | 1 | 90 |
| src/Support | 28 | 1943 |
| src/Traits | 5 | 961 |
| src/View | 11 | 495 |
| storage/app | 2 | 4 |
| storage/framework | 4 | 8 |
| storage/logs | 1 | 2 |
| stubs | 6 | 340 |
| tests | 3 | 174 |
| tests/Feature | 72 | 22299 |
| tests/JavaScript | 2 | 417 |
| tests/Performance | 3 | 994 |
| tests/Support | 1 | 201 |
| tests/Unit | 31 | 8177 |
| tests/stubs | 3 | 20 |

### Top 30 PHP (src, non-Livewire)

| lines | comment | file | class | pub/pro/pri | imports (pkg) | test files |
|--:|--:|---|---|---|---|--:|
| 1339 | 372 | src/Models/Conversation.php | Conversation (class) | 56/4/4 | 22 (13) | 31 |
| 867 | 181 | src/Traits/InteractsWithWirechat.php | InteractsWithWirechat (trait) | 25/3/7 | 27 (16) | 72 |
| 767 | 345 | src/Services/WirechatService.php | WirechatService (class) | 62/3/0 | 20 (19) | 29 |
| 662 | 60 | src/WirechatServiceProvider.php | WirechatServiceProvider (class) | 5/8/2 | 69 (58) | 6 |
| 651 | 128 | src/Models/Message.php | Message (class) | 28/10/1 | 23 (12) | 26 |
| 553 | 146 | src/Models/Participant.php | Participant (class) | 28/4/0 | 19 (9) | 7 |
| 376 | 68 | src/Models/Attachment.php | Attachment (class) | 7/12/0 | 20 (10) | 20 |
| 358 | 79 | src/Models/Group.php | Group (class) | 22/2/1 | 16 (8) | 8 |
| 358 | 34 | src/Services/WirechatEncryption.php | WirechatEncryption (class) | 8/19/0 | 3 (0) | 2 |
| 346 | 3 | src/Support/Color.php | Color (class) | 1/0/0 | 0 (0) | 2 |
| 335 | 112 | src/Panel/Concerns/HasRoutes.php | HasRoutes (trait) | 29/1/0 | 4 (0) | 37 |
| 285 | 26 | src/Services/Concerns/InteractsWithLinks.php | InteractsWithLinks (trait) | 4/0/5 | 0 (0) | 2 |
| 270 | 47 | src/Support/AttachmentMeta.php | AttachmentMeta (class) | 9/0/7 | 6 (1) | 2 |
| 230 | 34 | src/Models/MessageRequest.php | MessageRequest (class) | 16/2/0 | 13 (6) | 9 |
| 202 | 9 | src/Console/Commands/InstallWirechat.php | InstallWirechat (class) | 1/0/9 | 4 (1) | 0 |
| 189 | 25 | src/Events/NotifyParticipant.php | NotifyParticipant (class) | 6/1/0 | 16 (9) | 9 |
| 187 | 31 | src/Models/Invite.php | Invite (class) | 13/1/0 | 9 (3) | 12 |
| 184 | 31 | src/Support/LiveUpdates.php | LiveUpdates (class) | 7/0/2 | 7 (6) | 1 |
| 177 | 37 | src/Jobs/NotifyParticipants.php | NotifyParticipants (class) | 4/0/3 | 20 (6) | 9 |
| 171 | 22 | src/Support/Thumbnails.php | Thumbnails (class) | 5/0/3 | 6 (2) | 1 |
| 168 | 1 | src/Console/Commands/MakePanelCommand.php | MakePanelCommand (class) | 2/2/0 | 6 (1) | 1 |
| 162 | 19 | src/Models/JoinRequest.php | JoinRequest (class) | 11/2/0 | 13 (6) | 5 |
| 146 | 13 | src/View/Composers/MessageList.php | MessageList (class) | 0/1/3 | 3 (2) | 0 |
| 144 | 9 | src/Panel/Concerns/HasChatActions.php | HasChatActions (trait) | 12/0/0 | 3 (0) | 24 |
| 140 | 42 | src/Support/EvaluatesClosures.php | EvaluatesClosures (trait) | 1/2/0 | 5 (0) | 0 |
| 136 | 1 | src/Panel/Concerns/HasAttachments.php | HasAttachments (trait) | 16/0/0 | 1 (0) | 16 |
| 135 | 8 | src/Console/Commands/UpgradeMorphColumns.php | UpgradeMorphColumns (class) | 1/0/0 | 5 (1) | 0 |
| 133 | 53 | src/Models/Concerns/HasDynamicIds.php | HasDynamicIds (trait) | 6/3/0 | 6 (1) | 1 |
| 131 | 14 | src/PanelRegistry.php | PanelRegistry (class) | 7/1/0 | 4 (2) | 8 |
| 125 | 19 | src/Panel/Concerns/HasMessageActions.php | HasMessageActions (trait) | 14/0/0 | 1 (0) | 8 |

### Top 30 Livewire

| lines | comment | file | class | pub/pro/pri | imports (pkg) | test files |
|--:|--:|---|---|---|---|--:|
| 2144 | 238 | src/Livewire/Chat/Chat.php | Chat (class) | 40/13/29 | 55 (31) | 40 |
| 473 | 44 | src/Livewire/Chats/Chats.php | Chats (class) | 14/7/0 | 19 (10) | 22 |
| 436 | 46 | src/Livewire/Chat/Group/Info.php | Info (class) | 13/6/3 | 21 (14) | 16 |
| 423 | 35 | src/Livewire/Chat/Group/Members/Members.php | Members (class) | 13/11/1 | 21 (14) | 15 |
| 344 | 9 | src/Livewire/Chat/Group/Join/Requests.php | Requests (class) | 8/9/0 | 19 (14) | 9 |
| 338 | 8 | src/Livewire/Chat/Group/Members/AddMembers.php | AddMembers (class) | 8/5/2 | 16 (13) | 9 |
| 296 | 10 | src/Livewire/Chat/Group/Links/Send.php | Send (class) | 6/3/0 | 18 (15) | 7 |
| 278 | 24 | src/Livewire/New/Group.php | Group (class) | 11/3/1 | 16 (12) | 10 |
| 247 | 13 | src/Livewire/Chats/Requests.php | Requests (class) | 15/3/0 | 13 (9) | 6 |
| 229 | 5 | src/Livewire/Chat/Group/Join/Lobby.php | Lobby (class) | 5/5/0 | 12 (11) | 8 |
| 221 | 22 | src/Livewire/Widgets/Wirechat.php | Wirechat (class) | 13/2/0 | 10 (3) | 6 |
| 184 | 4 | src/Livewire/Chat/Group/Members/PastMembers.php | PastMembers (class) | 5/5/0 | 13 (9) | 8 |
| 179 | 44 | src/Livewire/Concerns/ReceivesLiveUpdates.php | ReceivesLiveUpdates (trait) | 1/11/0 | 7 (7) | 0 |
| 167 | 20 | src/Livewire/Concerns/ProtectsGroupAddPrivacy.php | ProtectsGroupAddPrivacy (trait) | 0/9/1 | 6 (4) | 0 |
| 162 | 6 | src/Livewire/Chat/Group/Permissions.php | Permissions (class) | 6/2/1 | 12 (9) | 6 |
| 157 | 2 | src/Livewire/Chat/Group/Members/Banned.php | Banned (class) | 5/6/0 | 13 (10) | 8 |
| 151 | 3 | src/Livewire/Chat/Group/Links/Links.php | Links (class) | 4/7/0 | 12 (10) | 6 |
| 145 | 4 | src/Livewire/Chat/Drawer.php | Drawer (class) | 7/3/0 | 9 (2) | 5 |
| 144 | 1 | src/Livewire/Chat/Group/Links/Create.php | Create (class) | 4/4/0 | 14 (11) | 5 |
| 136 | 3 | src/Livewire/Chats/ChatsDrawer.php | ChatsDrawer (class) | 7/3/0 | 9 (2) | 6 |
| 135 | 37 | src/Livewire/Concerns/Widget.php | Widget (trait) | 6/2/1 | 3 (2) | 3 |
| 129 | 3 | src/Livewire/Modals/Modal.php | Modal (class) | 6/3/0 | 9 (2) | 4 |
| 126 | 6 | src/Livewire/New/Chat.php | Chat (class) | 5/4/0 | 9 (8) | 8 |
| 107 | 6 | src/Livewire/Concerns/ModalComponent.php | ModalComponent (class) | 10/0/1 | 2 (0) | 1 |
| 98 | 10 | src/Livewire/Chat/Info.php | Info (class) | 5/1/0 | 7 (6) | 3 |
| 94 | 19 | src/Livewire/Concerns/HasPanel.php | HasPanel (trait) | 4/2/0 | 7 (5) | 2 |
| 93 | 0 | src/Livewire/Chat/Group/Links/Show.php | Show (class) | 4/1/0 | 9 (8) | 3 |
| 89 | 10 | src/Livewire/Concerns/InteractsWithAttachmentDownloads.php | InteractsWithAttachmentDownloads (trait) | 1/4/0 | 10 (6) | 0 |
| 82 | 5 | src/Livewire/Concerns/HandlesWirechatActionErrors.php | HandlesWirechatActionErrors (trait) | 2/3/0 | 5 (1) | 0 |
| 78 | 10 | src/Livewire/Concerns/InteractsWithUI.php | InteractsWithUI (trait) | 2/2/0 | 1 (0) | 0 |

### Top 30 Blade

| lines | file | test files naming the view |
|--:|---|--:|
| 702 | resources/views/livewire/chat/partials/footer.blade.php | 0 |
| 681 | resources/views/livewire/chat/partials/body.blade.php | 0 |
| 316 | resources/views/livewire/chat/group/info.blade.php | 1 |
| 308 | resources/views/livewire/chat/drawer.blade.php | 0 |
| 299 | resources/views/livewire/chats/drawer.blade.php | 0 |
| 284 | resources/views/livewire/chat/partials/header.blade.php | 0 |
| 264 | resources/views/livewire/widgets/wire-chat.blade.php | 0 |
| 239 | resources/views/livewire/new/group.blade.php | 1 |
| 215 | resources/views/livewire/modals/modal.blade.php | 0 |
| 205 | resources/views/livewire/chat/group/members/list.blade.php | 1 |
| 199 | resources/views/livewire/chat/chat.blade.php | 1 |
| 170 | resources/views/livewire/chat/group/members/add.blade.php | 1 |
| 156 | resources/views/livewire/chat/group/links/links.blade.php | 0 |
| 147 | resources/views/livewire/chat/group/permissions.blade.php | 0 |
| 144 | resources/views/livewire/chats/requests.blade.php | 1 |
| 126 | resources/views/livewire/chats/chats.blade.php | 0 |
| 124 | resources/views/livewire/chats/partials/header.blade.php | 0 |
| 119 | resources/views/components/live.blade.php | 0 |
| 119 | resources/views/livewire/chat/group/join/requests.blade.php | 0 |
| 116 | resources/views/livewire/chats/partials/list.blade.php | 0 |
| 113 | resources/views/livewire/chat/group/links/create.blade.php | 1 |
| 112 | resources/views/components/tooltip.blade.php | 0 |
| 107 | resources/views/components/toast.blade.php | 2 |
| 103 | resources/views/livewire/new/chat.blade.php | 0 |
| 94 | resources/views/livewire/chat/group/links/show.blade.php | 0 |
| 93 | resources/views/livewire/chat/group/join/lobby.blade.php | 0 |
| 91 | resources/views/layouts/app.blade.php | 1 |
| 91 | resources/views/livewire/chat/partials/message.blade.php | 0 |
| 90 | resources/views/livewire/chat/partials/localize-times-js.blade.php | 0 |
| 85 | resources/views/components/actions/copy.blade.php | 0 |

### Top 5 JS

| lines | comment | file |
|--:|--:|---|
| 75 | 7 | scripts/build-assets.mjs |
| 25 | 1 | scripts/verify-sqlite.mjs |
| 23 | 2 | vite.config.js |
| 16 | 2 | resources/js/app.js |
| 1 | 0 | resources/js/sw.js |

### Top 2 CSS/SCSS

| lines | comment | file |
|--:|--:|---|
| 405 | 34 | resources/css/app.scss |
| 31 | 11 | resources/css/demo.scss |

### Top 30 Tests (PHP)

| lines | comment | file |
|--:|--:|---|
| 4859 | 448 | tests/Feature/ChatTest.php |
| 1936 | 2 | tests/Feature/Chat/Group/InviteFeatureTest.php |
| 1924 | 303 | tests/Unit/Models/ConversationTest.php |
| 1914 | 95 | tests/Feature/ChatsTest.php |
| 1200 | 74 | tests/Feature/Chat/Group/InfoTest.php |
| 1118 | 110 | tests/Feature/Info/MembersTest.php |
| 1044 | 129 | tests/Unit/Traits/ChatableTest.php |
| 1037 | 147 | tests/Unit/Models/MessageModelTest.php |
| 605 | 38 | tests/Feature/NewGroupTest.php |
| 533 | 23 | tests/Unit/Services/WirechatServiceTest.php |
| 530 | 13 | tests/Feature/MessageRequestFirstContactTest.php |
| 510 | 27 | tests/Feature/Info/AddMembersTest.php |
| 496 | 16 | tests/Feature/Queue/FailOnExceptionTest.php |
| 476 | 3 | tests/Feature/Chat/MessageActionsTest.php |
| 471 | 25 | tests/Feature/NewChatTest.php |
| 395 | 19 | tests/Feature/QueryCountTest.php |
| 393 | 2 | tests/Feature/Security/SecondPassTest.php |
| 374 | 7 | tests/Feature/WireChatTest.php |
| 363 | 5 | tests/Feature/ReviewFixesTest.php |
| 343 | 1 | tests/Unit/PanelTest.php |
| 338 | 1 | tests/Feature/Security/AccessControlTest.php |
| 322 | 28 | tests/Performance/MeasureTest.php |
| 315 | 39 | tests/Unit/Models/ParticipantModelTest.php |
| 314 | 9 | tests/Unit/Events/NotifyParticipantTest.php |
| 296 | 7 | tests/Feature/LiveComponentsTest.php |
| 281 | 9 | tests/Feature/Security/HardeningTest.php |
| 272 | 45 | tests/Unit/Jobs/DeleteExpiredMessagesJobTest.php |
| 263 | 6 | tests/Feature/Chat/Group/PermissionsTest.php |
| 236 | 1 | tests/Feature/Chat/AttachmentSendTest.php |
| 232 | 2 | tests/Feature/Security/LimitsTest.php |

### src classes named by no test file (72)

- src/Casts/AsTypedColumn.php
- src/Console/Commands/DeleteExpiredMessage.php
- src/Console/Commands/InstallWirechat.php
- src/Console/Commands/SetupNotifications.php
- src/Console/Commands/UpgradeMorphColumns.php
- src/Contracts/TypedColumn.php
- src/Exceptions/NoPanelProvidedException.php
- src/Http/Controllers/AttachmentController.php
- src/Http/Controllers/AttachmentImageController.php
- src/Http/Controllers/InviteController.php
- src/Http/Requests/InviteRequest.php
- src/Http/Requests/ShowAttachmentRequest.php
- src/Http/Resources/ConversationResource.php
- src/Http/Resources/GroupResource.php
- src/Http/Resources/MessageResource.php
- src/Http/Resources/WirechatUserResource.php
- src/Livewire/Chats/Settings/SettingsPage.php
- src/Livewire/Concerns/ChecksPanelArgument.php
- src/Livewire/Concerns/CreatesGroupInvites.php
- src/Livewire/Concerns/HandlesWirechatActionErrors.php
- src/Livewire/Concerns/InspectsRequest.php
- src/Livewire/Concerns/InteractsWithAttachmentDownloads.php
- src/Livewire/Concerns/InteractsWithUI.php
- src/Livewire/Concerns/LoadsSearchParticipants.php
- src/Livewire/Concerns/ProtectsGroupAddPrivacy.php
- src/Livewire/Concerns/RateLimitsActions.php
- src/Livewire/Concerns/ReauthorizesDialog.php
- src/Livewire/Concerns/ReceivesLiveUpdates.php
- src/Livewire/Concerns/ResolvesPanelSearchResults.php
- src/Livewire/Pages/Chat.php
- src/Middleware/BelongsToConversation.php
- src/Middleware/EnsureWirechatPanelAccess.php
- src/Middleware/PersistPanelMiddleware.php
- src/Middleware/SetCurrentPanel.php
- src/Models/Concerns/HasTypedColumns.php
- src/Models/Scopes/WithoutRemovedActionScope.php
- src/Models/Scopes/WithoutRemovedMessages.php
- src/Panel/Concerns/HasBrandName.php
- src/Panel/Concerns/HasFavicon.php
- src/Panel/Concerns/HasLayout.php
- src/Panel/Concerns/HasSpaMode.php
- src/Panel/Concerns/HasUnReadMessages.php
- src/Panel/Concerns/InteractsWithIcons.php
- src/Policies/ConversationPolicy.php
- src/Policies/MessagePolicy.php
- src/Support/Access.php
- src/Support/Enums/ActionSize.php
- src/Support/Enums/Alignment.php
- src/Support/Enums/FontFamily.php
- src/Support/Enums/FontWeight.php
- src/Support/Enums/IconPosition.php
- src/Support/Enums/IconSize.php
- src/Support/Enums/MaxWidth.php
- src/Support/Enums/Platform.php
- src/Support/Enums/ToastType.php
- src/Support/Enums/VerticalAlignment.php
- src/Support/EvaluatesClosures.php
- src/Support/MediaFrame.php
- src/Support/MorphPairs.php
- src/Support/WriteTransaction.php
- src/Traits/Chatable.php
- src/View/Composers/ChatFooter.php
- src/View/Composers/ChatHeader.php
- src/View/Composers/ChatsHeader.php
- src/View/Composers/ComponentViewData.php
- src/View/Composers/Composer.php
- src/View/Composers/ConversationList.php
- src/View/Composers/FileAttachment.php
- src/View/Composers/GroupInvitePreview.php
- src/View/Composers/ImageAttachment.php
- src/View/Composers/MessageBubble.php
- src/View/Composers/MessageList.php
