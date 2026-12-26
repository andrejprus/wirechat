# 25 · Writes, locks and batch boundaries

WriteTransaction still resolves the parent connection, starts a retried transaction, reserves the SQLite writer with a deliberately empty update, and locks the parent before state-dependent reads. The zero-row write is needed for serialization. Group capacity, active membership checks, request review, invitation accounting, model events and after-commit dispatch remain inside their existing boundaries. The additional account batches are preflights. They cannot authorize a mutation.

Sending still touches the conversation, updates reading state and runs the normal model and broadcast hooks. An already authorized sender may supply a matching message relation during this operation. An edit, a reaction and a delete preserve their existing event and storage paths. Dismissing a UUID request uses a type guard on action cleanup, described in [message requests](21-message-requests.md). It leaves integer-only tables untouched when a full UUID cannot be present.

Expiration walks conversations and candidate messages with `lazyById(100)`. An indexed upper time bound removes clearly live rows before model construction. The final PHP comparison handles the boundary second, kept records and future dates. Attachments are eager-loaded per batch, and each eligible model still runs its force-delete hook. Notification routing keeps per-recipient authorization while resolving accounts for undelivered recipients in batches. The jobs do not retain all models in process memory.

No production upsert, bulk delete substitution, quiet save or isolation setting was introduced. The server matrix separates successful single-connection flows from the known MariaDB outer-transaction case. The latter requires a concurrency decision in Phase 18.

[Phase 06 contents](README.md)
