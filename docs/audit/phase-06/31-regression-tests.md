# 31 · Regression tests and acceptance coverage

The default Pest configuration includes Unit, Feature and Application. These additions live in the regular [database suite](../../../tests/Feature/Database). The timing scripts are explicit file-path runs.

| New test | Regression protected |
| --- | --- |
| [EloquentStrictModeTest](../../../tests/Feature/Database/EloquentStrictModeTest.php) | All strictness flags, partial columns, override, initial and restored render. |
| [GroupMembershipTest](../../../tests/Feature/Database/GroupMembershipTest.php) | Policy inverse and projection, active ID hydration and a second model type with an overlapping account ID. |
| [GroupSelectionTest](../../../tests/Feature/Database/GroupSelectionTest.php) | Batched privacy and membership preflight, capacity and former-member rejoin. |
| [HistoryWindowTest](../../../tests/Feature/Database/HistoryWindowTest.php) | Ties, directional flags, jumps, empty history, overlapping reply graphs, send and reaction authors. |
| [InvitationQueryTest](../../../tests/Feature/Database/InvitationQueryTest.php) | Distinct, absent, modified and alternate-class targets with panel isolation. |
| [JobQueryTest](../../../tests/Feature/Database/JobQueryTest.php) | Expiration chunks, storage hooks, cover removal and authorization-aware notification batches. |
| [ListPreviewsTest](../../../tests/Feature/Database/ListPreviewsTest.php) | Actor identity, complete private data, imported messages and overridden relations. |
| [ListQueryTest](../../../tests/Feature/Database/ListQueryTest.php) | Cursors, movement, modifier projections, joins, schema lookup and literal search. |
| [NotificationQueryTest](../../../tests/Feature/Database/NotificationQueryTest.php) | Fresh pending recipient lookup and grouped sender or recipient badge. |
| [QueryBudgetTest](../../../tests/Feature/Database/QueryBudgetTest.php) | 48 upper-bound scenarios plus count and existence on 50 conversations. |
| [QueryProbeTest](../../../tests/Feature/Database/QueryProbeTest.php) | Binding equality, redaction, listener count, nested measurement rejection and exception cleanup. |
| [UnreadWindowTest](../../../tests/Feature/Database/UnreadWindowTest.php) | Partial or historical relations, timestamps, stale reader, count overrides and existence. |

MessageActionsUuidTest now checks both matching SQLite actions and a numeric neighbor on dismissal. The server test drives the same decision using the real engine types. Existing tests for visibility, last message, unread agreement, lookup indexes, search remounts, uploads, group permissions, requests, invitation scopes, panels and guards remain in the suite. There was no weakening of the existing query-plan assertions.

LocaleTest exercises the 26 options and selection persistence. TranslationTest verifies language keys and placeholders, including plural forms, and PublishCommandsTest and PackageBoundaryTest verify which catalogs ship. The separate browser checks cover login, registration, settings and a no-script fallback with local Testbench HTML and compiled styles.

The first run of the new tests exposed partial reader counts, strict access to an absent aggregate, repeated invitation lookups, cursor and reply hydration work, a former-member pagination omission and an unsafe UUID action comparison. The guide links to the data so regressions are reviewed against both record identity and work performed.

[Phase 06 contents](README.md)
