# 07 · Uniqueness and domain constraints

The [four unique paths](unique-constraints.json) are in addition to the 11 primary keys. Every indexed field in the four paths is non-null on the tested schemas.

| Invariant | Scope | Consequences |
| --- | --- | --- |
| Participant identity | conversation + participantable id + type | A former or soft-deleted membership still reserves the identity. Reactivation must respect historical rows. |
| Reaction | message + participant | Changing the emoji replaces a choice. The emoji is outside the unique pair. |
| Invite token | token | Uniqueness spans panels. Case and accent equality depend on collation. |
| Settings | owner type + id | There is one record per identity pair. The separate non-unique lookup is reviewed in [22](22-settings-indexes.md). |

No uniqueness is asserted for `groups.conversation_id`, private conversation pairs, chronological IDs, message content, previous join applications, message requests or primary invitation flags. Review activity and repeated submissions are valid histories. A consumer may already have legitimate exceptions. Diagnostics report duplicate groups without selecting a winning record. The three invalid inserts/updates for duplicate identity, token and reaction fail on the native probes. The dedicated SQLite tests also check settings.

Nullable soft-delete timestamps do not enforce “one active row” under default uniqueness semantics on these configurations. See [SQLite unique indexes](https://www.sqlite.org/lang_createindex.html#unique_indexes), [MySQL CREATE INDEX](https://dev.mysql.com/doc/refman/8.4/en/create-index.html), [MariaDB uniqueness](https://mariadb.com/docs/server/architecture/server-constraints/unique-constraints-with-mariadb-enterprise-server) and [PostgreSQL unique constraints](https://www.postgresql.org/docs/17/ddl-constraints.html#DDL-CONSTRAINTS-UNIQUE-CONSTRAINTS). A partial active-only key would also change historical participant behavior. No such key was installed.

Separate proposals would require a domain rule for existing duplicates, a read-only inventory of exceptional rows, a user-approved remediation plan and rehearsed recovery on every engine. Counters, optional dates, invitation limits and extensible status values remain application policy. MariaDB already emits JSON-validity checks for its JSON columns. No new CHECK or data conversion was imposed.
