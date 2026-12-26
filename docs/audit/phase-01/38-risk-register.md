# Risk register

Every P1, plus P2 findings that risk data, delivery or host compatibility. Likelihood is a judgement, not a measurement.

| Finding | Priority | Risk if left | Compatibility risk of fixing |
|---|---|---|---|
| WC-ARCH-001 | P1 | Multi-guard hosts cannot open the chat without also being logged in on the default guard | Documented multi-auth feature does not work for HTTP pages; existing tests cover components and attachment requests, not page routes |
| WC-ARCH-013 | P1 | A retention/privacy setting has no effect | registering is additive; the first run on an existing install deletes the whole backlog, so note it in the release |
| WC-COMPAT-001 | P1 | The documented name silently delivers code without the changes of this tree. | Breaking platform floor under an existing package name. |
| WC-DB-001 | P1 | Chat list and chat become seconds slow as users delete messages or members are removed. | Additive index only. |
| WC-DB-002 | P1 | Long-running chats open slower. | totalMessageCount is public: published views or subclasses may read it. |
| WC-LW-001 | P1 | Wrong order, duplicated bubbles with duplicate wire:key, lost scroll history when two people write at once | not assessed |
| WC-LW-003 | P1 | Moderated content stays visible to its author; stale copies in other tabs | not assessed |
| WC-LW-008 | P1 | Chats become progressively slower with history read | not assessed |
| WC-QUEUE-001 | P1 | Slow delivery in large groups; risk against the 60 s timeout and freshness window (threshold not measured). | not assessed |
| WC-RT-001 | P1 | Recipients get no chat-list update or notification for such messages. From code (not executed): the first rejected publish throws, the job retries and fails. | Payload shape is public to host listeners. |
| WC-ACL-001 | P2 | A host restriction expressed only as middleware does not cover files and subscriptions. | not assessed |
| WC-ARCH-002 | P2 | Hosts with a panel attribute get a fatal error or silent data loss on assignment | Changing the property is itself a small API change |
| WC-ARCH-007 | P2 | Wrong theme or panel options on pages without panel middleware under Octane | not assessed |
| WC-COMPAT-005 | P2 | First install fails with errors that do not name the missing step. | not assessed |
| WC-COMPAT-006 | P2 | Users do not find chats or members typed in another case; a host with a non-text searchable attribute gets a server error. | CHANGELOG states PostgreSQL searches as before. |
| WC-COMPAT-007 | P2 | A host that calls createConversationWith() inside its own transaction can get an error under concurrency. | not assessed |
| WC-CONC-001 | P2 | A deleted group can remain stored if every try collides with other writes; the acting user no longer sees it (deleteFor runs first). | None expected. |
| WC-DB-003 | P2 | No index on messages.participant_id and message_reactions.participant_id: deleting a participant scans both tables | Additive. |
| WC-DB-004 | P2 | DeleteExpiredMessagesJob loads every candidate message of every disappearing conversation and deletes row by row outside a transaction | not assessed |
| WC-DB-007 | P2 | Orphan groups nobody can open. | not assessed |
| WC-DB-010 | P2 | The test suite runs with SQLite foreign keys off, so cascades and constraint errors are mostly untested | not assessed |
| WC-DB-013 | P2 | Polymorphic id columns are unsigned integers: UUID/ULID user models work only by SQLite affinity | Schema change; existing installs need a migration. |
| WC-LW-002 | P2 | Next append takes the reload path and drops loaded history; a spurious loadNewer request | not assessed |
| WC-LW-004 | P2 | The unread badge disappears for messages never seen | not assessed |
| WC-LW-005 | P2 | Deleted messages linger; wrong order and follow-on cursor errors in chats left open overnight | not assessed |
| WC-LW-007 | P2 | Slower actions in long, sparse chats | not assessed |
| WC-LW-009 | P2 | Missed messages appear only after a scroll or new event | not assessed |
| WC-LW-013 | P2 | Extra load per received message | not assessed |
| WC-LW-014 | P2 | Active users with many chats get slow updates | not assessed |
| WC-LW-016 | P2 | Inconsistent behaviour and costly changes | Protected methods of Chat may be overridden by users |
| WC-QUEUE-002 | P2 | Messages not delivered live; disappearing messages never removed. | not assessed |
| WC-QUEUE-003 | P2 | Jobs may run before the row is visible or for a message that never existed. | not assessed |
| WC-RT-003 | P2 | Hosts that disable broadcasting still queue jobs and call the broadcaster. | Changing behaviour affects panel API users. |
| WC-RT-004 | P2 | Error shown after success; dismiss and request creation share the pattern (static). | not assessed |
| WC-STORAGE-001 | P2 | Broken attachments after a failed deletion (a successful retry removes the rows too). | not assessed |
| WC-STORAGE-003 | P2 | Broken group photo and a bogus row. | not assessed |

## Process risks seen during the audit

- The working tree and `HEAD` were changed by other sessions while the audit ran. All line numbers refer to the baseline commit; re-check a finding against `HEAD` before fixing it.
- Some audit files were staged or committed by those sessions in intermediate states.
- No CI: nothing re-runs the checks on a commit (WC-CI-001).
