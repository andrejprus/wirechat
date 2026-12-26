# 09 · Composable scopes

| Model | Existing public methods |
| --- | --- |
| Action | `scopeWhereActor`, `scopeWithoutActor` |
| Conversation | `scopeWithLastMessageId`, `scopeWhereHasParticipant`, `scopeWithoutBlanks`, `scopeWithoutCleared`, `scopeWithoutDeleted`, `scopeWithDeleted`, `scopeWithUnreadCountFor`, `scopeWithUnreadExistsFor` |
| Invite | `scopeActive`, `scopePrimary`, `scopeAdditional` |
| JoinRequest | `scopePending`, `scopeAccepted`, `scopeDismissed`, `scopeWhereRequester` |
| Message | `scopeWhereIsNotOwnedBy` |
| MessageRequest | `scopePending`, `scopeAccepted`, `scopeDismissed`, `scopeWhereSender`, `scopeWhereRecipient`, `scopeWhereInvolvesPair` |
| Participant | `scopeWhereParticipantable`, `scopeWithExited`, `scopeWithoutParticipantable` |

An unrestricted built-in `whereHasParticipant` query starts from scoped membership keys. Queries that already have filters retain the correlated existence check. A model override keeps the relationship path. This avoids scanning unrelated dialogs during discovery and avoids rebuilding all memberships when checking a short page. The ID subquery cannot multiply conversations. User and type predicates stay paired.

Cleared and deleted date comparisons use grouped predicates and `whereColumn` for driver quoting and prefix handling. Unread and preview expressions add to existing selections. Sender and recipient status conditions are grouped by branch. Public scope signatures remain callable directly, including consumer subclasses. Converting to attribute-only protected scopes could break those calls.

Invite active, primary and additional scopes and status-specific join and message request scopes remain independent. Ownership still excludes messages through the participant relation. Testing by participant ID alone would change the handling of historical and polymorphic senders.

[Phase 06 contents](README.md)
