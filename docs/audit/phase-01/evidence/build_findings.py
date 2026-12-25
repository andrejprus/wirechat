"""Audit evidence (Phase 01): writes fragments/C-findings.json.  python3 -I build_findings.py <phase-01 dir>"""
import json
import pathlib
import sys

SHA = 'b7e36f471ae90a238f90cfc2d9514b4a860e9d72'
findings = []


def f(id, title, category, priority, confidence, status, files, evidence, current, expected, recommendation, effort, phase,
      cls=None, method=None, cause=None, repro=(), user='', perf='', maint='', compat='', alts=(), accept=(), tests=()):
    findings.append({
        'id': id, 'title': title, 'category': category, 'priority': priority, 'confidence': confidence,
        'verification_status': status, 'commit': SHA,
        'files': [{'path': p, 'lines': l} for p, l in files], 'class': cls, 'method': method,
        'evidence': list(evidence), 'reproduction_steps': list(repro), 'root_cause': cause,
        'current_behavior': current, 'expected_behavior': expected, 'user_impact': user, 'performance_impact': perf,
        'maintenance_impact': maint, 'compatibility_impact': compat, 'recommendation': recommendation,
        'alternatives': list(alts), 'effort': effort, 'dependencies': [], 'suggested_phase': phase,
        'acceptance_criteria': list(accept), 'regression_tests': list(tests),
    })


SCOPE = 'src/Models/Scopes/WithoutRemovedMessages.php'
CHAT = 'src/Livewire/Chat/Chat.php'
CONV = 'src/Models/Conversation.php'
MIG = 'database/migrations/'

f('WC-DB-001', 'On SQLite without ANALYZE, message and participant queries use the actions(type) index, so cost grows with history times all actions',
  'performance/indexes', 'P1', 'CONFIRMED', 'MEASURED',
  [(MIG + '2024_11_01_000006_create_wirechat_actions_table.php', '36-44'), (SCOPE, '41-80'), ('src/Models/Scopes/WithoutRemovedActionScope.php', '21-25')],
  ['metrics/database.json scale: 1000 messages + 10000 unrelated delete actions: chat list 8143 ms SQL, chat open 6296 ms; after ANALYZE 5 ms / 15 ms; with (actionable_id, actionable_type, type) 5 ms / 17 ms',
   'EXPLAIN QUERY PLAN: every correlated actions subquery uses wirechat_actions_type_index (type=?)'],
  'Every candidate row scans all actions of one type across the whole database.',
  'The subquery searches by the target row.',
  'Add an index on actions (actionable_id, actionable_type, type) in a new additive migration; SQLite picks it even with the existing indexes. Until then operators can run ANALYZE or PRAGMA optimize.',
  'S', '07', cls='Wirechat\\Wirechat\\Models\\Scopes\\WithoutRemovedMessages', method='apply',
  cause='No index covers (target, type); without sqlite_stat1 the planner prefers the single-column equality on type.',
  repro=['Run evidence/ScaleTest.php'], user='Chat list and chat become seconds slow as users delete messages or members are removed.',
  perf='Product of messages examined and actions of the type.', compat='Additive index only.', alts=['ship ANALYZE/PRAGMA optimize guidance', 'drop actions_type_index'],
  accept=['EXPLAIN shows the composite index for delete and removed-by-admin subqueries without ANALYZE'],
  tests=['Plan assertion in tests/Feature/PerformanceIndexMigrationTest.php'])

f('WC-DB-002', 'Chat open and chat list evaluate message visibility over the whole history (unused count, latestOfMany)',
  'performance/queries', 'P1', 'CONFIRMED', 'MEASURED',
  [(CHAT, '1658'), (CHAT, '1893'), (CONV, '403-406'), (SCOPE, '28-103')],
  ['metrics/database.json scale: 10000 messages, no actions: chat open 186 ms SQL (message count is the slowest statement), chat list 309 ms (latestOfMany)',
   'Chat::$totalMessageCount is assigned at two places and read nowhere in src or resources (grep); docs/PERFORMANCE_REPORT.md records it as one query without its cost'],
  'count(*) with all visibility subqueries on every open; MAX(id) group-by with the same filters over every message of the listed conversations.',
  'Cost of opening depends on the page size, not on history.',
  'Stop counting on mount (keep the public property, lazy or null); replace latestOfMany with a per-conversation ordered limit-1 lookup over the (conversation_id, created_at, id) index; add created_at range bounds to keyset conditions.',
  'M', '06', cls='Wirechat\\Wirechat\\Livewire\\Chat\\Chat', method='initializeConversation',
  user='Long-running chats open slower.', perf='Linear in history.', compat='totalMessageCount is public: published views or subclasses may read it.',
  repro=['Run evidence/ScaleTest.php'], accept=['SQL time of chat open is flat from 100 to 10000 messages'], tests=['Query-shape test: no unbounded count on mount'])

f('WC-DB-003', 'No index on messages.participant_id and message_reactions.participant_id: deleting a participant scans both tables',
  'performance/indexes', 'P2', 'CONFIRMED', 'MEASURED',
  [(MIG + '2024_11_01_000004_create_wirechat_messages_table.php', '26'), (MIG + '2026_12_25_000001_create_wirechat_message_reactions_table.php', '18-25')],
  ['EXPLAIN of delete from participants: SCAN wirechat_messages, SCAN wirechat_message_reactions',
   'evidence/IndexChoiceTest.php: 200000 messages, 107 ms per participant row without, 0.15 ms with the index'],
  'Each cascade check reads the whole table while holding the write lock.', 'Indexed foreign keys.',
  'Add both indexes in an additive migration.', 'XS', '07', perf='Participants times table size on conversation deletion.',
  compat='Additive.', accept=['Plan shows SEARCH on both tables'])

f('WC-DB-004', 'DeleteExpiredMessagesJob loads every candidate message of every disappearing conversation and deletes row by row outside a transaction',
  'performance/jobs', 'P2', 'CONFIRMED', 'MEASURED',
  [('src/Jobs/DeleteExpiredMessagesJob.php', '49-92')],
  ['metrics/database.json job.deleteExpired: 397 queries, 245 row writes, 120 lazy loads of Message.attachment for 120 messages; see growth',
   'no age condition in SQL; get() without chunking'],
  'Memory and time are unbounded; young messages are hydrated and skipped in PHP; under Model::preventLazyLoading the lazy attachment load raises.',
  'Select only expired rows, in chunks, with attachments eager loaded.',
  'Filter by created_at <= now - duration in SQL, chunkById, eager load attachment, bound each batch in a transaction.', 'M', '17',
  cls='Wirechat\\Wirechat\\Jobs\\DeleteExpiredMessagesJob', method='handle',
  perf='About 3 queries per deleted message plus all hydrated candidates.', accept=['Memory bounded by chunk size', 'No lazy load with strict models'],
  tests=['Job test with Model::preventLazyLoading'])

f('WC-DB-005', 'Participant notification costs several queries per recipient', 'performance/jobs', 'P2', 'CONFIRMED', 'MEASURED',
  [('src/Jobs/NotifyParticipants.php', '102-128'), ('src/Events/NotifyParticipant.php', '76-189')],
  ['metrics/database.json job.notifyParticipants and growth: 96 queries for 11 recipients; see growth table for 500'],
  'Per recipient: conversation, user, membership exists, settings and payload queries.', 'Data shared by all recipients is loaded once per chunk.',
  'Eager load participantable and settings per chunk (WirechatSettingsManager::forMany exists) and reuse the loaded conversation.', 'M', '17',
  cls='Wirechat\\Wirechat\\Jobs\\NotifyParticipants', method='handle', perf='Linear in group size for every message.',
  compat='Event payload and canNotify() semantics must stay.', accept=['Query count grows per chunk, not per recipient'])

f('WC-DB-006', 'Group writes cost 12 to 20 queries and one or more transactions per member or join request', 'performance/queries', 'P3', 'CONFIRMED', 'MEASURED',
  [('src/Livewire/Chat/Group/Join/Requests.php', '112-160'), ('src/Livewire/Chat/Group/Members/AddMembers.php', '187-200'), (CONV, '209-327')],
  ['create.group 70 queries for 5 members; members.add5 87; joinRequests.approveAll 205 queries and 40 transactions for 10 requests; see growth'],
  'Each member repeats conversation, membership, count and join-request lookups.', 'Shared checks once per batch.',
  'Batch-aware add path that locks once; keep per-member authorization.', 'M', '18', perf='Holds SQLite write transactions repeatedly during bulk actions.')

f('WC-DB-007', 'createGroup() is not atomic when called through the model API', 'consistency/transactions', 'P2', 'CONFIRMED', 'MEASURED',
  [('src/Traits/InteractsWithWirechat.php', '440-490'), ('src/Livewire/New/Group.php', '213')],
  ['evidence/ConsistencyProbesTest.php create_group_not_atomic: injected failure on participant insert left 1 conversation, 1 group, 0 participants'],
  'Conversation, group, cover and owner are separate commits; only New\\Group wraps the call.', 'All or nothing, including the stored photo.',
  'Wrap createGroup in a transaction on the conversation connection and delete the stored photo on rollback.', 'S', '18',
  cls='Wirechat\\Wirechat\\Traits\\InteractsWithWirechat', method='createGroup', user='Orphan groups nobody can open.',
  tests=['Injected failure leaves no rows and no file'])

f('WC-DB-008', 'Deleting a conversation leaves actions rows of its messages and participants', 'consistency/data', 'P3', 'CONFIRMED', 'MEASURED',
  [(CONV, '110-128')],
  ['evidence/ConsistencyProbesTest.php orphans_after_delete: all other tables 0, actions 2 (delete, removed-by-admin), foreign keys on'],
  'Messages and participants are removed by query, so model hooks that delete their actions never run.', 'No rows that point at deleted records.',
  'Delete actions by subquery before the messages and participants; offer a cleanup for existing rows.', 'S', '18',
  cls='Wirechat\\Wirechat\\Models\\Conversation', method='booted', perf='Feeds WC-DB-001: orphan rows are scanned for ever.')

f('WC-DB-009', 'Second-precision timestamps: a message in the same second as read or clear is treated as before it', 'consistency/data', 'P3', 'CONFIRMED', 'MEASURED',
  [(CONV, '1037-1060'), (SCOPE, '95-96')],
  ['probes same_second_unread: unread 0, total 0 although the message came 800 ms after markAsRead', 'probes same_second_clear: newer message hidden'],
  'Strict > on whole-second datetime columns.', 'Ordering against the message id or sub-second precision.',
  'Store a last-read message id (additive column) or use datetime with microseconds in a major version.', 'M', '19',
  user='Rarely a message is not flagged unread, or is hidden after a clear.', compat='Schema change.')

f('WC-DB-010', 'The test suite runs with SQLite foreign keys off, so cascades and constraint errors are mostly untested', 'testing', 'P2', 'CONFIRMED', 'MEASURED',
  [('tests/TestCase.php', '47-51'), ('tests/Feature/Chat/MessageActionsTest.php', '365')],
  ['probes suite_foreign_keys: a connection configured like TestCase reports PRAGMA foreign_keys = 0; only MessageActions tests turn it on'],
  'Production apps (Laravel default DB_FOREIGN_KEYS=true) enforce constraints the suite does not.', 'The suite enforces foreign keys.',
  'Set foreign_key_constraints in TestCase and fix what fails.', 'S', '32', maint='Cascade-dependent bugs can pass CI.',
  accept=['Suite green with foreign keys on'])

f('WC-DB-011', 'NotifyParticipants pages by offset over a non-unique, changing sort column', 'consistency/jobs', 'P3', 'MEDIUM', 'STATIC_ANALYSIS_ONLY',
  [('src/Jobs/NotifyParticipants.php', '102-128')], ["latest('last_active_at')->chunk(50); last_active_at is written on every chat open"],
  'A participant moving between pages during the job can be skipped or read twice; repeats are only tracked on retries.', 'Stable paging.',
  'Collect ids first or use lazyById with priority handled separately.', 'S', '17')

f('WC-DB-012', 'clearFor() hides nothing newer than a still-set conversation_deleted_at', 'consistency/data', 'P3', 'CONFIRMED', 'MEASURED',
  [(SCOPE, '88-97'), (CONV, '1264-1272'), (CHAT, '1707-1727')],
  ['probes clear_after_delete: message stays visible and unread after clearFor', 'probes clear_after_delete_then_reopen: opening the chat resets the marker and the view is empty'],
  'Visibility is created_at > cleared_at OR created_at > deleted_at.', 'The later of the two timestamps wins.',
  'Compare against both (AND of the non-null markers) or clear conversation_deleted_at in clearFor.', 'S', '13',
  cls='Wirechat\\Wirechat\\Models\\Conversation', method='clearFor', user='Stale preview and unread count until the chat is opened; API callers see messages they cleared.')

f('WC-DB-013', 'Polymorphic id columns are unsigned integers: UUID/ULID user models work only by SQLite affinity', 'compatibility/schema', 'P2', 'HIGH', 'STATIC_ANALYSIS_ONLY',
  [(MIG + '2024_11_01_000003_create_wirechat_participants_table.php', '30-31'), ('src/Console/Commands/UpgradeMorphColumns.php', '49-60'), ('docs/LARAVEL_UPGRADE_PLAN.md', '188')],
  ['schema dump: participantable_id, actor_id, sender_id, recipient_id are INTEGER in both key modes', 'upgrade command covers actions and attachments only and fails on SQLite'],
  'No supported way to use string-keyed users on MySQL/PostgreSQL.', 'A documented key-type option covering every morph column.',
  'Add a configurable morph key type for new installs and a full upgrade path; state the limit in the README until then.', 'L', '03',
  compat='Schema change; existing installs need a migration.')

f('WC-DB-014', 'Some lists are unbounded', 'performance/queries', 'P3', 'CONFIRMED', 'MEASURED',
  [('src/Livewire/Chat/Group/Members/Banned.php', '106-135'), ('src/Livewire/Chats/Requests.php', '115-150'), ('src/Livewire/Chats/Chats.php', '226-300')],
  ['growth banned.open hydrates models linearly (9 at 1, 405 at 100 bans); message request tabs use get()', 'growth chats.loadAll: 2.4 MB of HTML with 500 chats loaded'],
  'Banned members and message requests load everything; the chat list re-renders all loaded pages.', 'Paginated or capped.',
  'Paginate banned members and requests; consider virtualising the chat list.', 'M', '06')

f('WC-DB-015', 'Redundant or never-planned indexes and unused deleted_at columns', 'schema/maintenance', 'P4', 'MEDIUM', 'MEASURED',
  [(MIG + '2024_11_01_000003_create_wirechat_participants_table.php', '36-46'), (MIG + '2026_05_13_000001_create_wirechat_settings_table.php', '40-47')],
  ['index inventory in 09-database-performance.md', 'messages(conversation_id), join_requests(joinable) and settings morph index duplicate a longer index'],
  'Extra write cost and schema noise.', 'Only useful indexes.', 'Review with production-like data before dropping anything.', 'S', '07',
  compat='Hosts may depend on index or column names.')

f('WC-ORM-001', 'Message visibility is an auth()-dependent global scope with about a dozen correlated subqueries', 'architecture/eloquent', 'P2', 'CONFIRMED', 'MEASURED',
  [(SCOPE, '28-103'), ('src/Models/Message.php', '179')],
  ['metrics/database.json query_plans: unread and latest-message statements', 'the scope returns early when nobody is authenticated'],
  'The same query returns different rows in requests and in jobs; every Message query pays the filters.', 'Visibility applied explicitly for a viewer.',
  'Extract a visibleTo($viewer) scope with a flatter SQL form (join on the viewer participant); keep the global scope as compatibility default.', 'L', '06',
  cls='Wirechat\\Wirechat\\Models\\Scopes\\WithoutRemovedMessages', method='apply', compat='Host code relies on the implicit filter.')

f('WC-ORM-002', 'Delete hooks call ->exists() on a related model, which asks whether any row exists', 'eloquent/correctness', 'P3', 'CONFIRMED', 'MEASURED',
  [('src/Models/Message.php', '202-207'), ('src/Models/Group.php', '119-121')],
  ['job.deleteExpired and delete workflows run select exists(select * from "wirechat_attachments")'],
  'One pointless query per deletion; the condition does not test what it reads as.', 'A null check.', 'Use if ($message->attachment) and if ($group->cover).', 'XS', '06')

f('WC-ORM-003', 'Overriding a model changes its morph class, and no morph map keeps old rows attached', 'eloquent/extensibility', 'P3', 'MEDIUM', 'STATIC_ANALYSIS_ONLY',
  [('src/Services/WirechatService.php', '302-360')], ['no morphMap or getMorphClass override in src'],
  'After an existing install switches to a subclass, attachments and actions stored under the base class name no longer match.',
  'Stable morph aliases or a documented host requirement.', 'Document that hosts must register a morph map (or add one without changing stored values).', 'S', '03',
  compat='Adding a morph map in the package would itself change stored type values.')

f('WC-SEARCH-001', 'Every chat-list search reads all distinct participant types of the whole table', 'performance/search', 'P2', 'CONFIRMED', 'MEASURED',
  [('src/Livewire/Chats/Chats.php', '398-447')],
  ['probes search_shapes: select distinct "participantable_type" from "wirechat_participants" with no condition; plan is a full covering-index scan'],
  "whereHas on the morphTo 'participantable' discovers types on each search.", 'Types come from configuration or the user\'s conversations.',
  "Use whereHasMorph with the panel's participant types.", 'S', '20', cls='Wirechat\\Wirechat\\Livewire\\Chats\\Chats', method='applySearchConditions',
  perf='Linear in total participants per keystroke search.', compat='Multiple participant model types must still be found.')

f('WC-SEARCH-002', 'Default user search limits to 20 unordered rows before permission filtering', 'search/correctness', 'P3', 'HIGH', 'STATIC_ANALYSIS_ONLY',
  [('src/Panel/Concerns/HasUsersSearch.php', '54-63'), ('src/Livewire/New/Chat.php', '85-92')], ['limit(20)->get() then filter(canSendMessageTo)'],
  'Allowed users beyond the first 20 matches never appear; order is engine-defined.', 'Stable order and filtering before the limit, or paging.',
  'Order by the first searchable attribute and over-fetch or page.', 'S', '20')

f('WC-SEARCH-003', 'Default user search does not check that searchable attributes are columns', 'search/robustness', 'P4', 'LOW', 'STATIC_ANALYSIS_ONLY',
  [('src/Panel/Concerns/HasUsersSearch.php', '56-60'), ('src/Livewire/Chats/Chats.php', '449-454')], ['chat list and member searches call columnExists; searchUsers does not'],
  'An accessor name in searchableAttributes behaves differently between searches.', 'Same rule everywhere.', 'Share the column check.', 'XS', '20')

path = pathlib.Path(sys.argv[1]) / 'fragments/C-findings.json'
path.write_text(json.dumps(findings, indent=1) + '\n')
print(len(findings))
