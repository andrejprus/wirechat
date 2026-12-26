# 35. Database integrity and deletion behavior

**Every declared foreign key rejected a missing parent.** A separate fixture still produced dangling actions and attachments with all seven keys enforced. Model events, physical cascades and visibility rules have different responsibilities. [Measured results](data-integrity-results.json) include both the clean controls and the discrepancies.

## Reproduce the regression checks

Run from the repository root with development dependencies installed.

```sh
APP_ENV=testing CACHE_STORE=array QUEUE_CONNECTION=sync DB_DATABASE=:memory: \
  php vendor/bin/pest tests/Feature/Database/SchemaIntegrityTest.php
```

[SchemaIntegrityTest](../../../tests/Feature/Database/SchemaIntegrityTest.php) passed 7 tests with 112 assertions. A two-process run with [DatabaseSchemaTest](../../../tests/Feature/DatabaseSchemaTest.php) passed 12 tests with 145 assertions. Both files used Testbench. The new cases used integer conversation keys. The existing suite also exercised UUID conversations.

Before migrations the ordinary test connection used SQLite 3.45.2 in memory, no host, no file, no tables or migration repository, and no transaction. It reported `PRAGMA foreign_keys = 0` on this machine. The dedicated test sets `foreign_key_constraints` in `defineEnvironment()`, verifies enforcement **before** migration and uses both a Laravel prefix (`host_`) and a package prefix (`audit_`). Its attachment model resolves to `host_audit_media`. File checks use a fake disk.

[SQLite ignores changes to FK enforcement inside a transaction](https://www.sqlite.org/foreignkeys.html#fk_enable). Laravel's SQLite connector reads the connection setting when it opens PDO. The test isolates that setting from other applications. [SQLite's integrity check](https://www.sqlite.org/pragma.html#pragma_integrity_check) checks structural consistency. [The foreign key check](https://www.sqlite.org/pragma.html#pragma_foreign_key_check) separately checks declared references.

## What the database enforces

| Operation on synthetic data | Verified effect |
| --- | --- |
| Insert a participant, message, reply, reaction or message request with one incorrect parent | Seven independent inserts failed with a foreign key error. Updating a referenced conversation key failed too. |
| Delete a participant inside a transaction | Its authored message and both affected reactions disappeared. The surviving reply's `reply_id` became null. Rolling back restored the message, reply link and two reactions. |
| Delete a conversation directly | The database removed its participants, messages and reactions. A retained request kept its row and status with a null conversation ID. The normal accept workflow deletes the request itself. |
| Delete a reaction | Its message and participant survived. |
| Exit and rejoin a group | The original membership key remained reserved and rejoining reused it. A user and admin with equal numeric IDs could hold separate memberships and settings. |
| Insert a second reaction or reuse an invitation token | Changing the emoji variation selector did not bypass the reaction pair key. Revocation and a different panel did not free the token. |
| Request membership after a dismissal | A second request with a distinct ID was accepted for review. Both records disappeared when the group was deleted through the conversation. |

The five cascade paths and two nullable links follow the [Laravel migration definitions](https://laravel.com/docs/13.x/migrations#foreign-key-constraints). The four unique identities have required columns. Adding a nullable deletion marker to simulate uniqueness of active rows would leave a gap because [SQLite treats NULLs as distinct for uniqueness](https://www.sqlite.org/lang_createindex.html#unique_indexes).

## What the application handles

A user's `deleteFor()` hid a private message only from that viewer. `deleteForEveryone()` on a parent with a reply set `deleted_at`, cleared the deletion action and kept the reaction and parent link. Physical removal then deleted the reaction and nulled the child link. A group fixture verified that deleting the conversation **through Eloquent** removed its cover, message attachment, two thumbnails, invitations and reviewed and pending join requests.

A separate lifecycle probe added one message with a file, one viewer deletion action and one administrative removal action. Each trial started from the same two memberships. The first three database changes were rolled back between trials. The conversation model deletion ran last. File deletion has no database rollback guarantee.

| Operation | Remaining memberships / messages | Remaining groups / attachment rows / files | Remaining actions | Observation |
| --- | ---: | ---: | ---: | --- |
| Initial group | 2 / 1 | 1 / 1 / 1 | 2 | All 26 counts were zero |
| SQL conversation deletion | 0 / 0 | 1 / 1 / 1 | 2 | Group and attachment lost their parents. Both actions lost targets and participant actors. |
| Participant model deletion | 1 / 0 | 1 / 1 / 1 | 1 | The database cascaded the message. Its attachment, file and message action survived. |
| Host user model deletion | 2 / 1 | 1 / 1 / 1 | 2 | One host account remained. No FK links a polymorphic membership to a host account. |
| Conversation model deletion | 0 / 0 | 0 / 0 / 0 | 2 | File and group cleanup ran. Both message and participant actions lost their targets and actors. |

All rows of this table had zero declared FK violations and an `integrity_check` result of `ok`. [Conversation](../../../app/Models/Conversation.php) removes message attachments before deleting itself, then explicitly deletes the group. [Group](../../../app/Models/Group.php) cleans up its own relations. Database cascades bypass the [Message](../../../app/Models/Message.php) and [Participant](../../../app/Models/Participant.php) deletion callbacks. [Eloquent mass deletion also omits individual model events](https://laravel.com/docs/13.x/eloquent#deleting-models-using-queries).

**Do not hard-delete a participant as a substitute for leaving or removing a member.** Account retention, audit history and file disposition need a host policy. Any cleanup change needs tests for scoped morph targets, aliases, independent actor and target IDs, host overrides, rollback and storage failures. No records are repaired by this diagnostic.

## Read-only diagnostics

[SchemaIntegrity](../../../tests/Support/SchemaIntegrity.php) is a development utility. In a booted test host, pass the verified connection explicitly.

```php
use Wirechat\Wirechat\Tests\Support\SchemaIntegrity;

$counts = (new SchemaIntegrity($connection))->counts();
```

It ran 26 aggregate queries and one table-existence check. The regression test inspects the statement types. No message bodies, tokens, paths or identities enter the result. Queries use physical rows, including exited participants and soft-deleted messages, independently of the current viewer. On large fixtures schedule the checks outside request handling, since grouping and joins can scan whole indexes.

- Five counts measure repeated keys. Each duplicated identity counts once. The group count highlights a proposed invariant that the current database does not enforce.
- Seven counts measure missing parents along the declared FK paths. Optional null references are excluded.
- Nine more check group parents, invite references, known attachment, invitation, join request and action morphs. The helper accepts current [morph aliases](https://laravel.com/docs/13.x/eloquent-relationships#custom-polymorphic-types) and class names.
- Five checks catch cross-conversation authors, replies and reactions, missing group detail and group rows attached to a conversation of the wrong type.
- Four reaction counts return `null` if the table is unavailable. The test temporarily renames the empty fixture table inside a transaction, rolls back and verifies that the checks return zero again.

The regression fixture deliberately exposed logical errors that passed every declared FK. A second, one-off negative control used new minimal table projections with primary keys and deliberately missing FK and unique declarations. FK enforcement stayed enabled. Every counter matched its independently expected nonzero count twice. This control measured detection only. The actual package installation was tested separately with all constraints present.

**Limits.** Counters overlap. The helper assumes one connection and package key conventions. Unknown host morph types, cross-connection account references, conversation-target actions and files require independent checks. Investigate nonzero counts with the host's schema and retention policy before changing data. In particular, adding uniqueness or a cascading FK to `groups.conversation_id` requires resolving duplicate groups, orphan groups and cover cleanup first.
