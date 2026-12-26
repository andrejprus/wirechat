# Clean installations and upgrades

The [upgrade probe](../../../tests/Performance/Upgrade/run.py) creates a disposable Laravel application and a new file-backed SQLite database for each case. It starts the repository application through its own bootstrap in separate cases. All consumer cases use Composer without development autoloading, package auto-discovery and an independent account model. They check that the application’s user model and service provider cannot load. Consumer migrations run before an account table exists.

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

## Recovery boundary

An application rollback can leave additive indexes in place. The older code’s read behavior on an upgraded database is a separate check from migration rollback. Laravel’s [rollback selection](https://laravel.com/docs/13.x/migrations#rolling-back-migrations) depends on the migration ledger and batch boundaries. Reversing the feature installation removes the reaction table. Reapplying that migration creates an empty table. Never infer a safe rollback depth from the number of files published by another host.

## Reproduction

Run in the checkout with the installed PHP CLI, Composer, Python 3 and a populated Composer cache containing v0.6.0 and the locked production dependencies. The script runs offline with Composer plugins and scripts disabled. The current package uses a path symlink. Both dependency sets use the checkout’s production versions. A missing distribution fails the run. The test does not fetch another release as a substitute.

```sh
result=$(mktemp)
python3 tests/Performance/Upgrade/run.py > "$result" &&
    python3 tests/Performance/Upgrade/verify.py "$result"
```

The runner uses a private temporary directory, distinct databases, test-only environment paths, a fresh application key, array cache and sessions, synchronous queue, log broadcasting, local storage and private bootstrap caches. It checks the expected file identity, driver, runtime database path, connection and package prefixes, migration ledger and service settings before every command. No existing database path is accepted from the caller.

These tests cover upgrades on the current framework stack. Older framework releases, pre-0.6 migrations, arbitrary published view customizations, browser behavior and server-engine upgrades from the historical distribution require separate evidence.
