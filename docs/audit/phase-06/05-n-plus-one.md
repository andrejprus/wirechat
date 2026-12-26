# 05 · Confirmed N+1 patterns and remaining growth

| Workload | Before SQL / models | After SQL / models |
| --- | --- | --- |
| invite links · 1 | 20 / 12 | 17 / 12 |
| invite links · 10 | 65 / 57 | 17 / 30 |
| invite links · 50 | 265 / 257 | 17 / 110 |
| invite links · 100 | 515 / 507 | 17 / 209 |
| notify recipients · 1 | 12 / 8 | 12 / 8 |
| notify recipients · 9 | 44 / 40 | 36 / 40 |
| notify recipients · 49 | 204 / 200 | 156 / 200 |
| notify recipients · 99 | 405 / 400 | 308 / 400 |
| expired · 1 | 5 / 102 | 5 / 2 |
| expired · 10 | 32 / 111 | 23 / 11 |
| expired · 50 | 152 / 151 | 103 / 51 |
| expired · 100 | 302 / 201 | 204 / 101 |
| submit add · 1 | 27 / 13 | 27 / 12 |
| submit add · 5 | 87 / 33 | 75 / 28 |
| submit add · 10 | 162 / 58 | 135 / 48 |
| send files · 1 | 21 / 14 | 18 / 11 |
| send files · 5 | 37 / 30 | 26 / 19 |
| send files · 10 | 57 / 49 | 36 / 28 |

* Distinct invitation links previously required a separate preview graph per token. One panel batch now shares targets, covers, conversations and counts. Identical and missing tokens keep the original scoped cache.
* Expiration used to fetch attachments for individual messages and construct live messages that could not expire. With 204 expirations the dedicated job test reduces 206 attachment reads to three. Every qualifying message still has its own lifecycle.
* Notification fan-out used to resolve each account separately. For 99 eligible recipients the job issues two account batches and preserves 99 fresh notification checks. Total SQL still grows with authorization and delivery. A consumer's notification hooks can add more.
* Selection preflights now query settings, contacts and past membership by type and chunk. The writes, final checks under lock and model events still scale with the number submitted. Attachments also require one message per file.

Large member and one-day message windows have constant statement counts for the same graph. The primary run showed an additional restore query per day. A [follow-up](23-livewire-database-access.md) in the shared checkout found that separate work on MessageWindow removed this growth. Distinct class batches, pagination and lock-bound checks are tracked separately from avoidable per-item reads. The scale profiles are individual observations on synthetic rows, with methods and sizes in [ScaleTest](../../../tests/Performance/ScaleTest.php).

[Phase 06 contents](README.md)
