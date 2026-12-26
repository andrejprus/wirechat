# 30. Scalability

Baseline `b7e36f4`, SQLite. Classes come from deterministic counters (log-log slope 100 to 1,000 loaded items), query plans and controlled timings; never from single timings on the loaded machine. Data: [29-performance-baseline.md](29-performance-baseline.md), [09-database-performance.md](09-database-performance.md).

Classes: constant, logarithmic, linear, superlinear, unknown. **Measured** = observed over the stated range. **Theoretical** = from code or plan, or extrapolated.

## Measured

| Quantity | Grows with | Class | Evidence (range) | Finding |
|---|---|---|---|---|
| `Chat` response, elements, peak memory, models | loaded messages | linear (slopes 0.91-0.99) | 10-1,000: 0.18-12.3 MB, 381-28,839 elements | WC-LW-008 |
| `Chat` queries | loaded days | linear (14 + days) | 1-63 days | WC-LW-007 |
| `Chat` snapshot, request | loaded messages | linear with a fixed part (about 11 bytes a message; day groups add more) | 1.6-13 KB | - |
| One incoming message, `Chat` | loaded messages | linear: whole window re-rendered | 188 KB-12.3 MB | WC-LW-008 |
| Scrolling back with `loadOlder`, total bytes | messages reached | superlinear (quadratic sum of linear steps) | 20-250: 0.5-41 MB | WC-LW-008 |
| `Chats` queries | loaded conversations | constant (10) | 10-1,000 | strength |
| `Chats` response, elements, models, memory | loaded conversations | linear (0.97-1.0) | 0.07-5.2 MB | WC-LW-014 |
| Chat-list id query time | conversations of all users | linear, about 1.7 µs each without statistics, 0.45 µs analyzed (two sizes) | 100 and 10,000 | WC-PERF-001 |
| Chat list and chat open SQL time | history of a listed or opened chat | increases (measured); linear by query shape (theoretical) | 19-100,090 messages. MEDIUM to LARGE: history x10, list 638 -> 1,247 ms (total conversations also x10), open 263 -> 715 ms | WC-DB-002 |
| Same, without statistics | history times `actions` rows of the type | superlinear (product) | `09`, `metrics/database.json` | WC-DB-001 |
| Small chat open, send in the longest chat: queries | total messages | constant | 100-1,000,000 | strength |
| Small chat open, send in the longest chat: SQL time | total messages | unknown (open 2-8 ms, send 7-65 ms; noise is of the same size) | 100-1,000,000 | - |
| Notification job queries | group members | linear | 1-500 (`09`) | WC-QUEUE-001, WC-LW-010 |

## Theoretical or extrapolated

| Quantity | Class | Basis |
|---|---|---|
| Chat-list id query at 100,000 conversations | about 170 ms without statistics, 50 ms analyzed, per list load | extrapolated from the two points above; NOT_TESTED |
| Scroll back to 1,000 messages | about 992 MB uncompressed in total with reactions, actions and emoji picker on (about 19.5 KB per message); about 620 MB with them off (12.3 KB) | first: measured in the browser ([43](43-browser-performance.md)); second: extrapolated from 250 |
| Message page deep in history | linear in rows newer than the cursor | plan has no `created_at` range (`09`); not timed |
| Total unread | linear in the user's message history | correlated subquery over history (`09`); the profile numbers are too noisy to confirm |
| Browser morph and paint time | grows with elements: longest task 153 ms at 100 messages, 2.4 s at 1,000 | MEASURED, noisy ([43](43-browser-performance.md)) |
| Writer contention (SQLite) | no lost writes or duplicates at 2-8 processes; conversation deletion fails (WC-CONC-001) | MEASURED ([41](41-concurrency-sqlite.md)) |
| MySQL, PostgreSQL | unknown | NOT_TESTED |

No measured quantity is logarithmic; index lookups by key are expected to be, but none was isolated.

## Limits to expect first (from the measurements)

1. A long-open chat: payload per event is 1.3 MB at 100 loaded messages and 12 MB at 1,000 (uncompressed); nothing trims the window.
2. A long history: chat list and chat open spent 0.7-1.5 s in SQL at 100,000 messages in one chat (loaded machine).
3. A large `actions` table without `ANALYZE` (WC-DB-001, the most severe in `09`).
4. Large groups: notification fan-out in the worker.
5. A large installation: the chat-list id query, which is small in absolute terms up to about 10,000 conversations.

## Recommendations (not implemented)

- Phase 07: `actions (actionable_id, actionable_type, type)` (WC-DB-001).
- Phase 06: drive the chat list from the user's `participants` rows (WC-PERF-001); bounded "latest visible message" (WC-DB-002).
- Phases 08-11: bounded window and list, or islands, so an event costs the change, not the window.
- Phase 34: rerun BENCH-006 and BENCH-001 before and after each, on an idle machine.
