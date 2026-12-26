# 08 · Physical access paths and ownership

[Before](indexes-before.json) and [after](indexes-after.json) contain the ordered keys, primary and unique flags, supporting FK paths, ownership, directions, visibility, prefix lengths, collation, expressions, filters, estimated cardinality where reported, storage and observed plan references. The 1,000-group sample used fresh statistics. Candidate-specific order and storage costs are in [the trial ledger](index-candidates.json). Access paths observed during this run are not a production usage census.

## The new paths

| Logical table | Default index | Ordered columns | Why |
| --- | --- | --- | --- |
| participants | `wirechat_participants_active_idx` | conversation_id, exited_at, id | Skip exited rows and stop after six active members in id order. Actor exclusions still run. |
| join_requests | `wirechat_join_requests_page_idx` | joinable_id, joinable_type, status, created_at, id | Filter one queue and scan backward in stable review order. |

## Collision and rollback contract

[LookupIndexes](../../../app/Support/LookupIndexes.php) resolves the migration connection and schema. The name combines the connection and package prefixes. It falls back to a deterministic short hash outside a safe character set or beyond 63 bytes. SQL identifiers come from the schema grammar. The service uses index metadata on the write connection because `hasIndex` alone cannot distinguish partial, prefix-only, expression, invisible, ignored or invalid paths. Secondary CREATE statements come from Laravel Blueprint. A short `wirechat:v1` marker is attached to each new index via the SQLite definition, InnoDB index comment or PostgreSQL object comment.

1. Inspect all targeted tables before executing DDL. Skip missing optional tables. Missing required columns on a present table or an ambiguous reserved name stops the batch.
2. Reuse an equivalent full left prefix including unique or longer host keys. Honor sort direction for time and ID and PostgreSQL null ordering. SQLite rowid and enabled InnoDB extended keys can supply the trailing ID. Prefix lengths, incompatible collations and included payloads are not ordered key parts.
3. On retry, create only the missing paths. Laravel ledger entries track files, not object ownership.
4. On reversal require the name, ordered definition, non-unique status and matching marker. Skip unmarked, replaced or changed paths. If a schema tool strips a marker, the path stays. Treat a copied marker as package metadata. Remove it when deliberately taking ownership. The marker is provenance, not a security primitive.

The [ownership matrix](ownership.json) includes earlier files. Already published copies of 000002 and 000003 do not receive this helper automatically. Review those files before reversing them. Existing indexes are never relabeled during upgrade. Read [InnoDB index extensions](https://dev.mysql.com/doc/refman/8.4/en/index-extensions.html), [MariaDB extended keys](https://mariadb.com/docs/server/ha-and-performance/optimization-and-tuning/query-optimizer/extended-keys), [PostgreSQL ordering](https://www.postgresql.org/docs/17/indexes-ordering.html) and [SQLite schema storage](https://www.sqlite.org/schematab.html).
