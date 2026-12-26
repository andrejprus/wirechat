# Technical debt register

Generated from [findings.json](findings.json) by `evidence/merge_findings.py`. Full fields (evidence, reproduction, acceptance criteria, tests) are in the JSON.

Counts: P0 0, P1 10, P2 41, P3 44, P4 13; 108 unique, 15 duplicates merged.

All findings describe the baseline. P1 and P2 were rechecked at b93676d; everything not listed here is still present (WC-CONC-001 was reproduced there too):

- WC-DB-001: fixed at b93676d: LookupIndexTest passes and the query plan uses wirechat_actions_target_type_idx from database/migrations/2026_12_25_000003_add_wirechat_lookup_indexes.php (timings not re-measured; existing hosts must publish and run the migration).
- WC-CACHE-001: fixed at b93676d: InvitePreviewCacheTest 'an invite preview is not kept beyond the request or job' passes with the scoped src/Support/InviteLookups.php, whereas the old E probe renames within one scope and cannot detect the fix.
- WC-DB-003: fixed at b93676d: LookupIndexTest shows participant_id lookups on messages and reactions use the new indexes of migration 2026_12_25_000003 (existing hosts must publish and run it).
- WC-JS-002: not_checked at b93676d: This intermittent browser error cannot be confirmed by reading code and the browser reproduction was not run.

## P0

None confirmed.

## P1

| ID | Title | Confidence | Effort | Phase | Location | Also reported as |
|---|---|---|---|---|---|---|
| WC-ARCH-001 | Panel for a non-default guard cannot be served: 'auth' middleware is always prepended | CONFIRMED | M | 22 | `src/Panel/Concerns/HasMiddleware.php:14-30` |  |
| WC-ARCH-013 | wirechat:delete-expired is not registered, so disappearing messages are never removed by the package | CONFIRMED | XS | 17 | `src/WirechatServiceProvider.php:85-92` | WC-COMPAT-002 |
| WC-COMPAT-001 | composer require wirechat/wirechat installs different code than this tree | CONFIRMED | S | 04 | `composer.json:2-3` |  |
| WC-DB-001 | On SQLite without ANALYZE, message and participant queries use the actions(type) index, so cost grows with history times all actions **(fixed at HEAD)** | CONFIRMED | S | 07 | `database/migrations/2024_11_01_000006_create_wirechat_actions_table.php:36-44` |  |
| WC-DB-002 | Chat open and chat list evaluate message visibility over the whole history (unused count, latestOfMany) | CONFIRMED | M | 06 | `src/Livewire/Chat/Chat.php:1658` | WC-LW-012 |
| WC-LW-001 | Out-of-order messages are appended unsorted and then duplicated by loadNewer | CONFIRMED | S | 12 | `src/Livewire/Chat/Chat.php:1094-1124` |  |
| WC-LW-003 | Author ignores the delete event when somebody else deletes their message | CONFIRMED | XS | 12 | `src/Livewire/Chat/Chat.php:198-214` | WC-RT-002 |
| WC-LW-008 | The chat window grows without bound | CONFIRMED | L | 11 | `src/Livewire/Chat/Chat.php:98-99` |  |
| WC-QUEUE-001 | Notification fan-out costs 4 to 9 queries and one synchronous publish per recipient | CONFIRMED | M | 17 | `src/Jobs/NotifyParticipants.php:104-130` | WC-LW-010, WC-DB-005 |
| WC-RT-001 | NotifyParticipant exceeds default Reverb size limit for long non-Latin or emoji messages | CONFIRMED | S | 14 | `src/Events/NotifyParticipant.php:150-180` |  |

## P2

| ID | Title | Confidence | Effort | Phase | Location | Also reported as |
|---|---|---|---|---|---|---|
| WC-A11Y-001 | Some controls have no visible keyboard focus | CONFIRMED | S | 30 | `resources/views/livewire/chats/partials/header.blade.php:37` |  |
| WC-A11Y-002 | Incoming messages are not announced to assistive technology | CONFIRMED | M | 30 | `resources/views/livewire/chat/partials/body.blade.php:1-330` |  |
| WC-ACL-001 | Attachment routes and channel authorization do not apply panel middleware | HIGH | S | 22 | `routes/web.php:17-31` |  |
| WC-ARCH-002 | InteractsWithWirechat adds a public typed $panel property to the host user model | CONFIRMED | S | 03 | `src/Traits/InteractsWithPanel.php:11-13` |  |
| WC-ARCH-007 | Current panel and merged panel colours persist across requests in long-lived processes | MEDIUM | S | 03 | `src/PanelRegistry.php:53-60` | WC-CACHE-002 |
| WC-CACHE-001 | Process-static invite caches are never invalidated or bounded **(fixed at HEAD)** | CONFIRMED | XS | 16 | `src/Models/Message.php:80-82` |  |
| WC-CI-001 | No continuous integration or dependency automation | CONFIRMED | M | 36 | `composer.json` |  |
| WC-COMPAT-005 | README has no working installation procedure | CONFIRMED | S | 39 | `README.md:18-24` |  |
| WC-COMPAT-006 | On PostgreSQL search is case-sensitive and fails on non-text searchable attributes | CONFIRMED | S | 20 | `src/Support/Like.php:33-58` |  |
| WC-COMPAT-007 | Conversation lookup inside an outer transaction fails on MariaDB 11.8.9 defaults | HIGH | M | 18 | `src/Traits/InteractsWithWirechat.php:297-378` |  |
| WC-CONC-001 | DeleteConversationJob fails with 'database is locked' on SQLite while others are writing | CONFIRMED | XS | 18 | `src/Jobs/DeleteConversationJob.php:40-45` |  |
| WC-DB-003 | No index on messages.participant_id and message_reactions.participant_id: deleting a participant scans both tables **(fixed at HEAD)** | CONFIRMED | XS | 07 | `database/migrations/2024_11_01_000004_create_wirechat_messages_table.php:26` |  |
| WC-DB-004 | DeleteExpiredMessagesJob loads every candidate message of every disappearing conversation and deletes row by row outside a transaction | CONFIRMED | M | 17 | `src/Jobs/DeleteExpiredMessagesJob.php:49-92` | WC-QUEUE-004 |
| WC-DB-007 | createGroup() is not atomic when called through the model API | CONFIRMED | S | 18 | `src/Traits/InteractsWithWirechat.php:440-490` | WC-LW-011 |
| WC-DB-010 | The test suite runs with SQLite foreign keys off, so cascades and constraint errors are mostly untested | CONFIRMED | S | 32 | `tests/TestCase.php:47-51` |  |
| WC-DB-013 | Polymorphic id columns are unsigned integers: UUID/ULID user models work only by SQLite affinity | HIGH | L | 03 | `database/migrations/2024_11_01_000003_create_wirechat_participants_table.php:30-31` |  |
| WC-JS-001 | Conversation channels stay subscribed after the chat is left | CONFIRMED | M | 15 | `resources/views/components/live.blade.php:19-27` |  |
| WC-JS-002 | Intermittent Alpine scope errors when switching chats with wire:navigate (not rechecked) | HIGH | M | 24 | `resources/views/livewire/chats/partials/list.blade.php:20-60` |  |
| WC-JS-003 | Each loaded message adds about 21 global listeners, 2 observers and 32 DOM nodes | CONFIRMED | L | 27 | `resources/views/livewire/chat/partials/body.blade.php:470-545` |  |
| WC-LW-002 | Deleting a message computes load flags before the row is deleted | CONFIRMED | XS | 12 | `src/Livewire/Chat/Chat.php:762-849` |  |
| WC-LW-004 | Reconnect catch-up marks messages read that are not on screen | CONFIRMED | XS | 12 | `src/Livewire/Chat/Chat.php:1126-1155` |  |
| WC-LW-005 | Day groups are keyed by relative labels and break across midnight | CONFIRMED | S | 12 | `src/Livewire/Chat/Chat.php:1088-1124` |  |
| WC-LW-007 | Each loaded day adds a query to every chat request | CONFIRMED | M | 08 | `src/Livewire/Chat/Chat.php:98-99` |  |
| WC-LW-009 | After jumpToMessage the chat stops catching up after reconnects | CONFIRMED | XS | 12 | `src/Livewire/Chat/Chat.php:1470-1475` |  |
| WC-LW-013 | One incoming message refreshes the chat list from two sources | HIGH | S | 14 | `src/Livewire/Chat/Chat.php:276` | WC-RT-007 |
| WC-LW-014 | Chat list keeps all loaded ids and re-renders all of them on every event | HIGH | M | 08 | `src/Livewire/Chats/Chats.php:39-44` |  |
| WC-LW-016 | Send pipeline and group rules are duplicated, Chat holds 2144 lines | HIGH | L | 05 | `src/Livewire/Chat/Chat.php:421-756` |  |
| WC-ORM-001 | Message visibility is an auth()-dependent global scope with about a dozen correlated subqueries | CONFIRMED | L | 06 | `src/Models/Scopes/WithoutRemovedMessages.php:28-103` |  |
| WC-PERF-001 | Chat-list id query cost grows with the conversations of all users, not only the user's own | CONFIRMED | M | 06 | `src/Livewire/Chats/Chats.php:220-278` |  |
| WC-PHP-001 | Chat Livewire component holds nine responsibilities in 2,144 lines | CONFIRMED | XL | 05 | `src/Livewire/Chat/Chat.php:1-2144` |  |
| WC-PHP-002 | Two divergent implementations announce a sent message; both swallow errors | CONFIRMED | S | 14 | `src/Livewire/Chat/Chat.php:1366-1408` |  |
| WC-QUEUE-002 | Worker queue names and the expiry schedule are not documented for hosts | HIGH | XS | 39 | `src/Panel/Concerns/HasBroadcasting.php:11-13` |  |
| WC-QUEUE-003 | sendMessageTo(broadcast: true) dispatches before the caller's transaction commits | HIGH | XS | 18 | `src/Traits/InteractsWithWirechat.php:509-596` |  |
| WC-RT-003 | broadcasting(false) does not stop message broadcasts | CONFIRMED | S | 15 | `src/Panel/Concerns/HasBroadcasting.php:13-25` |  |
| WC-RT-004 | MessageRequestUpdated is not rescued: broadcaster outage fails a committed accept | CONFIRMED | XS | 14 | `src/Livewire/Chat/Chat.php:1938-1989` |  |
| WC-SEARCH-001 | Every chat-list search reads all distinct participant types of the whole table | CONFIRMED | S | 20 | `src/Livewire/Chats/Chats.php:398-447` |  |
| WC-STORAGE-001 | Attachment files are deleted before the surrounding transaction commits | CONFIRMED | S | 21 | `src/Models/Attachment.php:142-150` |  |
| WC-STORAGE-003 | createGroup records a cover even when the disk refuses the write | CONFIRMED | XS | 21 | `src/Traits/InteractsWithWirechat.php:457-475` |  |
| WC-TEST-001 | Database engines other than SQLite are not part of the suite | CONFIRMED | M | 33 | `tests/TestCase.php:46-51` |  |
| WC-TEST-003 | Host-facing paths without tests | HIGH | L | 32 | `src/Console/Commands/DeleteExpiredMessage.php` |  |
| WC-TEST-004 | Lock, race, migration-rollback and search tests only work on SQLite | CONFIRMED | M | 33 | `tests/Feature/Security/ConcurrentWritesTest.php:24-55` |  |

## P3

| ID | Title | Confidence | Effort | Phase | Location | Also reported as |
|---|---|---|---|---|---|---|
| WC-A11Y-003 | Duplicate main landmarks, missing h1 and heading order | CONFIRMED | S | 30 | `resources/views/layouts/app.blade.php:57` |  |
| WC-A11Y-005 | Group bubble with a long sender name overflows its background on a phone | CONFIRMED | XS | 28 | `resources/views/livewire/chat/partials/body.blade.php:360-600` |  |
| WC-ACL-003 | Participant channel compares $user->id instead of getKey() | HIGH | XS | 22 | `routes/channels.php:84-88` | WC-LW-017 |
| WC-ARCH-003 | Delete cascades use the default DB connection while models may use another | MEDIUM | XS | 18 | `src/Models/Conversation.php:112-126` |  |
| WC-ARCH-004 | Unknown panel ids silently resolve to the default panel; getPanel() without argument throws TypeError | CONFIRMED | S | 03 | `src/PanelRegistry.php:53-104` |  |
| WC-ARCH-005 | Two panels with the same path silently overwrite each other's routes | CONFIRMED | XS | 03 | `routes/web.php:35-80` |  |
| WC-ARCH-006 | Default empty panel path registers a root catch-all /{conversation} | HIGH | S | 03 | `src/Panel/Concerns/HasRoutes.php:30-31` |  |
| WC-ARCH-008 | Panel::routes() is accepted but never registered | CONFIRMED | XS | 03 | `src/Panel/Concerns/HasRoutes.php:118-142` |  |
| WC-ARCH-009 | attachments(false) does not disable attachments enabled earlier | CONFIRMED | XS | 03 | `src/Panel/Concerns/HasAttachments.php:25-36` |  |
| WC-ARCH-010 | Group member limit depends on the request's current panel, not on the group | HIGH | S | 13 | `src/Models/Conversation.php:222-241` |  |
| WC-ARCH-012 | Legacy WirechatService accessors report values that differ from the panel configuration | CONFIRMED | XS | 03 | `src/Services/WirechatService.php:150-236` |  |
| WC-BLADE-001 | Package layout requires the host entry resources/js/app.js | HIGH | XS | 25 | `resources/views/layouts/app.blade.php:48` |  |
| WC-CI-002 | composer install points core.hooksPath at a directory that does not exist | CONFIRMED | XS | 36 | `composer.json:64-69` |  |
| WC-CI-003 | composer test rewrites source files | CONFIRMED | XS | 36 | `composer.json:79-83` |  |
| WC-CI-004 | JavaScript tests are not wired to any script | CONFIRMED | XS | 36 | `package.json:4-6` |  |
| WC-COMPAT-003 | Model factories point to classes that consumers do not get | CONFIRMED | S | 04 | `composer.json:13-21` |  |
| WC-COMPAT-004 | Distribution archive ships development files, including local machine paths | CONFIRMED | XS | 04 | `.gitattributes:1-30` | WC-ARCH-011, WC-DOC-001 |
| WC-CSS-001 | wc-border-primary uses the light token in dark mode | CONFIRMED | XS | 23 | `resources/css/app.scss:331-336` |  |
| WC-CSS-002 | Emoji picker dark variables follow the OS, not the dark class | HIGH | XS | 23 | `resources/views/livewire/chat/chat.blade.php:93-160` |  |
| WC-DB-006 | Group writes cost 12 to 20 queries and one or more transactions per member or join request | CONFIRMED | M | 18 | `src/Livewire/Chat/Group/Join/Requests.php:112-160` |  |
| WC-DB-008 | Deleting a conversation leaves actions rows of its messages and participants | CONFIRMED | S | 18 | `src/Models/Conversation.php:110-128` |  |
| WC-DB-009 | Second-precision timestamps: a message in the same second as read or clear is treated as before it | CONFIRMED | M | 19 | `src/Models/Conversation.php:1037-1060` |  |
| WC-DB-011 | NotifyParticipants pages by offset over a non-unique, changing sort column | MEDIUM | S | 17 | `src/Jobs/NotifyParticipants.php:102-128` | WC-QUEUE-005 |
| WC-DB-012 | clearFor() hides nothing newer than a still-set conversation_deleted_at | CONFIRMED | S | 13 | `src/Models/Scopes/WithoutRemovedMessages.php:88-97` |  |
| WC-DB-014 | Some lists are unbounded | CONFIRMED | M | 06 | `src/Livewire/Chat/Group/Members/Banned.php:106-135` |  |
| WC-DOC-003 | README presents composer test as a check and omits package commands | CONFIRMED | S | 39 | `README.md:108-120` |  |
| WC-I18N-001 | No right-to-left support | CONFIRMED | M | 31 | `resources/views/layouts/app.blade.php:2` |  |
| WC-JS-004 | Reopening a widget chat right after closing it can be lost | HIGH | S | 24 | `resources/views/livewire/widgets/wire-chat.blade.php:111-169` |  |
| WC-JS-005 | Notification script assumes Echo and asks permission outside a user action | MEDIUM | S | 24 | `src/WirechatServiceProvider.php:414-535` |  |
| WC-JS-006 | Service worker client registry is lost when the worker restarts | MEDIUM | S | 24 | `stubs/ServiceWorkerJsScript.stub:1-54` |  |
| WC-LW-006 | Text deleted for everyone remains visible as the quote of a reply | CONFIRMED | XS | 12 | `src/Livewire/Chat/Chat.php:840-848` |  |
| WC-LW-015 | deleteForEveryone broadcasts before deleting and has no transaction | MEDIUM | XS | 18 | `src/Livewire/Chat/Chat.php:824-848` | WC-RT-005 |
| WC-OBS-001 | Broadcast failures are swallowed or logged without context | CONFIRMED | S | 38 | `src/Traits/InteractsWithWirechat.php:590-595` |  |
| WC-ORM-002 | Delete hooks call ->exists() on a related model, which asks whether any row exists | CONFIRMED | XS | 06 | `src/Models/Message.php:202-207` |  |
| WC-ORM-003 | Overriding a model changes its morph class, and no morph map keeps old rows attached | MEDIUM | S | 03 | `src/Services/WirechatService.php:302-360` |  |
| WC-PERF-002 | One rendered message is 11.8 KB of HTML, a third of it whitespace | CONFIRMED | M | 25 | `resources/views/livewire/chat/partials/body.blade.php:336-675` |  |
| WC-PHP-003 | Domain classes depend on request context (auth(), abort(), current panel) | CONFIRMED | L | 05 | `src/Models/Conversation.php:222-260` |  |
| WC-PHP-005 | Service worker and Echo JavaScript built as a PHP heredoc in the service provider | CONFIRMED | M | 25 | `src/WirechatServiceProvider.php:404-542` |  |
| WC-PHP-006 | Searchable-column filter duplicated in four components with schema introspection per search | CONFIRMED | S | 20 | `src/Livewire/Chats/Chats.php:388-449` |  |
| WC-RT-006 | The sender's other tabs do not receive own messages live | HIGH | S | 15 | `src/Livewire/Chat/Chat.php:236-278` |  |
| WC-SEARCH-002 | Default user search limits to 20 unordered rows before permission filtering | HIGH | S | 20 | `src/Panel/Concerns/HasUsersSearch.php:54-63` |  |
| WC-STORAGE-002 | Group creation can leave an orphaned photo file | CONFIRMED | XS | 21 | `src/Traits/InteractsWithWirechat.php:440-495` |  |
| WC-STORAGE-004 | Default configuration serves attachments from permanent public URLs | HIGH | XS | 39 | `config/wirechat.php:105-116` |  |
| WC-TEST-002 | The suite never runs with Eloquent strict mode | CONFIRMED | S | 33 | `tests/TestCase.php:81-83` |  |

## P4

| ID | Title | Confidence | Effort | Phase | Location | Also reported as |
|---|---|---|---|---|---|---|
| WC-A11Y-004 | No reduced-motion handling; very small message action targets | CONFIRMED | S | 28 | `resources/views/livewire/chat/partials/body.blade.php:448-485` |  |
| WC-ACL-002 | Page middleware and Access::panel differ for models without canAccessWirechatPanel | HIGH | XS | 22 | `src/Middleware/EnsureWirechatPanelAccess.php:22-34` |  |
| WC-BLADE-002 | Some components are not used by the package | HIGH | XS | 25 | `resources/views/components/tooltip.blade.php:1-112` |  |
| WC-DB-015 | Redundant or never-planned indexes and unused deleted_at columns | MEDIUM | S | 07 | `database/migrations/2024_11_01_000003_create_wirechat_participants_table.php:36-46` |  |
| WC-DOC-002 | AGENTS.md panel, config and model lists are behind the code | CONFIRMED | S | 39 | `AGENTS.md:103-143` |  |
| WC-DOC-004 | COMPONENTS.md omits two components | CONFIRMED | XS | 39 | `docs/COMPONENTS.md:1-54` |  |
| WC-I18N-002 | Translation keys without a literal use | MEDIUM | S | 31 | `lang/en/chat.php:1` |  |
| WC-I18N-003 | Invite creation date is formatted in English | HIGH | XS | 31 | `resources/views/livewire/chat/group/links/show.blade.php:31` |  |
| WC-JS-007 | Every chat-list row registers its own window listeners | CONFIRMED | S | 24 | `resources/views/livewire/chats/partials/list.blade.php:20-40` |  |
| WC-PHP-004 | Unused traits, empty hook and commented-out code | CONFIRMED | XS | 05 | `src/Panel/Concerns/HasSpaMode.php:1-45` |  |
| WC-SEARCH-003 | Default user search does not check that searchable attributes are columns | LOW | XS | 20 | `src/Panel/Concerns/HasUsersSearch.php:56-60` |  |
| WC-VITE-001 | Published asset URLs carry no version | MEDIUM | XS | 26 | `resources/views/livewire/chat/chat.blade.php:15` |  |
| WC-VITE-002 | Dead placeholder file resources/js/sw.js is tracked | CONFIRMED | XS | 05 | `resources/js/sw.js:1` | WC-JS-008 |
