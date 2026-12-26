# 02 · Installation order and release history

[Machine inventory](migrations.json) includes paths, timestamps, order, release provenance, tables, columns, defaults, keys, dependencies, transaction depth, tests, conditions and reversal. Numbers below refer to that inventory. All 14 package files are anonymous migrations with `up` and `down`. The 2024 numbering skips 000005. There is no timestamp collision in the package and no migration was renamed. The first ten filenames were checked against the cached v0.6.0 distribution.

| Order | Filename suffix | Behavior and rollback |
| --- | --- | --- |
| 1–2 | conversations, attachments | Select conversation ID mode before installation. Attachments have a separate numeric morph target. Reversal drops each table. |
| 3–4 | participants, messages | Create memberships before historical messages and their self reference. Reversal drops messages first. The corrected SQLite procedure is [measured separately](30-rollback.md). |
| 5–6 | actions, groups | Action target and actor stay numeric. The group parent is a logical relationship. Reversal drops each table. |
| 7–8 | invites, join_requests | The link table precedes review history. `invite_id` is a nullable indexed reference. Reversal drops those records. |
| 9 | message_requests | Nullable thread parent and role-specific indexes. Reversal loses request history. |
| 10 | settings | Also adds six JSON metadata fields and the group invitation permission. Reversal drops those seven columns as well as settings. Treat this mixed historical operation as destructive. |
| 11 | 2026-12-25 000001 | Creates optional reactions with a unique pair. Reversal loses every reaction. |
| 12–13 | 2026-12-25 000002 and 000003 | Four performance and three lookup candidates. Reuse auto-created FK indexes. Fresh copies now preflight definitions and mark only what they create. Old published copies keep their original code. |
| 14 | 2026-12-26 000002 | Adds two ordered group paths. Down removes matching marked paths only. |

## Discovery

The [package provider](../../../app/WirechatServiceProvider.php) maps only `database/migrations` through `publishes` under `wirechat-migrations`. Directory publishing keeps the timestamped filenames. The installer also generates panel resources. No schema work runs on package boot. The [application provider](../../../app/Providers/AppServiceProvider.php) registers `database/app-migrations` for the repository application. These paths remain separate in the export rules and tests. The two 2014 host migrations share a timestamp. Lexical order puts admins before users and neither requires the other. The reset-table and avatar repair migrations have deliberately empty `down` methods. The guarded creation of users and admins has unconditional drop-if-present reversals. Do not run these against consumer tables.

Laravel tracks a filename after a successful migration. Running `migrate` again tests the ledger. Repeated direct `up` is tested separately for the three index migrations. The package uses its current table helpers and model overrides. Keep prefix, overrides and conversation UUID mode stable throughout an upgrade. Join and message request status defaults refer to package enums. Changing those enum values would change a new installation.

The optional `wirechat-upgrade-0.4` and `wirechat-update-morphs-migration` tags generate **new timestamps**. Neither belongs in this sequence. The former targets legacy sender linkage. The latter can alter morph columns and shorten type strings. Inspect both stubs against actual data before considering a separate conversion. The [upgrade tests](29-upgrade-path.md) used neither. See [Laravel packages](https://laravel.com/docs/13.x/packages#database-migrations) and [migration execution](https://laravel.com/docs/13.x/migrations#running-migrations).
