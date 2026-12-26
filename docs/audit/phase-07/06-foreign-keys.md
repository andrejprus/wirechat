# 06 · Foreign keys and deletion

The [seven definitions](foreign-keys.json) include actual names, update/delete rules, nullable flags, parent/child types and leading indexes on every engine. No application user table is referenced. Foreign key types match their parents. Update rules differ in the metadata spelling of NO ACTION and RESTRICT. There is no ON UPDATE CASCADE.

| Child | Parent | On physical delete | Child lookup |
| --- | --- | --- | --- |
| participants.conversation_id | conversations | CASCADE | membership unique key, also active roster after 14 |
| messages.conversation_id | conversations | CASCADE | single column and history |
| messages.participant_id | participants | CASCADE | author |
| messages.reply_id | messages | SET NULL | reply |
| message_reactions.message_id | messages | CASCADE | unique message/member pair |
| message_reactions.participant_id | participants | CASCADE | reverse participant |
| message_requests.conversation_id | conversations | SET NULL | conversation and status |

The set-null references are nullable. The other five are required. On SQLite and PostgreSQL the two earlier lookup migrations supplied missing author, reply and reaction support. InnoDB already had three corresponding secondary keys. Engine-created paths remain in place. [PostgreSQL referencing columns](https://www.postgresql.org/docs/17/ddl-constraints.html#DDL-CONSTRAINTS-FK) and [InnoDB foreign keys](https://dev.mysql.com/doc/refman/8.4/en/create-table-foreign-keys.html) explain the distinction.

[Integrity tests](35-database-integrity.md) use a dedicated SQLite connection with enforcement active before transactions. A failed deferred commit leaves the underlying SQLite transaction open unless explicitly unwound. The messages reversal captures the starting Laravel depth and rolls back only its own step. Tests verify blocked immediate, deferred and nested cases, preserved records and continued connection use. See [SQLite deferred constraints](https://www.sqlite.org/foreignkeys.html#fk_deferred).

A user hiding a message, clearing a conversation or exiting a group does not request these physical cascades. Database cascades can skip Eloquent deletion events, attachment cleanup and notifications. Application-only relationships include the group parent, invite source and polymorphic targets. The diagnostic records residual orphans rather than deleting them.
