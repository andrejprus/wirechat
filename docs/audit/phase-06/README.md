# Phase 06 · Eloquent ORM and database performance

**COMPLETE_WITH_LIMITATIONS** · 26 December 2026 · [Отчёт на русском](REPORT.ru.md) · [Summary](00-executive-summary.md) · [44 before/after observations](29-performance-comparison.md) · [Engine results](30-database-compatibility.md) · [Verification](34-final-verification.md)

The comparable Testbench basket went from 562 to 452 SQL statements, 1,452 to 1,190 models and 1,574 to 1,341 returned SELECT rows. These totals count each workload once. The auditable unit is an individual row in [comparison.json](comparison.json). The [integration runs](integrated-checkout.json) with later Livewire, policy and schema changes measured 414 SQL statements and subsequently 410, with 1,190 models in both stages. The later figure was reproduced on a second pass. Wall times are sensitive to load. No production migration is part of Phase 06. The MariaDB outer-transaction limitation is recorded separately.

## Reproduce in a disposable test environment

Run from the checkout root after installing the project's locked dependencies. The regular checks use the repository's Testbench configuration. Keep a distinct fake storage token for concurrent runs. The benchmark replays SELECTs only on SQLite in memory. Use a fresh, writable output directory. The script below writes to a new temporary directory and preserves the historical results.

```bash
out="$(mktemp -d)"
export MAIL_MAILER=array CACHE_STORE=array SESSION_DRIVER=array QUEUE_CONNECTION=sync WIRECHAT_STORAGE_DISK=public
unset BROADCAST_CONNECTION WIRECHAT_MYSQL_TEST_SOCKET
export TEST_TOKEN=$$
php -d memory_limit=1G vendor/bin/pest tests/Feature/Database
php -d memory_limit=1G vendor/bin/pest
env -u TEST_TOKEN php -d memory_limit=1G vendor/bin/pest --parallel --processes=4
php vendor/bin/phpstan analyse --memory-limit=1G
php vendor/bin/pint --test
WIRECHAT_PERF_OUT="$out/timings.json" WIRECHAT_PERF_TRACE="$out/trace.json" php -d memory_limit=1G vendor/bin/pest tests/Performance/MeasureTest.php
WIRECHAT_SCALE_OUT="$out/scale.json" php -d memory_limit=1G vendor/bin/pest tests/Performance/ScaleTest.php
WIRECHAT_INVENTORY_OUT="$out" php -d memory_limit=1G vendor/bin/pest tests/Performance/InventoryTest.php
WIRECHAT_LIST_OUT="$out/lists.json" php -d memory_limit=1G vendor/bin/pest tests/Performance/ConversationPlanTest.php
WIRECHAT_LOOKUP_OUT="$out/requests.json" php -d memory_limit=1G vendor/bin/pest tests/Performance/RequestPlanTest.php
WIRECHAT_BUDGET_OUT="$out/observed.ndjson" php -d memory_limit=1G vendor/bin/pest tests/Feature/Database/QueryBudgetTest.php
bash tests/Performance/check-engine.sh sqlite - "$out/engine"
python3 docs/audit/phase-06/verify.py
```

The opt-in [server launcher](../../../tests/Performance/check-engine.sh) takes an engine name (`pgsql`, `mariadb` or `mysql`), the absolute path to that server distribution's bin directory and a fresh output directory. It requires the corresponding PDO driver and a local non-root user. The launcher creates and removes only its own temporary server files. No credentials or existing database are needed. `WIRECHAT_ORM_PREFIX=0` omits the second prefix. `WIRECHAT_ORM_REPEATABLE=1` adds the MySQL-family snapshot test. The MariaDB control uses `WIRECHAT_ORM_MARIADB_CONTROL=1` only on a second disposable server. Do not apply its setting to a running service.

## Evidence map

* [Progress](progress.json), [changes by area](changes.json), [schema indexes](indexes.json), [models](models.json) and [relations](relationships.json).
* [Source inspection](query-sources.json), [normalized statements](query-fingerprints.json), [before](queries-before.json) and [after](queries-after.json) sequences. Match the shape key to the SQL and the plan ID to [execution plans](execution-plans.json). [Feature plans](feature-plans.json) extend the 22 scenarios.
* [Hydration before](hydration-before.json) and [after](hydration-after.json) break down models by operation and statement. [Timed before](benchmarks-before.json), [after](benchmarks-after.json), [replications](repeat-measurements.json) and [controlled scales](scaling.json) retain the observations.
* [Calibration](budget-observations.json), [ceilings](query-budgets.json), [compatibility](compatibility-matrix.json), [index hypotheses](index-recommendations.json) and [evidence verifier](verify.py). The verifier requires Python 3.9+ and uses only the standard library.

## Reports

- [00 · Results and decisions](00-executive-summary.md)
- [01 · Database baseline and measurement protocol](01-database-baseline.md)
- [02 · Models, configuration and lifecycle](02-model-inventory.md)
- [03 · Relationship map and required keys](03-relationship-map.md)
- [04 · Where SQL originates](04-query-inventory.md)
- [05 · Confirmed N+1 patterns and remaining growth](05-n-plus-one.md)
- [06 · Explicit loading and framework experiments](06-eager-loading.md)
- [07 · Polymorphic identity and lookup boundaries](07-polymorphic-relations.md)
- [08 · Global scopes and user visibility](08-global-scopes.md)
- [09 · Composable scopes](09-local-scopes.md)
- [10 · Builder compatibility decision](10-custom-builders.md)
- [11 · Reusable read queries](11-query-objects.md)
- [12 · Columns and model hydration](12-selective-columns.md)
- [13 · Unread messages and partial relations](13-unread-messages.md)
- [14 · Conversation discovery, preview and pagination](14-conversation-list.md)
- [15 · Message history, replies and boundaries](15-message-history.md)
- [16 · Active and historical participants](16-participants.md)
- [17 · Groups, join reviews and bulk selection](17-groups.md)
- [18 · Search, metadata and saved state](18-search-queries.md)
- [19 · Attachments, media and download checks](19-attachments.md)
- [20 · Reaction rendering and writes](20-reactions.md)
- [21 · Message requests, dismissal and delivery](21-message-requests.md)
- [22 · Invitation lookups and lobby](22-invitations.md)
- [23 · Livewire request boundaries](23-livewire-database-access.md)
- [24 · Aggregates, scalar projections and cardinality](24-aggregate-queries.md)
- [25 · Writes, locks and batch boundaries](25-database-writes.md)
- [26 · Execution plans and index use](26-query-plans.md)
- [27 · Memory, rows and Eloquent restoration](27-memory-and-hydration.md)
- [28 · Query and hydration budgets](28-query-budgets.md)
- [29 · Performance comparison for all 44 operations](29-performance-comparison.md)
- [30 · Database compatibility and server isolation](30-database-compatibility.md)
- [31 · Regression tests and acceptance coverage](31-regression-tests.md)
- [32 · Phase 07 index recommendations](32-phase-07-index-recommendations.md)
- [33 · Remaining work and limits](33-remaining-technical-debt.md)
- [34 · Final verification](34-final-verification.md)

## Framework references

The model review used [Eloquent](https://laravel.com/docs/13.x/eloquent), [relationships](https://laravel.com/docs/13.x/eloquent-relationships), [Eloquent collections](https://laravel.com/docs/13.x/eloquent-collections), [casts and accessors](https://laravel.com/docs/13.x/eloquent-mutators) and [serialization](https://laravel.com/docs/13.x/eloquent-serialization). Installed framework and Livewire sources determined scope application, strict hydration and model restoration in these tests.

The read and measurement design used [query builders](https://laravel.com/docs/13.x/queries), [connections and query events](https://laravel.com/docs/13.x/database), [database testing](https://laravel.com/docs/13.x/database-testing), [pagination](https://laravel.com/docs/13.x/pagination) and [collections](https://laravel.com/docs/13.x/collections). Package boundaries and isolated defaults were checked against [package development](https://laravel.com/docs/13.x/packages), [cache](https://laravel.com/docs/13.x/cache) and [testing](https://laravel.com/docs/13.x/testing). Driver references accompany the [server matrix](30-database-compatibility.md).
