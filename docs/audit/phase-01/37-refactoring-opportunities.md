# Refactoring opportunities (proposals only)

Per-candidate interfaces, ownership, compatibility, tests and rollback for extractions 1-7 are in [06-php-code-quality.md](06-php-code-quality.md). This page puts them in order with the candidates found by the Livewire, database, realtime and frontend reviews. Nothing here is implemented.

## Order

| # | Change | Why (finding) | Needs first | Public contract to keep | Rollback |
|--:|---|---|---|---|---|
| 1 | `MessageAnnouncer`: one announce path | WC-PHP-002 | parity test for both callers | `protected Chat` hooks as delegates | revert one commit |
| 2 | Invite-link recognizer, searchable-column resolver | WC-PHP-006 | URL table and query parity tests | `Message` methods, search callbacks | revert |
| 3 | Delete files after commit (one helper) | WC-STORAGE-001 | rollback test | storage config keys | revert |
| 4 | Batched notification chunks | WC-QUEUE-001, WC-RT-001 | query and payload-size tests | job, event and channel names | revert; queued old jobs must still unserialize |
| 5 | Flat ids in `Chat` state, grouping at render, capped window | WC-LW-001, -005, -007, -008 | ordering, midnight and scroll tests | action names, browser events | revert; published views may depend on current state shape |
| 6 | `SendMessage` action | WC-PHP-001 | nested rollback and file-failure tests | `sendMessageTo()`, model events | revert |
| 7 | Explicit `visibleTo($viewer)` scope beside the global scope | WC-ORM-001, WC-DB-002 | visibility matrix tests | the global scope stays as the default | revert |
| 8 | Split `Conversation` along lifecycle, read state, membership | WC-PHP-001 context, 07 | tests from 6 and 7 | every public method delegates | revert |
| 9 | On-demand message menus and reaction pickers; one list-level event listener | WC-JS-003, WC-JS-007 | browser checks | DOM events, published views | revert |
| 10 | Assets renderer out of the provider | WC-PHP-005 | snapshot test of both directives | provider statics called by compiled views | revert |

## Deliberately not proposed

- Repositories over Eloquent, generic service classes, interfaces without a second implementation.
- Splitting `Panel` (already one concern per trait) or `WirechatService`.
- Livewire islands before the window is bounded: they would reduce rendering, not state.

## Refactoring dependencies (proposed)

```mermaid
flowchart LR
  A1[1 MessageAnnouncer] --> A6[6 SendMessage action]
  A2[2 Recognizer and column resolver]
  A3[3 Delete files after commit] --> A6
  A4[4 Batched notifications]
  A5[5 Flat ids and capped window] --> A9[9 On-demand menus, one listener]
  A6 --> A7[7 visibleTo scope] --> A8[8 Split Conversation]
  A10[10 Assets renderer]
```
