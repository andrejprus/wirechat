# 21 · Message requests, dismissal and delivery

| Workload | Before SQL / models | After SQL / models |
| --- | --- | --- |
| message requests · recipient | 1 / 1 | 1 / 0 |
| message requests · sender | 1 / 1 | 1 / 0 |
| message requests · active | 1 / 1 | 1 / 0 |
| private send · active | 14 / 5 | 14 / 5 |
| private send · pending | 32 / 14 | 31 / 14 |
| private delete · active | 17 / 8 | 17 / 8 |
| private delete · pending | 30 / 14 | 29 / 14 |

Existence-only checks use a scoped `exists()` for an unloaded built-in request. Existing relationship state and host overrides keep their model path. Delivery to a pending recipient now retrieves the request once at the broadcast decision. It does not fan out to all group recipients. Membership and visibility checks still run independently.

The badge counts pending rows with an existing conversation. It groups sender and recipient identity pairs separately, repeating the status constraint in each branch. A single OR over one table cannot count the same row twice. Equal numeric IDs under different types are tested. With ten matches among 10,000 rows, SQLite moved from a status-only access path to both existing actor/status indexes. The diagnostic median went from 0.502 to 0.014 ms before statistics. See [lookup experiments](execution-plans.json).

The server fixture creates outgoing and incoming requests. Dismissing the incoming request changes the count from two to one and preserves the outgoing request. An unjoined recipient can trigger conversation deletion. On the old path PostgreSQL rejected a UUID as bigint (22P02), MySQL rejected the conversion (1292) and MariaDB deleted a numeric neighbor in the disposable test. Cleanup now inspects the actual related connection, table and morph key for a UUID on these servers. An integer column cannot contain the full UUID. SQLite can store the matching text value and still cleans it up. Custom text/UUID columns follow the relation delete. Integer conversation deletion does not need metadata. This guard does not change the stored types or enable arbitrary UUID morph writes.

[Phase 06 contents](README.md)
