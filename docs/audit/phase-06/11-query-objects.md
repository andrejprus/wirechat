# 11 · Reusable read queries

| Class under `app/Queries` | Execution contract | Main callers |
| --- | --- | --- |
| `MessageHistory` | `before` and `after` return fresh scoped builders. `loadMissing` executes the chosen relation batches. | Latest, older, newer, jumps and render |
| `GroupMembership` | Execution at render checks the active page and supplies the current actor or resolves it separately. The group policy can reuse a complete parent. | Member list, add-members authorization |
| `ParticipantSearch` | `apply` adds a grouped literal substring predicate. The first call per connection and table reads schema metadata. | List, active, past and banned members |
| `UnreadMessages` | `inConversation` resolves the current scoped marker immediately and returns a constrained relation or null. `forAggregate` builds a fresh marker join without executing it. | Single count, collection, boolean, correlated indicators and total |

Each instance carries one conversation, actor or search. None shares a mutable builder across operations. Keeping the panel modifier and the composite cursor in Chats preserves the existing extension contract. `Conversation::loadListPreviews` handles a completed Eloquent collection. Group summaries stay on Group and invitation memoization stays in the scoped service.

The active checkout did not contain a prior query-object directory. These four extractions reduce repeated boundary, membership, aggregate and metadata operations. Single-use queries, authorization and lock scheduling remain with their current owner. The listing verification checks custom tables and aliased projections. Strict tests exercise limited and full graphs.

[Phase 06 contents](README.md)
