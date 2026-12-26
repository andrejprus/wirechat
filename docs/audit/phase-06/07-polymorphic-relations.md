# 07 · Polymorphic identity and lookup boundaries

The actor is a pair of morph name and key. A participant record also belongs to one conversation. The mixed User and Admin tests deliberately reuse a numeric key. Membership discovery, ownership, unread markers, request recipients, removal actions, privacy and bulk selection all keep the type. The list shares a sender only by an exact participant key, conversation and connection for the built-in models. Unmatched actors still go through their scoped relation.

A batch of 50 participant records took two statements with one account type and three with two. The extra account query is required. Group, message and attachment targets have different keys and visibility rules. The invite graph uses `loadMorph` for the actual group classes, so an older link to a group subclass can resolve its cover and conversation. For accounts, plain `participantable` is sufficient. There is no common nested graph that would justify `morphWithCount`.

Wildcard type discovery remains on peer searches, where a consumer can register more types. The self path can use the known authenticated type. The two-connection search test proves that equal table names need separate column lists. Cross-database relationship joins still require a compatible database namespace. Conversation UUID support is independent of the integer columns used by package morphs. See [server checks](30-database-compatibility.md) for the action-key guard.

[Phase 06 contents](README.md)
