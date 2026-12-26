# 22 · Invitation lookups and lobby

| Workload | Before SQL / models | After SQL / models |
| --- | --- | --- |
| small · invite dialog (lobby): open | 12 / 18 | 8 / 15 |
| small · invite page: GET | 9 / 14 | 9 / 14 |
| large · invite dialog (lobby): open | 12 / 18 | 8 / 15 |
| large · invite page: GET | 9 / 14 | 9 / 14 |

| Workload | Before SQL / models | After SQL / models |
| --- | --- | --- |
| invite links · 1 | 20 / 12 | 17 / 12 |
| invite links · 10 | 65 / 57 | 17 / 30 |
| invite links · 50 | 265 / 257 | 17 / 110 |
| invite links · 100 | 515 / 507 | 17 / 209 |

InviteLookups keeps its Laravel `#[Scoped]` lifecycle. Token extraction depends on the panel route and the current message body. Preview entries are keyed by panel and token, including null results. The composer groups distinct eligible links in the visible bubbles. The lookup takes up to 250 missing tokens at once, uses the configured invite model and loads the actual target classes. Groups get a cover and a conversation with the participant count. A case variant that collides under a server collation is resolved through that database. Host preview overrides keep their own path.

The lobby avoids unused creator hydration. It uses the complete matching group as the conversation's inverse and retrieves a participant count once. Missing or invalid invitations remain unavailable. A new request or queue scope discards both positive and negative lookups. Tests exercise panel isolation, modified bodies, deleted links, missing previews, multiple group subclasses, non-group targets, access and counts.

100 tokens among 10,000 synthetic invites cost 0.951 ms on the initial panel lookup and 0.127 ms with planner statistics on the token unique index. A temporary panel-token pair used 356,352 additional page bytes and took 0.138 ms on that run. Preserve uniqueness and evaluate the engine statistics before adding another key.

[Phase 06 contents](README.md)
