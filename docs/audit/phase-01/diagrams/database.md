# Database diagrams

Baseline `b7e36f4`. All names are existing ones. Solid lines in the ER diagram are database foreign keys; dotted lines are application-level references without a constraint.

## ER (table prefix `wirechat_` omitted)

```mermaid
erDiagram
    conversations ||--o{ participants : "FK cascade"
    conversations ||--o{ messages : "FK cascade"
    conversations |o--o{ message_requests : "FK set null"
    participants ||--o{ messages : "FK cascade"
    participants ||--o{ message_reactions : "FK cascade"
    messages ||--o{ message_reactions : "FK cascade"
    messages |o--o{ messages : "reply_id FK set null"
    conversations ||..o| groups : "conversation_id"
    messages ||..o| attachments : "attachable"
    groups ||..o| attachments : "attachable (cover)"
    groups ||..o{ invites : "inviteable"
    groups ||..o{ join_requests : "joinable"
    invites |o..o{ join_requests : "invite_id"
    messages ||..o{ actions : "actionable"
    participants ||..o{ actions : "actionable or actor"
    users ||..o{ participants : "participantable"
    users ||..o| settings : "owner"
```

## Eloquent relationships

```mermaid
classDiagram
    Conversation "1" --> "*" Participant : participants()
    Conversation "1" --> "*" Message : messages()
    Conversation "1" --> "0..1" Message : lastMessage()
    Conversation "1" --> "0..1" Group : group()
    Conversation "1" --> "*" MessageRequest : messageRequests()
    Participant "*" --> "1" Model : participantable()
    Message "*" --> "1" Participant : participant()
    Message "0..1" --> "0..1" Message : parent() / reply()
    Message "1" --> "0..1" Attachment : attachment()
    Message "1" --> "*" MessageReaction : reactions()
    Message "1" --> "*" Action : actions()
    Participant "1" --> "*" Action : actions() / performedActions()
    Group "1" --> "0..1" Attachment : cover()
    Group "1" --> "*" Invite : inviteLinks()
    Group "1" --> "*" JoinRequest : joinRequests()
```

## Unread counter lifecycle

No counter is stored. The number is derived on every read from `participants.conversation_read_at` and the message rows.

```mermaid
sequenceDiagram
    participant S as Chat::sendMessage (sender)
    participant DB as SQLite
    participant L as Chats (recipient list)
    participant C as Chat (recipient)
    S->>DB: persistSend(): insert messages, Conversation::touch()
    S-->>L: NotifyParticipants (queued) broadcasts NotifyParticipant
    L->>DB: Conversation::withUnreadCountFor / withUnreadExistsFor (correlated subquery per row)
    Note over L,DB: count where created_at > conversation_read_at (strictly, whole seconds)
    C->>DB: mount: finalizeConversationState() then Conversation::markAsRead()
    C->>DB: appendNewMessage(): markAsRead() while at the newest window
    C->>DB: loadNewer() reaching the end: markAsRead()
    C-->>L: dispatch refresh
```

`Conversation::getTotalUnreadCountFor()` (used by `getUnreadCount()`) is one join-and-count query over all of the user's conversations.
