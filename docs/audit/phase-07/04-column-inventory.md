# 04 · Column semantics

[122 columns](columns.json) lists the creating migration, engine-native types as reported through Laravel, defaults, generation, identity, nullability, collations, precision and lengths when available. [Native definitions](schema-after.json) include SQLite CREATE text, InnoDB table definitions, PostgreSQL constraint definitions and UUID differences. The comparator found no changed definition between the 13- and 14-file schemas.

| Family | What must survive |
| --- | --- |
| Row IDs, conversation references, participant IDs | Keep signedness and the referenced type aligned within each engine. Only the conversation key family switches to UUID. See [polymorphic identities](23-polymorphic-identifiers.md). |
| Body, group name, description | The message body and description are text. Body can be absent on a file. The nullable group name is distinct from a required actor or target. Keep full message and application-defined metadata values out of secondary keys. |
| File name, original name, URL, path, MIME type | Required strings in the default schema. No separate binary contents, disk or dimension columns. Disk comes from configuration. Custom dimensions can live in `meta`. Check long storage paths and encoded URLs against the target column limit before import. |
| Metadata and settings | The settings migration introduced six nullable `meta` fields. Both request tables and settings have nullable JSON `data`. Action `data` is a nullable string. SQLite reports JSON columns as text, MariaDB uses long text with nine JSON-validity checks, MySQL and PostgreSQL have native JSON types. Avoid using serialized byte order to compare different engines. |
| Flags and statuses | Roles, kinds and statuses are strings. Group permissions have explicit boolean defaults. Pending, unreviewed, unused, unrevoked, no expiration and unlimited are different states. A null marker cannot be replaced with a sentinel. |
| Counters and intervals | Inspect the invite limit and uses at the application boundary. Group policies, optional disappearing intervals and custom status values are separate concerns. An unsigned declaration alone does not establish a portable check on SQLite or PostgreSQL. |

## Precision and order

The native probe assigned `2026-03-01 12:00:00.654321` to a message. The Eloquent storage attribute and round trip had second precision. SQLite uses datetime affinity, MySQL and MariaDB use timestamp columns, and PostgreSQL reports timestamp(0) without time zone in this fixture. Read/clear/delete comparisons retain their existing inclusive or strict predicates. A time tie is resolved by ID for display and paging, never by inventing fractions for read state. Four messages per second in [the history profiles](31-large-datasets.md) exercise both sides of the cursor and unread boundaries.

A future precision change would need coordinated input formats, database grammar and column changes, Eloquent date storage, Carbon comparisons, Livewire serialization and cursor upgrades. JSON serialization can show fractions that the underlying stored value never retained. No isolated ALTER, nullability tightening, CHECK constraint or default backfill was justified.
