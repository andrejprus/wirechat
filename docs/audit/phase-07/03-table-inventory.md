# 03 · Tables and relationships

[Table details](tables.json) maps every physical table to the model, creation and later migrations, workload, retention, test and per-engine index list. Logical names below omit the configured package and connection prefixes.

| Table | Columns | Role | Principal pressure |
| --- | ---: | --- | --- |
| conversations | 7 | Private, self and group threads | Activity writes, membership-filtered paging |
| participants | 14 | Polymorphic identities and state | Active roster, frequent reads and marker updates |
| messages | 11 | Ordered thread history | Inserts, boundaries, visibility, replies and unread ranges |
| actions | 9 | Actor-specific facts | Exclusions inside correlated subqueries |
| attachments | 11 | Message files and group covers | Batched morph lookup and file cleanup |
| groups | 15 | Permissions and profile | Parent resolution and membership administration |
| invites | 17 | Panel links and limits | Token lookup, use, revocation and expiry |
| join_requests | 13 | Review queue and history | Target/status counts and newest-first pages |
| message_requests | 13 | First contact | Two identity branches and conversation status |
| message_reactions | 6 | Optional per-user reaction | Replace, remove and batch load |
| settings | 6 | Owner-specific preferences | Lookup and upsert |

## Relationship diagram

Solid lines are physical constraints. Dotted lines illustrate representative application associations. Polymorphic targets can be customized. The group cardinality shown is the physical allowance, although the model reads one group.

```mermaid
erDiagram
    CONVERSATIONS ||--o{ PARTICIPANTS : contains
    CONVERSATIONS ||--o{ MESSAGES : contains
    PARTICIPANTS ||--o{ MESSAGES : authors
    MESSAGES o|--o{ MESSAGES : parent
    MESSAGES ||--o{ MESSAGE_REACTIONS : receives
    PARTICIPANTS ||--o{ MESSAGE_REACTIONS : reacts
    CONVERSATIONS o|--o{ MESSAGE_REQUESTS : links
    CONVERSATIONS ||..o{ GROUPS : describes
    GROUPS ||..o{ INVITES : inviteable
    GROUPS ||..o{ JOIN_REQUESTS : joinable
    INVITES o|..o{ JOIN_REQUESTS : source
    MESSAGES o|..o{ ATTACHMENTS : files
    GROUPS o|..o{ ATTACHMENTS : cover
    MESSAGES o|..o{ ACTIONS : actionable
    PARTICIPANTS o|..o{ ACTIONS : actor
    HOST_IDENTITY ||..o{ PARTICIPANTS : joins
    HOST_IDENTITY ||..o| SETTINGS : owns
    HOST_IDENTITY ||..o{ MESSAGE_REQUESTS : sends
```

`HOST_IDENTITY` is an external model, not an installed table. `users`, `admins` and `password_reset_tokens` belong only to the surrounding application. The Eloquent model names are overrideable. The catalog fixture used defaults, while the [connection tests](../../../tests/Feature/Database/IndexConnectionTest.php) exercise replacement participant and join-request tables.
