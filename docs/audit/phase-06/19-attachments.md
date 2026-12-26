# 19 · Attachments, media and download checks

| Workload | Before SQL / models | After SQL / models |
| --- | --- | --- |
| small · group chat: download attachment | 16 / 36 | 9 / 14 |
| large · group chat: download attachment | 16 / 36 | 9 / 14 |

| Workload | Before SQL / models | After SQL / models |
| --- | --- | --- |
| attachments · 0 | 15 / 17 | 13 / 17 |
| attachments · 1 | 15 / 18 | 13 / 18 |
| attachments · 5 | 15 / 22 | 13 / 22 |
| attachments · 10 | 15 / 27 | 13 / 27 |
| send files · 1 | 21 / 14 | 18 / 11 |
| send files · 5 | 37 / 30 | 26 / 19 |
| send files · 10 | 57 / 49 | 36 / 28 |

The attachment series varies how many of ten messages carry a file. The send series varies the upload count in one operation. Replies and visible messages share a metadata batch even when a parent appears twice. A renderless download still resolves its attachment, verifies current authorization and obtains the configured stream. It no longer constructs a display graph for all visible messages. Stream contents are excluded from the byte comparison.

Group cover queries are confined to groups. On deletion the model uses the attachment relation directly, allowing an eager-loaded null or instance to avoid a second existence probe. The job still deletes through the model. The settings disk, protected routing, thumbnail fallback and model casts remain available. Synthetic attachment and thumbnail checks cover the budget and access behavior. External storage performance and optional image transformation costs were outside this SQL measurement.

[Phase 06 contents](README.md)
