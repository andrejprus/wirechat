# Clean installations and upgrades

The [upgrade probe](../../../tests/Performance/Upgrade/run.py) creates a disposable Laravel application and a new file-backed SQLite database for each case. It starts the repository application through its own bootstrap in separate cases. All consumer cases use Composer without development autoloading, package auto-discovery and an independent account model. They check that the application’s user model and service provider cannot load. Consumer migrations run before an account table exists.

## Observed results

The [per-host results](upgrade.json) cover PHP 8.6.0, Laravel 13.49.0, Livewire 4.4.13 and SQLite 3.45.2. Counts below include non-primary unique indexes. The default v0.6.0 installation had 10 package tables, 116 columns, 10 primary keys, 5 foreign keys and 3 other unique keys. A fresh install and the default upgraded schema both had 11 tables, 122 columns, 11 primary keys, 7 foreign keys and 4 other unique keys.

| Fixture | Ledger before → after | Secondary indexes before → after | Observation |
| --- | --- | --- | --- |
| Root application | 0 → 18 | 0 → 43 | Four application migrations also ran. The host tables were users, password resets, admins and the migration ledger. |
| Root upgrade | 17 → 18 | 41 → 43 | Only the new group lookup migration ran. The original reaction and all previous messages survived. |
| Clean consumer installer | 0 → 14 | 0 → 43 | `wirechat:install` generated a working `chats` panel, package config and migrations. |
| Migration tag only | 0 → 14 | 0 → 43 | The host supplied its own panel. No development tables, views or configuration were published. |
| Current populated consumer | 14 → 14 | 43 → 43 | Publishing and migrating again produced no new files, rows or batches. |
| Empty v0.6.0 | 10 → 14 | 33 → 43 | Migration required no existing account or auth table. |
| Populated v0.6.0 | 10 → 14 | 33 → 43 | The old code could still read the upgraded schema. |
| Customized v0.6.0 | 10 → 14 | 36 → 44 | The `tenant_` prefix, an edited original migration, a checked column and three host indexes survived. |
| v0.6.0 with views | 10 → 14 | 33 → 43 | All 93 published views retained their hashes. Livewire mounted the historical chat view and rendered the new message. |
| v0.6.0 with UUID conversations | 10 → 14 | 33 → 43 | Conversation keys remained strings, with integer account and participant IDs. Rollback and reapplication preserved the data. |
| Through 2026-12-25 000001 | 11 → 14 | 34 → 43 | All three index migrations ran. An existing reaction survived. |
| Through 2026-12-25 000002 | 12 → 14 | 38 → 43 | Two index migrations ran. The history and reply indexes stayed in place. |
| Through 2026-12-25 000003 | 13 → 14 | 41 → 43 | Only the two new indexes received ownership markers. Rolling back removed those two and kept the original seven unmarked lookups. |

For the three clean installations `before` in the JSON records the first migrated catalog. A second `migrate` checked Laravel’s migration repository. In every case rerunning the migrator on the current schema kept the same ledger, rows and schema. All 13 applications created a group, added another member and sent a message. The recipient’s Eloquent query returned that conversation and the message, with an unread count of one. Every final SQLite integrity check returned `ok` with zero foreign key violations.

The three intermediate states use Laravel’s `--path` to select migrations through each cutoff. The 000003 case recreates the seven older index definitions under their original names before applying 000002 and 000003. This models the unmarked schema of a previous deployment. It exercises the current files against that schema. Only the v0.6.0 cases use a historical release distribution.

The four additions to v0.6.0 were the reactions feature, the performance indexes and the lookup indexes dated 2026-12-25, followed by [2026_12_26_000002_add_wirechat_group_lookup_indexes.php](../../../database/migrations/2026_12_26_000002_add_wirechat_group_lookup_indexes.php). The JSON lists their full filenames without the `.php` suffix, in migration order. The root application’s `2026_12_26_000001` belongs only to that host.

## Publication contract

The [provider](../../../app/WirechatServiceProvider.php) publishes the package migration directory with the ordinary `publishes` method. Keep the filenames intact. Laravel’s [package migration helper](https://laravel.com/docs/13.x/packages#migrations) changes timestamps when publishing. The existing migration ledger tracks filenames without the extension. Reissuing the same migration under another timestamp can cause the host to try it again.

Use the migration tag alone on an existing consumer, after the [deployment preflight](36-deployment-runbook.md).

```sh
php artisan vendor:publish --tag=wirechat-migrations
php artisan migrate:status
php artisan migrate
php artisan migrate:status
```

Check for locally renamed or divergent files before publishing. Avoid forcing publication. A customized file that already exists keeps its contents, including any historical `down()` implementation. Review it independently of later changes in the package. The 0.4 participant migration and morph conversion are separate operations. Neither belongs in a v0.6.0 upgrade. Enable reactions after their table exists.

The repository application already has the package files. Its own provider loads `database/app-migrations` separately. Use the existing application migration command there. Keep application migrations and test fixtures out of consumer installations.

## Historical application

The old release comes from the cached Composer distribution of [wirechat/wirechat v0.6.0](https://github.com/wirechat/wirechat/tree/3d85a450ae0af010e343eac59ffe7d73badde26e). The test checks the distribution reference before loading it. This version published ten migrations. The invite and join-request migrations used their concrete models for the table names. Current source uses configured models. The fixture retains the old files and evaluates the default mappings.

The release code builds the conversations and sends the messages. The private chat includes multilingual text, emoji, a combining accent, an encrypted body, structured metadata, a reply, a deletion for one user and a soft-deleted reply parent. Other conversations exercise read, cleared and deleted markers, a self-chat, pending and accepted requests, group roles, a past participant, a removed member, an attachment, an invitation and a join request. A dismissed request retains a null conversation reference.

The probe streams rows by primary key and compares every stored column and the ordered keys independently. It also checks table definitions, indexes, effective [foreign-key enforcement](https://www.sqlite.org/foreignkeys.html#fk_enable), `foreign_key_check` and `integrity_check`. Per-user read checks cover the visible message IDs and unread count for each listed conversation. A separate digest covers decoded bodies. Only aggregate values reach the report. Encryption, generated keys and UUIDs can vary between runs. Comparisons always use the same generated database before and after each operation.

The populated release had eight people, seven conversations, 38 messages and rows in all ten tables. The same 15 user-conversation pairs returned 24 total unread messages before and after. The visibility, unread and decoded-body digests matched, as did the attachment bytes. This fixture uses valid metadata. The [malformed metadata examples in Phase 01](../phase-01/42-upgrade-path.md) had different read behavior across versions.

## Recovery boundary

An application rollback can leave additive indexes in place. If reversing a new migration, keep the package version providing `LookupIndexes` installed while running its `down()`. Laravel’s [rollback selection](https://laravel.com/docs/13.x/migrations#rolling-back-migrations) depends on the migration ledger and batch boundaries. Never infer a safe rollback depth from the number of files published by another host.

Reversing only Phase 07 took the default consumer from 43 secondary indexes to 41 and reapplying returned it to 43. The customized host supplied `host_active` for the participant lookup, so only the join-request index was added and removed (44 → 43 → 44). Even after reversing both earlier index migrations, the equivalent `host_authors` lookup, `host_active`, the unique `host_reference` and the populated `host_ref` column with its check constraint survived.

Reversing the reactions feature dropped the table containing one synthetic reaction. Reapplying created an empty table. The other ten tables remained intact. The v0.6.0 published messages migration also retains its original destructive `down()`. Republishing leaves that code unchanged, including the [old full-teardown cost](30-rollback.md).

## Reproduction

Run in the checkout with the installed PHP CLI, Composer, Python 3 and a populated Composer cache containing v0.6.0 and the locked production dependencies. The script runs offline with Composer plugins and scripts disabled. The current package uses a path symlink. Both dependency sets use the checkout’s production versions. A missing distribution fails the run. The test does not fetch another release as a substitute.

```sh
result=$(mktemp)
python3 tests/Performance/Upgrade/run.py > "$result" &&
    python3 tests/Performance/Upgrade/verify.py "$result"
```

The runner uses a private temporary directory, distinct databases, test-only environment paths, a fresh application key, array cache and sessions, synchronous queue, log broadcasting, local storage and private bootstrap caches. It checks the expected file identity, driver, runtime database path, connection and package prefixes, migration ledger and service settings before every command. No existing database path is accepted from the caller.

These tests cover upgrades on the current framework stack. Older framework releases, pre-0.6 migrations, arbitrary published view customizations and browser behavior require separate evidence.

## The same historical release on three servers

[Six independent hosts](historical-servers.json) also installed the cached **3d85a450** distribution using Composer with network access disabled. Each exercised the real provider, publication, migration ledger, data and read comparisons, Phase 07 rollback and reapplication on a new socket-only instance. Only the integer variant additionally exercised the older code on the upgraded schema and the deliberately destructive reactions reversal. Results refer to the current framework, PHP and driver stack.

| Driver | Existing → final secondary keys | Package markers after upgrade → after undoing 14 | UUID request dismissal in the *old* release |
| --- | ---: | ---: | --- |
| MySQL 8.4.13 | 35 → 43 | 6 → 4 | 22007 when a UUID was compared to a numeric action target |
| MariaDB 11.8.9 | 35 → 43 | 6 → 4 | Completed on this fixture |
| PostgreSQL 17.2 | 33 → 43 | 9 → 7 | 22P02 on the same legacy comparison |

The first setup pass also caught a harness error. An empty-schema guard on MySQL and MariaDB looked across fixture databases. It now checks only the selected schema. An early rollback check read a stale Eloquent model whose `exists` flag had changed. The corrected check reads the request and its parent directly before continuing.

The UUID fixture runs that historical action in its own transaction. After the two recorded failures, the database retained the undismissed request and its parent. Those fixtures accordingly started with eight conversations and 16 memberships, versus seven and 15 otherwise. All six had 38 messages and 24 unread. Before/after key, field, visibility and unread digests matched within each fixture. After migration, current code successfully dismissed both outstanding requests. This behavior comes from existing conversation cleanup in the current package. No migration converted the action column or discarded a pending request.

Reproduce with `python3 tests/Performance/Schema/servers.py DRIVER BIN_DIRECTORY --historical` for each of `mysql`, `mariadb` and `pgsql`. The runner requires local binaries and the cached distribution. It creates private temporary servers and does not accept a DSN.
