# Modernization roadmap

Phase numbers follow the brief. Execution order differs where dependencies require it. Nothing here has been implemented. Effort is a T-shirt count of the linked findings, not hours.

## Recommended execution order

- **Wave 0: safety net**: phases 36, 32, 04. CI, the missing regression tests, an honest install path.
- **Wave 1: confirmed P1 defects**, small fixes each with a test: WC-ARCH-013, WC-RT-001, WC-LW-001, WC-LW-003, WC-ARCH-001, WC-DB-001, WC-DB-002, WC-QUEUE-001. WC-DB-001 was addressed after the baseline: verify only.
- **Wave 2: data, rendering, browser tests**: phases 07, 06, 33, 08, 11, 09, 24, 27. Bound the window before optimising inside it.
- **Wave 3: consistency**: phases 17, 03, 14, 15, 19, 16, 18, 21, 22, 20.
- **Wave 4: structure**: phases 13, 12, 05, 35, 02, 10. Only after behaviour is pinned.
- **Wave 5: frontend and product**: phases 23, 25, 26, 28, 29, 30, 31. Can run beside waves 3 and 4.
- **Wave 6: operations and close**: phases 34, 37, 38, 39, 40.
- P1 handled later: WC-LW-008, needs browser tests and a window design first: phase 11.

Sequential: 32 before 05/06/11/12/13; 07 before 06; 08 → 11 → 09/10/27; 12 before 05.
Safe in parallel: 23, 25, 26, 31, 38, 39 with anything that does not touch the same views.

## Proposed dependencies (plan, not existing code)

```mermaid
flowchart LR
  P36[36 CI] --> P32[32 Tests]
  P32 --> P07[07 Indexes] --> P06[06 ORM] --> P13[13 Conversation]
  P32 --> P08[08 Livewire] --> P11[11 Virtualization] --> P12[12 Chat] --> P05[05 Refactoring]
  P11 --> P10[10 Islands]
  P11 --> P27[27 JS perf]
  P32 --> P17[17 Queues] --> P37[37 Deploy]
  P32 --> P14[14 Realtime] --> P15[15 Reverb]
  P14 --> P19[19 Delivery]
  P07 --> P18[18 Transactions] --> P21[21 Files]
```

01 is this audit.

## 02. PHP 8.6 Modernization & Best Practices

- **Objective:** Use PHP 8.6 features only where they make code clearer or safer.
- **Findings:** none; optional work only
- **Files:** to be scoped
- **Depends on / prerequisites:** 32, 35
- **Changes:** none required by evidence
- **Compatibility constraints:** No public signature changes.
- **Deliverables:** a short assessment; change only with a measured reason
- **Tests:** existing suite stays green
- **Benchmarks:** none
- **Acceptance:** linked findings closed with a test; suite, PHPStan and Pint pass
- **Risk:** Low. **Effort:** not estimated

## 03. Laravel 13 Package Architecture

- **Objective:** Fix panel, guard and provider behaviour.
- **Findings:** WC-ARCH-002 (P2), WC-ARCH-007 (P2), WC-DB-013 (P2), WC-ARCH-004 (P3), WC-ARCH-005 (P3), WC-ARCH-006 (P3), WC-ARCH-008 (P3), WC-ARCH-009 (P3), WC-ARCH-012 (P3), WC-ORM-003 (P3)
- **Files:** `database/migrations/2024_11_01_000003_create_wirechat_participants_table.php`; `docs/LARAVEL_UPGRADE_PLAN.md`; `routes/web.php`; `src/Console/Commands/UpgradeMorphColumns.php`; `src/Panel/Concerns/HasAttachments.php`; `src/Panel/Concerns/HasRoutes.php`; `src/PanelRegistry.php`; `src/Services/ColorService.php`; +4 more in findings.json
- **Depends on / prerequisites:** 32
- **Changes:** WC-ARCH-002: Move panel state off the model (parameter or protected, specifically named property) while keeping resolvePanel()/getPanel() compatible; WC-ARCH-007: Reset on request/job boundaries; do not merge panel colours into the global map (ColorService::all already merges the current panel); WC-DB-013: Add a configurable morph key type for new installs and a full upgrade path; state the limit in the README until then
- **Compatibility constraints:** Panel methods are public API: additive changes only.
- **Deliverables:** code for the linked findings, tests, CHANGELOG entry
- **Tests:** user model with a panel attribute; sequential request test without app refresh; registry unit tests for both; PanelTest duplicate path; +4 more in findings.json
- **Benchmarks:** none
- **Acceptance:** $user->panel behaves as a normal Eloquent attribute; two sequential requests on different panels in one worker are independent
- **Risk:** Medium. **Effort:** L×1, S×5, XS×4

## 04. Composer Dependencies & Package Compatibility

- **Objective:** Make the documented install deliver this code.
- **Findings:** WC-COMPAT-001 (P1), WC-COMPAT-003 (P3), WC-COMPAT-004 (P3)
- **Files:** `.gitattributes`; `GATES.md`; `README.md`; `composer.json`; `src/Models/Conversation.php`
- **Depends on / prerequisites:** none
- **Changes:** WC-COMPAT-001: Choose the fork's identity (own package name, or tagged releases) and document the repositories entry and constraint
- **Compatibility constraints:** Package name and namespace decide how hosts upgrade; owner decision.
- **Deliverables:** code for the linked findings, tests, CHANGELOG entry
- **Tests:** CI job installing the package into a fresh application; Assert the git archive file list; extend PackageBoundaryTest to the archive; PackageBoundaryTest assertion
- **Benchmarks:** clean-host install
- **Acceptance:** Documented commands install a commit of this repository in a clean host
- **Risk:** Medium. **Effort:** S×2, XS×1

## 05. SOLID, Clean Architecture & Refactoring

- **Objective:** Split oversized classes along the boundaries in 06 and 37.
- **Findings:** WC-LW-016 (P2), WC-PHP-001 (P2), WC-PHP-003 (P3), WC-PHP-004 (P4), WC-VITE-002 (P4)
- **Files:** `resources/js/sw.js`; `src/Livewire/Chat/Chat.php`; `src/Livewire/Chat/Group/Links/Send.php`; `src/Models/Conversation.php`; `src/Models/Message.php`; `src/Models/Scopes/WithoutRemovedMessages.php`; `src/Panel.php`; `src/Panel/Concerns/HasBrandName.php`; +3 more in findings.json
- **Depends on / prerequisites:** 32, 36, 12
- **Changes:** WC-LW-016: Extract a send action and a participant-limit rule; keep public signatures; WC-PHP-001: Follow the extraction order in 06-php-code-quality.md
- **Compatibility constraints:** Livewire action names and events stay.
- **Deliverables:** code for the linked findings, tests, CHANGELOG entry
- **Tests:** characterization tests first; characterisation tests listed in 06; console-context tests
- **Benchmarks:** query and byte budgets
- **Acceptance:** All callers use one path; public methods/properties unchanged; existing ChatTest passes unchanged
- **Risk:** High. **Effort:** L×2, XL×1, XS×2

## 06. Eloquent ORM & Database Performance

- **Objective:** Make message visibility queries cheap and independent of history size.
- **Findings:** WC-DB-002 (P1), WC-ORM-001 (P2), WC-PERF-001 (P2), WC-DB-014 (P3), WC-ORM-002 (P3)
- **Files:** `src/Livewire/Chat/Chat.php`; `src/Livewire/Chat/Group/Members/Banned.php`; `src/Livewire/Chats/Chats.php`; `src/Livewire/Chats/Requests.php`; `src/Models/Conversation.php`; `src/Models/Group.php`; `src/Models/Message.php`; `src/Models/Scopes/WithoutRemovedMessages.php`
- **Depends on / prerequisites:** 32, 07
- **Changes:** WC-DB-002: Stop counting on mount (keep the public property, lazy or null); replace latestOfMany with a per-conversation ordered limit-1 lookup over the (conversation_id, created_at, id) index; add created_at range bounds to keyset conditions; WC-ORM-001: Extract a visibleTo($viewer) scope with a flatter SQL form (join on the viewer participant); keep the global scope as compatibility default; WC-PERF-001: Restrict by the user's participant rows first (join or id IN from participants, using the participantable index), keeping the existing filters
- **Compatibility constraints:** Global scope behaviour is relied on by hosts.
- **Deliverables:** code for the linked findings, tests, CHANGELOG entry
- **Tests:** Query-shape test: no unbounded count on mount; query log assertion; Chat list contents and cursor paging unchanged (tests/Feature/ChatsTest.php)
- **Benchmarks:** history profiles in 29
- **Acceptance:** SQL time of chat open is flat from 100 to 10000 messages; No count query on mount; Query time at 10000 total conversations is close to the time at 100 for the same user
- **Risk:** High. **Effort:** L×1, M×3, XS×1

## 07. Database Migrations, Indexes & Query Optimization

- **Objective:** Add the indexes the planner needs; decide on key types.
- **Findings:** WC-DB-001 (P1), WC-DB-003 (P2), WC-DB-015 (P4)
- **Files:** `database/migrations/2024_11_01_000003_create_wirechat_participants_table.php`; `database/migrations/2024_11_01_000004_create_wirechat_messages_table.php`; `database/migrations/2024_11_01_000006_create_wirechat_actions_table.php`; `database/migrations/2026_05_13_000001_create_wirechat_settings_table.php`; `database/migrations/2026_12_25_000001_create_wirechat_message_reactions_table.php`; `src/Models/Scopes/WithoutRemovedActionScope.php`; `src/Models/Scopes/WithoutRemovedMessages.php`
- **Depends on / prerequisites:** 32
- **Changes:** WC-DB-001: Add an index on actions (actionable_id, actionable_type, type) in a new additive migration; SQLite picks it even with the existing indexes. Until then operators can run ANALYZE or PRAGMA optimize; WC-DB-003: Add both indexes in an additive migration
- **Compatibility constraints:** Additive migrations only; never rewrite shipped ones.
- **Deliverables:** code for the linked findings, tests, CHANGELOG entry
- **Tests:** Plan assertion in tests/Feature/PerformanceIndexMigrationTest.php
- **Benchmarks:** EXPLAIN QUERY PLAN, history profiles
- **Acceptance:** EXPLAIN shows the composite index for delete and removed-by-admin subqueries without ANALYZE; Plan shows SEARCH on both tables
- **Risk:** Medium. **Effort:** S×2, XS×1

## 08. Livewire 4 Architecture & Best Practices

- **Objective:** Make the loaded window and list correct and cheap per request.
- **Findings:** WC-LW-007 (P2), WC-LW-014 (P2)
- **Files:** `src/Livewire/Chat/Chat.php`; `src/Livewire/Chats/Chats.php`
- **Depends on / prerequisites:** 32
- **Changes:** WC-LW-007: Keep one flat collection (or ids) in state and group at render; WC-LW-014: Update the changed row only (island or keyed child) and cap depth
- **Compatibility constraints:** Component aliases and events stay.
- **Deliverables:** code for the linked findings, tests, CHANGELOG entry
- **Tests:** query count test over 1 and 10 days; payload size test
- **Benchmarks:** query counts per request
- **Acceptance:** Query count of a no-op action is independent of day count; Queries and HTML per notification do not grow with depth
- **Risk:** Medium. **Effort:** M×2

## 09. Livewire Hydration & State Optimization

- **Objective:** Reduce state and response size.
- **Findings:** none; optional work only
- **Files:** to be scoped
- **Depends on / prerequisites:** 08
- **Changes:** none required by evidence
- **Compatibility constraints:** none
- **Deliverables:** a short assessment; change only with a measured reason
- **Tests:** existing suite stays green
- **Benchmarks:** snapshot and response bytes
- **Acceptance:** linked findings closed with a test; suite, PHPStan and Pint pass
- **Risk:** Medium. **Effort:** not estimated

## 10. Livewire Islands & Partial Rendering

- **Objective:** Isolate message history and list rows so one event does not re-render everything.
- **Findings:** none; optional work only
- **Files:** to be scoped
- **Depends on / prerequisites:** 09, 11
- **Changes:** none required by evidence
- **Compatibility constraints:** Published views keep working.
- **Deliverables:** a short assessment; change only with a measured reason
- **Tests:** existing suite stays green
- **Benchmarks:** response bytes per incoming message
- **Acceptance:** linked findings closed with a test; suite, PHPStan and Pint pass
- **Risk:** Medium. **Effort:** not estimated

## 11. Infinite Scroll & Message Virtualization

- **Objective:** Bound the chat window and chat list.
- **Findings:** WC-LW-008 (P1)
- **Files:** `src/Livewire/Chat/Chat.php`
- **Depends on / prerequisites:** 32, 33, 08
- **Changes:** WC-LW-008: Cap the window and drop from the far end, setting the matching canLoad flag; later virtualize
- **Compatibility constraints:** Scroll behaviour, jump-to-message and unread separator stay.
- **Deliverables:** code for the linked findings, tests, CHANGELOG entry
- **Tests:** cap after many loadOlder calls
- **Benchmarks:** 1000-message and 1000-conversation sweeps
- **Acceptance:** Loaded rows never exceed the cap; Scrolling both ways still reaches all messages
- **Risk:** High. **Effort:** L×1

## 12. Chat Component Refactoring

- **Objective:** Extract send, history and announce responsibilities from Chat.
- **Findings:** WC-LW-001 (P1), WC-LW-003 (P1), WC-LW-002 (P2), WC-LW-004 (P2), WC-LW-005 (P2), WC-LW-009 (P2), WC-LW-006 (P3)
- **Files:** `resources/views/livewire/chat/partials/body.blade.php`; `src/Helpers/Helper.php`; `src/Livewire/Chat/Chat.php`; `src/Models/Message.php`; `tests/Feature/ChatTest.php`
- **Depends on / prerequisites:** 32, 08, 11
- **Changes:** WC-LW-001: Insert by (created_at,id) and take cursors from the min/max; dedupe by id in append/prepend; WC-LW-003: Remove by id whenever the id is in the window, whoever the author is; WC-LW-002: Delete first, then update the window and flags; WC-LW-004: Mark read only when canLoadNewer is false (loadNewer already does this); +2 more in findings.json
- **Compatibility constraints:** Public actions and events stay.
- **Deliverables:** code for the linked findings, tests, CHANGELOG entry
- **Tests:** own send racing a peer event; admin delete seen by author; own delete seen in second component; admin deletes member message, author component renders; +6 more in findings.json
- **Benchmarks:** query budgets
- **Acceptance:** Out-of-order delivery leaves a sorted, unique window and canLoadNewer false; Author's open chat removes an admin-deleted message; A second tab removes an own deletion; +5 more in findings.json
- **Risk:** High. **Effort:** S×2, XS×5

## 13. Conversation Model Refactoring

- **Objective:** Split Conversation and define an explicit viewer scope.
- **Findings:** WC-ARCH-010 (P3), WC-DB-012 (P3)
- **Files:** `src/Livewire/Chat/Chat.php`; `src/Models/Conversation.php`; `src/Models/Scopes/WithoutRemovedMessages.php`
- **Depends on / prerequisites:** 06
- **Changes:** low-priority items listed above
- **Compatibility constraints:** Public model methods are extension points.
- **Deliverables:** code for the linked findings, tests, CHANGELOG entry
- **Tests:** addParticipant under two panels with different limits
- **Benchmarks:** query budgets
- **Acceptance:** linked findings closed with a test; suite, PHPStan and Pint pass
- **Risk:** High. **Effort:** S×2

## 14. Real-time Messaging Architecture

- **Objective:** One correct delivery path for every message event.
- **Findings:** WC-RT-001 (P1), WC-LW-013 (P2), WC-PHP-002 (P2), WC-RT-004 (P2)
- **Files:** `src/Events/MessageRequestUpdated.php`; `src/Events/NotifyParticipant.php`; `src/Jobs/NotifyParticipants.php`; `src/Livewire/Chat/Chat.php`; `src/Livewire/Chats/Chats.php`; `src/Traits/InteractsWithWirechat.php`; `src/WirechatServiceProvider.php`
- **Depends on / prerequisites:** 32
- **Changes:** WC-RT-001: Bound the preview in the payload, or send ids only and let the client fetch; WC-LW-013: Coalesce in the browser or let one source refresh; WC-PHP-002: Extract MessageAnnouncer and use report(); WC-RT-004: Implement ShouldRescue or use the same guarded dispatch as messages
- **Compatibility constraints:** Event names, channels and payload keys stay.
- **Deliverables:** code for the linked findings, tests, CHANGELOG entry
- **Tests:** payload size at max length; request count browser test; fake a throwing broadcaster; throwing broadcaster on accept and dismiss
- **Benchmarks:** payload bytes
- **Acceptance:** Publish succeeds at maximum message length in any script; One Chats request per received message in a browser trace; both paths dispatch the same events; +2 more in findings.json
- **Risk:** Medium. **Effort:** S×3, XS×1

## 15. Laravel Reverb, Echo & WebSocket

- **Objective:** Fit payloads into server limits and fix subscriptions.
- **Findings:** WC-JS-001 (P2), WC-RT-003 (P2), WC-RT-006 (P3)
- **Files:** `resources/views/components/live.blade.php`; `resources/views/livewire/chat/chat.blade.php`; `src/Jobs/NotifyParticipants.php`; `src/Livewire/Chat/Chat.php`; `src/Panel/Concerns/HasBroadcasting.php`
- **Depends on / prerequisites:** 14
- **Changes:** WC-JS-001: Leave the conversation channel when its last listener is removed, keeping shared participant channels; WC-RT-003: Honour the flag at dispatch, or rename/document it
- **Compatibility constraints:** Event payload keys are consumed by hosts.
- **Deliverables:** code for the linked findings, tests, CHANGELOG entry
- **Tests:** browser test: visit 5 chats, count subscribed channels; no publish with broadcasting(false)
- **Benchmarks:** payload bytes for Cyrillic and emoji
- **Acceptance:** Subscribed conversation channels do not exceed the open chats; Behaviour matches documentation
- **Risk:** Medium. **Effort:** M×1, S×2

## 16. Redis, Cache & Distributed State

- **Objective:** Scope static and singleton caches to the request.
- **Findings:** WC-CACHE-001 (P2)
- **Files:** `src/Models/Message.php`
- **Depends on / prerequisites:** 32
- **Changes:** WC-CACHE-001: Use a scoped service
- **Compatibility constraints:** none
- **Deliverables:** code for the linked findings, tests, CHANGELOG entry
- **Tests:** preview reflects a rename after request reset
- **Benchmarks:** none
- **Acceptance:** linked findings closed with a test; suite, PHPStan and Pint pass
- **Risk:** Low. **Effort:** XS×1

## 17. Queues, Jobs & Background Processing

- **Objective:** Batch fan-out, bound expiry work, register commands.
- **Findings:** WC-ARCH-013 (P1), WC-QUEUE-001 (P1), WC-DB-004 (P2), WC-DB-011 (P3)
- **Files:** `src/Console/Commands/DeleteExpiredMessage.php`; `src/Events/NotifyParticipant.php`; `src/Jobs/DeleteExpiredMessagesJob.php`; `src/Jobs/NotifyParticipants.php`; `src/WirechatServiceProvider.php`
- **Depends on / prerequisites:** 32
- **Changes:** WC-ARCH-013: Register the command and document the schedule; WC-QUEUE-001: Batch access and settings lookups, avoid the double check, split into chunk jobs; WC-DB-004: Filter by created_at <= now - duration in SQL, chunkById, eager load attachment, bound each batch in a transaction
- **Compatibility constraints:** Job class names and queue names stay or are aliased.
- **Deliverables:** code for the linked findings, tests, CHANGELOG entry
- **Tests:** artisan('wirechat:delete-expired') deletes an expired message; artisan('wirechat:delete-expired') dispatches the job; query count for 10 vs 50 members; query count test for the job; +1 more in findings.json
- **Benchmarks:** queries per recipient
- **Acceptance:** artisan list shows the command; documented schedule; Query count sublinear in members; +4 more in findings.json
- **Risk:** Medium. **Effort:** M×2, S×1, XS×1

## 18. Transactions, Concurrency & Idempotency

- **Objective:** Make group, delete and file operations atomic.
- **Findings:** WC-COMPAT-007 (P2), WC-CONC-001 (P2), WC-DB-007 (P2), WC-QUEUE-003 (P2), WC-ARCH-003 (P3), WC-DB-006 (P3), WC-DB-008 (P3), WC-LW-015 (P3)
- **Files:** `src/Jobs/DeleteConversationJob.php`; `src/Livewire/Chat/Chat.php`; `src/Livewire/Chat/Group/Join/Requests.php`; `src/Livewire/Chat/Group/Members/AddMembers.php`; `src/Livewire/New/Group.php`; `src/Models/Conversation.php`; `src/Models/Message.php`; `src/Models/Participant.php`; +3 more in findings.json
- **Depends on / prerequisites:** 32, 07
- **Changes:** WC-COMPAT-007: Retry outside the snapshot or handle error 1020; add MariaDB to the test matrix; WC-CONC-001: Run the delete through WriteTransaction::run($this->conversation, ...); WC-DB-007: Wrap createGroup in a transaction on the conversation connection and delete the stored photo on rollback; WC-QUEUE-003: Wrap in connection afterCommit
- **Compatibility constraints:** Events still dispatch after commit.
- **Deliverables:** code for the linked findings, tests, CHANGELOG entry
- **Tests:** The snapshot test on MariaDB; File-database test: a second connection writes between the job's first read and its delete; Injected failure leaves no rows and no file; failing cover insert; +5 more in findings.json
- **Benchmarks:** none
- **Acceptance:** delete_job_while_sending reports 0 failed deletes with 8 processes on both settings; Failure leaves no rows or files
- **Risk:** High. **Effort:** M×2, S×2, XS×4

## 19. Message Delivery & Synchronization

- **Objective:** Keep every open window consistent after send, delete and reconnect.
- **Findings:** WC-DB-009 (P3)
- **Files:** `src/Models/Conversation.php`; `src/Models/Scopes/WithoutRemovedMessages.php`
- **Depends on / prerequisites:** 32, 33, 14
- **Changes:** low-priority items listed above
- **Compatibility constraints:** none
- **Deliverables:** code for the linked findings, tests, CHANGELOG entry
- **Tests:** existing suite stays green
- **Benchmarks:** none
- **Acceptance:** linked findings closed with a test; suite, PHPStan and Pint pass
- **Risk:** Medium. **Effort:** M×1

## 20. Search Engine & Full-Text Search

- **Objective:** Bound and correct search on every supported engine.
- **Findings:** WC-COMPAT-006 (P2), WC-SEARCH-001 (P2), WC-PHP-006 (P3), WC-SEARCH-002 (P3), WC-SEARCH-003 (P4)
- **Files:** `src/Livewire/Chat/Group/Members/Banned.php`; `src/Livewire/Chat/Group/Members/Members.php`; `src/Livewire/Chat/Group/Members/PastMembers.php`; `src/Livewire/Chats/Chats.php`; `src/Livewire/New/Chat.php`; `src/Panel/Concerns/HasUsersSearch.php`; `src/Support/Like.php`
- **Depends on / prerequisites:** 32, 36
- **Changes:** WC-COMPAT-006: On pgsql use ILIKE on the column cast to text, or lower() on both sides; WC-SEARCH-001: Use whereHasMorph with the panel's participant types
- **Compatibility constraints:** searchUsersUsing() and searchable attributes stay.
- **Deliverables:** code for the linked findings, tests, CHANGELOG entry
- **Tests:** SearchCaseTest on PostgreSQL in CI; search parity tests
- **Benchmarks:** search profiles
- **Acceptance:** linked findings closed with a test; suite, PHPStan and Pint pass
- **Risk:** Medium. **Effort:** S×4, XS×1

## 21. File Uploads, Attachments & Media

- **Objective:** Keep files and records consistent; safer default visibility.
- **Findings:** WC-STORAGE-001 (P2), WC-STORAGE-003 (P2), WC-STORAGE-002 (P3)
- **Files:** `src/Jobs/DeleteConversationJob.php`; `src/Livewire/New/Group.php`; `src/Models/Attachment.php`; `src/Models/Conversation.php`; `src/Traits/InteractsWithWirechat.php`
- **Depends on / prerequisites:** 32, 18
- **Changes:** WC-STORAGE-001: Delete files in an afterCommit callback; WC-STORAGE-003: Fail unless store() is not false AND the file exists, as Group\Info::updatedPhoto does
- **Compatibility constraints:** Changing default visibility affects existing URLs.
- **Deliverables:** code for the linked findings, tests, CHANGELOG entry
- **Tests:** rollback keeps the file; disk returning false creates no cover row
- **Benchmarks:** upload memory
- **Acceptance:** linked findings closed with a test; suite, PHPStan and Pint pass
- **Risk:** Medium. **Effort:** S×1, XS×2

## 22. Authorization, Policies & Data Isolation

- **Objective:** Apply the intended access rules on every entry point.
- **Findings:** WC-ARCH-001 (P1), WC-ACL-001 (P2), WC-ACL-003 (P3), WC-ACL-002 (P4)
- **Files:** `routes/channels.php`; `routes/web.php`; `src/Http/Requests/ShowAttachmentRequest.php`; `src/Middleware/EnsureWirechatPanelAccess.php`; `src/Panel/Concerns/HasMiddleware.php`; `src/Support/Access.php`
- **Depends on / prerequisites:** 32
- **Changes:** WC-ARCH-001: Let panel middleware replace the default auth entry, or derive auth:<guards> from guards(), keeping 'auth' when nothing is configured; then verify components that call auth() on the same guard; WC-ACL-001: Document; offer a hook; remove the ineffective option
- **Compatibility constraints:** Hosts may rely on current middleware behaviour.
- **Deliverables:** code for the linked findings, tests, CHANGELOG entry
- **Tests:** panel page + Livewire update with a non-default guard; panel middleware behaviour on attachment route and channel; custom primary key subscription; channel auth test with custom key
- **Benchmarks:** none
- **Acceptance:** HTTP test: admin-guard-only user gets 200 on the admin panel; default-guard panels unchanged
- **Risk:** Medium. **Effort:** M×1, S×1, XS×2

## 23. Tailwind CSS 4

- **Objective:** Fix token and dark-mode defects.
- **Findings:** WC-CSS-001 (P3), WC-CSS-002 (P3)
- **Files:** `resources/css/app.scss`; `resources/views/livewire/chat/chat.blade.php`
- **Depends on / prerequisites:** none
- **Changes:** low-priority items listed above
- **Compatibility constraints:** Host theming variables stay.
- **Deliverables:** code for the linked findings, tests, CHANGELOG entry
- **Tests:** stylesheet assertion; browser check
- **Benchmarks:** CSS size
- **Acceptance:** linked findings closed with a test; suite, PHPStan and Pint pass
- **Risk:** Low. **Effort:** XS×2

## 24. Alpine.js

- **Objective:** Fix Alpine lifecycle errors and listener cleanup.
- **Findings:** WC-JS-002 (P2), WC-JS-004 (P3), WC-JS-005 (P3), WC-JS-006 (P3), WC-JS-007 (P4)
- **Files:** `resources/views/livewire/chats/chats.blade.php`; `resources/views/livewire/chats/partials/list.blade.php`; `resources/views/livewire/widgets/wire-chat.blade.php`; `src/WirechatServiceProvider.php`; `stubs/ServiceWorkerJsScript.stub`
- **Depends on / prerequisites:** 33
- **Changes:** WC-JS-002: Reproduce in a browser test, find which swapped tree is evaluated without scope, then fix
- **Compatibility constraints:** Browser event names stay.
- **Deliverables:** code for the linked findings, tests, CHANGELOG entry
- **Tests:** browser test asserting no pageerror during chat switching; browser test for quick close and reopen; browser test with webPushNotifications and no Echo; manual browser check; +1 more in findings.json
- **Benchmarks:** listener counts
- **Acceptance:** 50 consecutive chat switches produce no page error
- **Risk:** Medium. **Effort:** M×1, S×4

## 25. Blade Components

- **Objective:** Reduce rendered markup and layout coupling.
- **Findings:** WC-BLADE-001 (P3), WC-PERF-002 (P3), WC-PHP-005 (P3), WC-BLADE-002 (P4)
- **Files:** `resources/views/components/tooltip.blade.php`; `resources/views/layouts/app.blade.php`; `resources/views/livewire/chat/partials/body.blade.php`; `src/WirechatServiceProvider.php`
- **Depends on / prerequisites:** 33
- **Changes:** low-priority items listed above
- **Compatibility constraints:** Published view overrides.
- **Deliverables:** code for the linked findings, tests, CHANGELOG entry
- **Tests:** feature test of the layout with a custom entry; Byte budget test for one message; directive snapshot
- **Benchmarks:** HTML bytes per message
- **Acceptance:** linked findings closed with a test; suite, PHPStan and Pint pass
- **Risk:** Medium. **Effort:** M×2, XS×2

## 26. Vite & Asset Optimization

- **Objective:** Version published assets and remove dead files.
- **Findings:** WC-VITE-001 (P4)
- **Files:** `resources/views/livewire/chat/chat.blade.php`; `resources/views/livewire/chat/partials/footer.blade.php`
- **Depends on / prerequisites:** none
- **Changes:** low-priority items listed above
- **Compatibility constraints:** Asset paths stay.
- **Deliverables:** code for the linked findings, tests, CHANGELOG entry
- **Tests:** existing suite stays green
- **Benchmarks:** asset sizes
- **Acceptance:** linked findings closed with a test; suite, PHPStan and Pint pass
- **Risk:** Low. **Effort:** XS×1

## 27. JavaScript Performance & Memory Management

- **Objective:** Reduce per-message listeners, observers and nodes.
- **Findings:** WC-JS-003 (P2)
- **Files:** `resources/views/components/dropdown.blade.php`; `resources/views/livewire/chat/partials/body.blade.php`
- **Depends on / prerequisites:** 11, 24
- **Changes:** WC-JS-003: Render menus on demand and scope loading state once per message
- **Compatibility constraints:** none
- **Deliverables:** code for the linked findings, tests, CHANGELOG entry
- **Tests:** browser metric: listeners and observers per 10 messages
- **Benchmarks:** listeners and nodes per message
- **Acceptance:** Listener count grows by at most a few per message
- **Risk:** Medium. **Effort:** L×1

## 28. UI/UX & Unified Design System

- **Objective:** Keep one design system across states.
- **Findings:** WC-A11Y-005 (P3), WC-A11Y-004 (P4)
- **Files:** `resources/views/livewire/chat/partials/body.blade.php`
- **Depends on / prerequisites:** 33
- **Changes:** low-priority items listed above
- **Compatibility constraints:** Colour changes stay small (owner allows contrast fixes).
- **Deliverables:** code for the linked findings, tests, CHANGELOG entry
- **Tests:** browser check comparing bubble and descendant boxes
- **Benchmarks:** none
- **Acceptance:** linked findings closed with a test; suite, PHPStan and Pint pass
- **Risk:** Low. **Effort:** S×1, XS×1

## 29. Mobile-First & Responsive Design

- **Objective:** Fix narrow-screen overflow and touch targets.
- **Findings:** none; optional work only
- **Files:** to be scoped
- **Depends on / prerequisites:** 33
- **Changes:** none required by evidence
- **Compatibility constraints:** none
- **Deliverables:** a short assessment; change only with a measured reason
- **Tests:** existing suite stays green
- **Benchmarks:** none
- **Acceptance:** linked findings closed with a test; suite, PHPStan and Pint pass
- **Risk:** Low. **Effort:** not estimated

## 30. Accessibility & Keyboard Navigation

- **Objective:** Keyboard focus, announcements, landmarks, reduced motion.
- **Findings:** WC-A11Y-001 (P2), WC-A11Y-002 (P2), WC-A11Y-003 (P3)
- **Files:** `resources/css/app.scss`; `resources/views/components/button.blade.php`; `resources/views/layouts/app.blade.php`; `resources/views/livewire/chat/group/info.blade.php`; `resources/views/livewire/chat/partials/body.blade.php`; `resources/views/livewire/chats/chats.blade.php`; `resources/views/livewire/chats/partials/header.blade.php`; `resources/views/pages/chats.blade.php`
- **Depends on / prerequisites:** 33
- **Changes:** WC-A11Y-001: Add focus-visible:ring-2 focus-visible:ring-primary-500; WC-A11Y-002: Use a log region or a polite announcer that skips history loads
- **Compatibility constraints:** none
- **Deliverables:** code for the linked findings, tests, CHANGELOG entry
- **Tests:** browser check of computed focus style; DOM test for the announcer; axe browser check
- **Benchmarks:** axe scans
- **Acceptance:** Each control shows a ring on keyboard focus; A screen reader announces an incoming message once
- **Risk:** Low. **Effort:** M×1, S×2

## 31. Localization, Internationalization & RTL

- **Objective:** RTL and locale-aware dates.
- **Findings:** WC-I18N-001 (P3), WC-I18N-002 (P4), WC-I18N-003 (P4)
- **Files:** `lang/en/chat.php`; `resources/views/layouts/app.blade.php`; `resources/views/livewire/chat/group/links/show.blade.php`
- **Depends on / prerequisites:** none
- **Changes:** low-priority items listed above
- **Compatibility constraints:** Translation keys and namespaces stay.
- **Deliverables:** code for the linked findings, tests, CHANGELOG entry
- **Tests:** browser screenshot check; key parity test; component test with de locale
- **Benchmarks:** none
- **Acceptance:** linked findings closed with a test; suite, PHPStan and Pint pass
- **Risk:** Low. **Effort:** M×1, S×1, XS×1

## 32. Pest & Automated Testing

- **Objective:** Close the regression gaps before refactoring.
- **Findings:** WC-DB-010 (P2), WC-TEST-003 (P2)
- **Files:** `src/Console/Commands/DeleteExpiredMessage.php`; `stubs/add_participant_id_to_messages_table.stub`; `stubs/upgradeMorphColumns.stub`; `tests/Feature/Chat/MessageActionsTest.php`; `tests/JavaScript`; `tests/TestCase.php`
- **Depends on / prerequisites:** 36
- **Changes:** WC-DB-010: Set foreign_key_constraints in TestCase and fix what fails; WC-TEST-003: Add upgrade-stub tests with seeded old schema, a host install smoke test, and browser tests for the chat flow
- **Compatibility constraints:** Do not weaken existing assertions.
- **Deliverables:** code for the linked findings, tests, CHANGELOG entry
- **Tests:** existing suite stays green
- **Benchmarks:** none
- **Acceptance:** Suite green with foreign keys on
- **Risk:** Low. **Effort:** L×1, S×1

## 33. Browser & End-to-End Testing

- **Objective:** Automated browser coverage of scroll, reconnect, widget and multi-tab.
- **Findings:** WC-TEST-001 (P2), WC-TEST-004 (P2), WC-TEST-002 (P3)
- **Files:** `phpunit.xml`; `tests/Feature/MigrationsUuidTest.php`; `tests/Feature/MySqlConversationSnapshotTest.php`; `tests/Feature/PerformanceIndexMigrationTest.php`; `tests/Feature/Security/ConcurrentWritesTest.php`; `tests/Feature/Security/SecondPassTest.php`; `tests/TestCase.php`
- **Depends on / prerequisites:** 32
- **Changes:** WC-TEST-001: Read the connection from env with SQLite as default; reuse the schema per process for server databases; WC-TEST-004: Use the grammar's quoting, engine-specific lock assertions and simulation and foreign-key-safe drops
- **Compatibility constraints:** none
- **Deliverables:** code for the linked findings, tests, CHANGELOG entry
- **Tests:** existing suite stays green
- **Benchmarks:** none
- **Acceptance:** linked findings closed with a test; suite, PHPStan and Pint pass
- **Risk:** Low. **Effort:** M×2, S×1

## 34. Performance & Load Testing

- **Objective:** Byte and query budgets as tests; run larger profiles on an idle machine.
- **Findings:** none; optional work only
- **Files:** to be scoped
- **Depends on / prerequisites:** 32
- **Changes:** none required by evidence
- **Compatibility constraints:** none
- **Deliverables:** a short assessment; change only with a measured reason
- **Tests:** existing suite stays green
- **Benchmarks:** profiles in 29 including XL
- **Acceptance:** linked findings closed with a test; suite, PHPStan and Pint pass
- **Risk:** Low. **Effort:** not estimated

## 35. PHPStan, Larastan & Code Quality

- **Objective:** Raise analysis strictness gradually.
- **Findings:** none; optional work only
- **Files:** to be scoped
- **Depends on / prerequisites:** 36
- **Changes:** none required by evidence
- **Compatibility constraints:** No new baseline or wider exclusions.
- **Deliverables:** a short assessment; change only with a measured reason
- **Tests:** existing suite stays green
- **Benchmarks:** none
- **Acceptance:** linked findings closed with a test; suite, PHPStan and Pint pass
- **Risk:** Low. **Effort:** not estimated

## 36. GitHub Actions & CI/CD

- **Objective:** Run tests, analysis, format check and build on every push, with an engine matrix.
- **Findings:** WC-CI-001 (P2), WC-CI-002 (P3), WC-CI-003 (P3), WC-CI-004 (P3)
- **Files:** `composer.json`; `package.json`; `tests/JavaScript`
- **Depends on / prerequisites:** none
- **Changes:** WC-CI-001: Add a workflow with a PHP, dependency and database matrix
- **Compatibility constraints:** Matches the local scripts.
- **Deliverables:** code for the linked findings, tests, CHANGELOG entry
- **Tests:** n/a
- **Benchmarks:** none
- **Acceptance:** linked findings closed with a test; suite, PHPStan and Pint pass
- **Risk:** Low. **Effort:** M×1, XS×3

## 37. Production Deployment & Scalability

- **Objective:** Document workers, schedule, limits and storage for production (SQLite).
- **Findings:** none; optional work only
- **Files:** to be scoped
- **Depends on / prerequisites:** 17, 21
- **Changes:** none required by evidence
- **Compatibility constraints:** SQLite stays supported.
- **Deliverables:** a short assessment; change only with a measured reason
- **Tests:** existing suite stays green
- **Benchmarks:** concurrent writers
- **Acceptance:** linked findings closed with a test; suite, PHPStan and Pint pass
- **Risk:** Medium. **Effort:** not estimated

## 38. Logging, Monitoring & Observability

- **Objective:** Log delivery, queue and storage failures with context.
- **Findings:** WC-OBS-001 (P3)
- **Files:** `src/Events/MessageCreated.php`; `src/Livewire/Chat/Chat.php`; `src/Livewire/Chat/Group/Links/Send.php`; `src/Traits/InteractsWithWirechat.php`
- **Depends on / prerequisites:** none
- **Changes:** low-priority items listed above
- **Compatibility constraints:** No mandatory dependency; never log message bodies.
- **Deliverables:** code for the linked findings, tests, CHANGELOG entry
- **Tests:** existing suite stays green
- **Benchmarks:** none
- **Acceptance:** linked findings closed with a test; suite, PHPStan and Pint pass
- **Risk:** Low. **Effort:** S×1

## 39. Package Documentation & Developer Experience

- **Objective:** A working install and upgrade guide; current API lists.
- **Findings:** WC-COMPAT-005 (P2), WC-QUEUE-002 (P2), WC-DOC-003 (P3), WC-STORAGE-004 (P3), WC-DOC-002 (P4), WC-DOC-004 (P4)
- **Files:** `AGENTS.md`; `README.md`; `composer.json`; `config/wirechat.php`; `docs/COMPONENTS.md`; `src/Console/Commands/DeleteExpiredMessage.php`; `src/Console/Commands/InstallWirechat.php`; `src/Models/Attachment.php`; +1 more in findings.json
- **Depends on / prerequisites:** 04
- **Changes:** WC-COMPAT-005: Add an install and upgrade section; let wirechat:install print the remaining steps; WC-QUEUE-002: Document both
- **Compatibility constraints:** none
- **Deliverables:** code for the linked findings, tests, CHANGELOG entry
- **Tests:** docs check
- **Benchmarks:** none
- **Acceptance:** linked findings closed with a test; suite, PHPStan and Pint pass
- **Risk:** Low. **Effort:** S×3, XS×3

## 40. Final Repository Audit & Production Readiness

- **Objective:** Re-audit and compare with this baseline.
- **Findings:** none; optional work only
- **Files:** to be scoped
- **Depends on / prerequisites:** 02-39
- **Changes:** none required by evidence
- **Compatibility constraints:** none
- **Deliverables:** a short assessment; change only with a measured reason
- **Tests:** existing suite stays green
- **Benchmarks:** all of 29
- **Acceptance:** linked findings closed with a test; suite, PHPStan and Pint pass
- **Risk:** Low. **Effort:** not estimated
