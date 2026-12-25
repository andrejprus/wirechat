# Livewire component hierarchy (existing, b7e36f4)

Solid arrow: rendered child (`<livewire:...>`). Dotted arrow: mounted on an event by a host.

## Shells

```mermaid
flowchart TD
  PI[wirechat.pages.index] --> CS[wirechat.chats]
  PV[wirechat.pages.view] --> CS
  PV --> C[wirechat.chat]
  W[wirechat widget] --> CS
  W -. "open-chat" .-> C
  W --> D[wirechat.chat.drawer]
  C -->|full page only| D
  CS --> LD[wirechat.chats.drawer]
  M[wirechat.modal]
```

## Chat list and settings

```mermaid
flowchart TD
  CS[wirechat.chats] -. openChatListDrawer .-> LD[wirechat.chats.drawer]
  LD -.-> R[chats.requests]
  LD -.-> S[chats.settings]
  S -.-> N[settings.notifications]
  S -.-> SP[settings.security-privacy]
  CS -. openWirechatModal .-> M[wirechat.modal]
  M -.-> NC[new.chat]
  M -.-> NG[new.group]
  M -.-> L[chat.group.join.lobby]
```

## Group management and invites

```mermaid
flowchart TD
  D[wirechat.chat.drawer] -.-> I[chat.info]
  D -.-> GI[chat.group.info]
  D -. header banner .-> RQ[group.join.requests]
  GI -.-> ML[group.members.list]
  GI -.-> AM[group.members.add]
  GI -.-> P[group.permissions]
  GI -.-> LK[group.links.links]
  GI -.-> RQ
  ML -.-> PM[group.members.past]
  ML -.-> BM[group.members.banned]
  LK --> LL[group.links.list]
  LL -.-> CR[group.links.create]
  LL -.-> SH[group.links.show]
  LK -.-> SE[group.links.send]
```

Which host (drawer or modal) opens each dialog depends on the trigger component (`x-wirechat::actions.open-chat-drawer`, `open-modal`, `open-chats-drawer`).
