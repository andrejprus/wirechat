# 23 · Polymorphic identities

A conversation key, a Wirechat participant row, a participantable account and a polymorphic target identify different things. A user and an administrator with the same numeric key remain distinct through their morph class. Keep morph map aliases stable across upgrades. The server tests use both a host prefix and a package prefix. See [the ORM probes](../../../tests/Performance/EngineReadTest.php), [Laravel morph maps](https://laravel.com/docs/13.x/eloquent-relationships#custom-polymorphic-types) and [the native matrix](native-checks.json).

## Physical probes

The following 13 id columns were individually challenged with a synthetic UUID in both conversation modes.

| Table | Target IDs paired with type columns |
| --- | --- |
| participants, settings | participantable_id, owner_id |
| actions, attachments | actionable_id, actor_id, attachable_id |
| invites | inviteable_id, created_by_id |
| join_requests | joinable_id, requester_id, reviewed_by_id |
| message_requests | sender_id, recipient_id, reviewed_by_id |

Every standard definition here is numeric. SQLite accepted the text in integer-affinity fields. MySQL rejected it with code 1366, MariaDB independently returned 1366 and PostgreSQL returned 22P02. All four stored the numeric string `00091234` as 91234. Do not rely on SQLite affinity for identity compatibility or use numeric-looking strings with significant zeroes. A morph alias changes the type discriminator only. See [SQLite affinity](https://www.sqlite.org/datatype3.html#type_affinity).

## Optional command

`wirechat:upgrade-morph-columns --dry-run` now only inspects the action and attachment definitions. The original preview created four secondary indexes even in preview mode. New code leaves the index lifecycle to migrations. A real conversion inspects both tables before the first ALTER, preserves nullability, skips existing character types and stops for unsupported or customized definitions. Preview success means inspection completed. Review all warnings before considering a real operation.

* SQLite conversion still requires a separately designed rebuild and exits with failure here.
* In the PostgreSQL control an isolated one-sided conversion made all four relationship probes fail with 42883. The command now rejects incompatible package parent types before issuing that DDL. It cannot certify arbitrary consumer morph targets. See [operator resolution](https://www.postgresql.org/docs/17/typeconv-oper.html).
* On the two InnoDB fixtures the optional conversion changed three numeric ids to ASCII binary varchar(64). Row digests, nullability, indexes and the exercised relationships survived. Cross-type numeric comparisons still need workload-specific testing. The command does not migrate all 13 columns or introduce string account support.

## If string identities become a requirement

Inventory every target and historical alias and compare lengths, case rules, collisions and existing references. Decide which labels must remain opaque. Test compatible parent and child types, all join expressions, key lengths and unique semantics on every intended server. Stage new nullable keys, dual writes, bounded and restartable backfill, deterministic comparisons, reader cutover and recovery as a separate versioned project. Retain the source keys through the observation period. Never discard historical duplicates automatically.
