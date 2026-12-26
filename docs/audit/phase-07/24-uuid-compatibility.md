# 24 · Conversation UUIDs

Set `wirechat.uses_uuid_for_conversations` **before the first installation** and keep it consistent on every worker. [WirechatService](../../../app/Services/WirechatService.php) uses `wirechat.uuids` as a fallback only if the current option is absent. The shipped config supplies the current key. Toggling it does not convert an existing database.

| Contract | Verified behavior |
| --- | --- |
| Conversation | Incrementing integer by default. String and non-incrementing in UUID mode. New identifiers are version 7. |
| Referencing columns | The conversation links on groups, participants, messages and message requests track the selected type. Group detail is a logical relationship. The remaining three are physical FKs. |
| Other identities | Messages, membership row keys, reactions and group keys remain numeric. The morph ids have their [own limitations](23-polymorphic-identifiers.md). |
| Binding and order | Version 4 and 7 keys bind. An invalid UUID is rejected before lookup. A UUID is a tie-breaker after activity and creation times. Last-message aggregation uses message keys. |

[Route tests](../../../tests/Feature/Upgrade/UuidsTest.php) cover binding and key generation. [Catalog evidence](schema-after.json) records the alternate physical types. The dedicated engine probes installed, reversed and reinstalled all migrations, and the ORM tests exercised both modes with numeric user and admin identities, aliases, prefixes, read markers, visibility, imported and hidden messages. The testbench app and [old consumer hosts](29-upgrade-path.md) used distinct migrations and ledgers.

## Limits

A direct UUID morph value in an integer column is outside the tested portable contract. A v0.6.0 request dismissal in UUID mode raised 22007 on MySQL and 22P02 on PostgreSQL while resolving an action target. The test checked transaction rollback, retained the pending request, then verified the real upgrade and the newer code. The MariaDB control behaved differently. That historical failure is separate from success of the UUID conversation FK path. The ordinary suite's legacy attachment case is explicitly skipped. There is no claim of general UUID account, arbitrary string morph, binary UUID or ULID support.

PostgreSQL uses native [UUID columns](https://www.postgresql.org/docs/17/datatype-uuid.html). The integer message tie is important for [Laravel one-of-many](https://laravel.com/docs/13.x/eloquent-relationships#has-one-of-many). Avoid changing any aggregate to `max(conversations.id)` without checking the actual [aggregate signatures](https://www.postgresql.org/docs/17/functions-aggregate.html).
