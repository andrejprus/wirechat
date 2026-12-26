# 03 · Relationship map and required keys

The runtime map includes inherited and trait methods. Dynamic targets resolve through the application's morph map. The graph summarizes the hot paths. [relationships.json](relationships.json) includes the method location, foreign table, both pivot keys, removed scopes, connection and eager loading.

```mermaid
flowchart LR
  Account["User / Admin"] -->|morph pivot| Participant
  Conversation -->|group| Group
  Conversation -->|participants| Participant
  Conversation -->|messages and lastMessage| Message
  Conversation -->|messageRequests| MessageRequest
  Message -->|participant| Participant
  Participant -->|participantable| Account
  Message -->|parent| Message
  Message -->|attachment| Attachment
  Group -->|cover| Attachment
  Message -->|reactions| MessageReaction
  MessageReaction --> Participant
  Group --> Invite
  Group --> JoinRequest
  Action -->|actor and actionable| Participant
  Action -->|actionable| Message
```

| Relation | Kind | Target | Foreign key | Type or other pivot | Owner or local |
| --- | --- | --- | --- | --- | --- |
| Admin.conversations | MorphToMany | Conversation | participantable_id | participantable_type | id |
| Admin.wirechatSettings | MorphOne | Setting | owner_id | owner_type | id |
| User.conversations | MorphToMany | Conversation | participantable_id | participantable_type | id |
| User.wirechatSettings | MorphOne | Setting | owner_id | owner_type | id |
| Action.actionable | MorphTo | morph map or stored type | actionable_id | actionable_type | id |
| Action.actor | MorphTo | morph map or stored type | actor_id | actor_type | id |
| Attachment.attachable | MorphTo | morph map or stored type | attachable_id | attachable_type | — |
| Conversation.participants | HasMany | Participant | conversation_id | — | id |
| Conversation.messages | HasMany | Message | conversation_id | — | id |
| Conversation.lastMessage | HasOne | Message | conversation_id | — | id |
| Conversation.messageRequests | HasMany | MessageRequest | conversation_id | — | id |
| Conversation.pendingMessageRequests | HasMany | MessageRequest | conversation_id | — | id |
| Conversation.receiverParticipant | HasOne | Participant | conversation_id | — | id |
| Conversation.authParticipant | HasOne | Participant | conversation_id | — | id |
| Conversation.group | HasOne | Group | conversation_id | — | id |
| Conversation.actions | MorphMany | Action | actionable_id | actionable_type | id |
| Group.conversation | BelongsTo | Conversation | conversation_id | — | id |
| Group.cover | MorphOne | Attachment | attachable_id | attachable_type | id |
| Group.inviteLinks | MorphMany | Invite | inviteable_id | inviteable_type | id |
| Group.joinRequests | MorphMany | JoinRequest | joinable_id | joinable_type | id |
| Group.pendingJoinRequests | MorphMany | JoinRequest | joinable_id | joinable_type | id |
| Invite.inviteable | MorphTo | morph map or stored type | inviteable_id | inviteable_type | — |
| Invite.createdBy | MorphTo | morph map or stored type | created_by_id | created_by_type | — |
| JoinRequest.joinable | MorphTo | morph map or stored type | joinable_id | joinable_type | — |
| JoinRequest.requester | MorphTo | morph map or stored type | requester_id | requester_type | — |
| JoinRequest.invite | BelongsTo | Invite | invite_id | — | id |
| JoinRequest.reviewedBy | MorphTo | morph map or stored type | reviewed_by_id | reviewed_by_type | — |
| Message.conversation | BelongsTo | Conversation | conversation_id | — | id |
| Message.participant | BelongsTo | Participant | participant_id | — | id |
| Message.reactions | HasMany | MessageReaction | message_id | — | id |
| Message.attachment | MorphOne | Attachment | attachable_id | attachable_type | id |
| Message.parent | BelongsTo | Message | reply_id | — | id |
| Message.reply | HasOne | Message | reply_id | — | id |
| Message.actions | MorphMany | Action | actionable_id | actionable_type | id |
| MessageReaction.message | BelongsTo | Message | message_id | — | id |
| MessageReaction.participant | BelongsTo | Participant | participant_id | — | id |
| MessageRequest.conversation | BelongsTo | Conversation | conversation_id | — | id |
| MessageRequest.sender | MorphTo | morph map or stored type | sender_id | sender_type | — |
| MessageRequest.recipient | MorphTo | morph map or stored type | recipient_id | recipient_type | — |
| MessageRequest.reviewedBy | MorphTo | morph map or stored type | reviewed_by_id | reviewed_by_type | — |
| Participant.participantable | MorphTo | morph map or stored type | participantable_id | participantable_type | — |
| Participant.messages | HasMany | Message | participant_id | — | id |
| Participant.latestMessage | HasOne | Message | participant_id | — | id |
| Participant.conversation | BelongsTo | Conversation | conversation_id | — | id |
| Participant.actions | MorphMany | Action | actionable_id | actionable_type | id |
| Participant.performedActions | MorphMany | Action | actor_id | actor_type | id |
| Setting.owner | MorphTo | morph map or stored type | owner_id | owner_type | — |

The owning conversation is identified by `conversation_id` even when the class name changes. Explicit keys on messages and the legacy participant relations protect subclasses from Laravel's inferred foreign name. Parent replies intentionally include trashed parents. The visible last message remains a scoped one-of-many on `created_at` and `id`. Relationship return annotations describe the configured base types for Larastan. No global `$with` list was added.

[Phase 06 contents](README.md)
