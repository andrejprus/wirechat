# Architecture diagrams (all existing code at b7e36f4, nothing proposed)

## Package

```mermaid
flowchart LR
  Host[Host app: PanelProvider, User with InteractsWithWirechat] --> Reg[PanelRegistry]
  SP[WirechatServiceProvider] --> Routes[routes/web.php + channels.php]
  SP --> LW[Livewire: Chats, Chat, Group, Modal, Widgets]
  Reg --> Routes
  LW --> Access[Support\Access + Policies]
  LW --> Models[Models via WirechatService]
  Models --> DB[(wirechat_* tables)]
  LW --> Ev[Events: MessageCreated, NotifyParticipant]
  LW --> Jobs[Jobs\NotifyParticipants]
  Jobs --> Ev
  Ev --> Echo[Broadcaster]
```

## Provider registration

```mermaid
sequenceDiagram
  participant L as Laravel
  participant W as WirechatServiceProvider
  participant P as PanelProvider
  participant R as PanelRegistry
  L->>W: register() (config, singletons, scoped LiveUpdates)
  L->>P: register()
  P->>P: panel(Panel::make())
  P->>R: register(panel)
  L->>W: boot()
  W->>R: all() via routes/web.php
  W->>R: all() via routes/channels.php
```

## Panel resolution per request

```mermaid
flowchart TD
  A[Page route] -->|wirechat.setPanel| S[PanelRegistry::setCurrent]
  B[Livewire mount/hydrate] -->|HasPanel| S
  C[ShowAttachmentRequest] --> S
  S -->|unknown id| D[default panel]
  G[PanelRegistry::getCurrent] --> H{currentPanel set?}
  H -->|yes| I[currentPanel - also left over from an earlier request in a worker]
  H -->|no| D
  Q[Queued event/job] -->|InteractsWithPanel::resolvePanel| J[PanelRegistry::get id]
```
