# 42. Upgrade from v0.6.0 and rollback

Tree `b7e36f4`, from the published `wirechat/wirechat` v0.6.0 (`3d85a450`), SQLite file. The old release seeded the data with its own code (38 messages, 7 conversations, 10 tables with rows); its published migrations and config file stayed in place. Data: `metrics/upgrade.json`. Script: `evidence/upgrade-run.php`.

## Path followed

`vendor:publish --tag=wirechat-migrations` (without `--force`), then `migrate` (`CHANGELOG.md`, "Upgrade step"). The `participant_id` stub belongs to the 0.4 upgrade and does not apply to 0.6.0.

## Facts

VERIFIED_WITH_LIMITATIONS.

| Check | Result |
| --- | --- |
| Migrations that ran | only `2026_12_25_000001` and `2026_12_25_000002`; no duplicate of the 10 published files |
| Rows of the old tables | byte-identical before and after |
| Added | `wirechat_message_reactions`, its unique index, 4 indexes |
| Chat list visibility and unread counts, 8 users | unchanged |
| Message reads | 36 of 38 identical; 2 differ, below |
| Chat list, private and group chat, both info dialogs, send, delete message, delete group | ok after migrating |
| Same with views published by v0.6.0 (old chat view confirmed in use) | ok |
| New code **before** migrating, `messageReactions()` off (default) | ok |
| New code **before** migrating, `messageReactions()` on | opening a chat and sending fail: no table `wirechat_message_reactions`. The CHANGELOG asks to migrate before enabling |

The two differences:

- A message whose encryption `meta` the host had overwritten is shown as its `wcenc:v1:` envelope (v0.6.0 decrypted it). Intended and documented, with the repair, in `CHANGELOG.md`.
- A message whose `meta` is a bare number threw `TypeError` in v0.6.0 and reads normally now. Documented as fixed.

`wirechat:upgrade-morph-columns` on this schema: `--dry-run` exits 0; the real run exits 1 on SQLite ("in-place ALTER not supported") and changes no data, as the CHANGELOG says. It is not a step of this upgrade.

## Rollback

| Check | Result |
| --- | --- |
| `migrate:rollback --step=2` after adding 5 messages and 5 reactions | removes the reactions table (its 5 rows are lost) and the 4 indexes; every other table identical; no foreign key violation |
| v0.6.0 reads the rolled back database | new messages included, visibility and unread unchanged; only the two differences above, reversed |
| Migrate again | the same two migrations run |
| `2026_12_25_000003` (from `b93676d`, after the audited commit): migrate, then roll back | adds and removes 3 indexes; data identical |

Rolling back **all** migrations (not `--step=2`) on an in-memory database with 200,000 messages did not finish within about 12 minutes (teardown of `evidence/IndexChoiceTest.php`). The cause was not isolated, and `--step=2` was not timed at that size.

## Strengths

- The upgrade is additive: no column or row of v0.6.0 is rewritten, so going back needs no data conversion.
- Index migrations skip columns that are already indexed and drop only their own names.

## Recommendations

- Back up before a rollback: reactions cannot be recovered.
- State in the upgrade note that `messageReactions()` without the migration breaks every chat, not only reactions.

No new defect. NOT_TESTED: MySQL and PostgreSQL, UUID keys, a table prefix, releases older than 0.6.0, Laravel below 13, large tables, published assets and translations.
