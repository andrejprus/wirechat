# 17 · Attachment targets

The existing non-unique key is `(attachable_id, attachable_type)`. A typical batch specifies a single type and a short list of ids. Predicate order in the SQL text differs from index order. SQLite's [XXL.attachment plan](query-plans-after.json) uses both equality parts. The median for a four-id query on 50,000 attachment rows was 0.02967 ms before and 0.03042 ms after the group indexes on the integrated SQLite run. The existing tree accounted for 2,551,808 bytes. See [measurements](scale-integrated.json).

This path serves messages, reply parents and group covers. The page loader batches parent and attachment relations. A separate path lookup or index on original name, content, thumbnail, URL or unbounded metadata would add maintenance with no measured request requiring it. A reverse type-leading index is a separate proposal only if the host regularly enumerates an entire target class.

## File lifecycle

SQL targets are polymorphic. A foreign key to one concrete table would exclude other valid targets. Reads must continue to resolve configured attachment models, apply panel and conversation authorization, use the configured disk and respect private delivery. A thumbnail read is separate from index maintenance. PHP model callbacks remove files on some physical delete paths. A direct database cascade can skip those callbacks. [Integrity tests](35-database-integrity.md) use a custom media table and a fake disk to distinguish these cases.

[The consumer verification](29-upgrade-path.md) compares rows and relationship state around publishing, migration, rollback of the new indexes and reapplication. [The optional morph command](23-polymorphic-identifiers.md) is outside the installation path. It leaves existing string definitions and host indexes alone.
