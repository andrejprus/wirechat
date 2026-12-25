# Component and event map

Commit `20c4713`, updated for the fixes up to `59a3c52`. Built from `dispatch()`, `#[On]`, `getListeners()`, `Livewire.dispatch/on`, `$dispatch`, `x-on`, and Echo calls. "Browser" means covered by code reading only.

## Component tree

```
Page: Pages\Chats (wirechat.pages.index)         Page: Pages\Chat (wirechat.pages.view)
  wirechat.chats                                   wirechat.chats
    wirechat.chats.drawer                            wirechat.chats.drawer
      requests | settings[.notifications|.security-privacy]
                                                   wirechat.chat
                                                     wirechat.chat.drawer (not in widget mode)
Widget: wirechat
  wirechat.chats (widget)
  wirechat.chat (one entry in $widgetComponents)
  wirechat.chat.drawer (shared)

wirechat.chat.drawer -> chat.info, chat.group.info, members.{list,add,past,banned}, permissions,
                        join.requests, links.links (-> links.list nested)
wirechat.modal (registered by the host layout / @wirechatAssets) -> new.chat, new.group, join.lobby,
                        links.{create,show,send}
```

Which dialog opens as modal or drawer is decided by the `actions.open-modal` / `actions.open-chat-drawer` call in the view. `Modal`, `Drawer`, `ChatsDrawer` accept any `ModalComponent` subclass.

Demo Blade pages `views/pages/{chats,chat}.blade.php` embed the same children.

## Livewire and browser events

| Event | Senders | Receivers | Note |
|---|---|---|---|
| `refresh` (targeted to chats) | Chat (send, like, delete, edit, incoming, request actions), Group\Info photo | Chats::refreshLoadedChats | Keeps the loaded depth |
| `refresh` (targeted to chat) | Group\Info::updatedPhoto | Chat (`#[On]` on class) | |
| `refresh` (untargeted) | Group\Info::updateGroupName, deletePhoto | Chat, Chats, Group\Info, Members, host listeners | Far wider than needed |
| `refresh` (self) | Members::makeAdmin, dismissAdmin (also when the role is already right), blockMember | Members | Second round trip |
| `hardRefresh` | none in package | Chats | Restarts at the first page; possible host API |
| `refresh-chats` | Links\Send; `@wirechatAssets` script on NotifyParticipant (web push on) | Chats::refreshChats | Duplicates the Echo listener |
| `refresh-requests` | `@wirechatAssets` script | Requests::refreshFromJs | Duplicates the Echo listener |
| `chat-deleted`, `chat-exited` | Chat, Chat\Info, Group\Info | Chats | |
| `refreshGroupInfo` | Join\Requests (twice in approveAll/dismissAll) | Group\Info | The render that follows recounts the members |
| `participantsCountUpdated` | Members, AddMembers | Group\Info | |
| `refreshGroupInvites` | Permissions, Links\Create, Links\Show | Links, ListLinks | Untargeted |
| `open-chat` | chat list rows, Widget::openChat | Wirechat widget (`#[On]` and Alpine `x-on:open-chat.window`), Chats Alpine | Widget receives it twice by design (server mount, client selection) |
| `openChatWidget` | none in package | Wirechat | Public entry for hosts |
| `close-chat` | Chat, Info, Group\Info, header buttons | widget Alpine | |
| `closeChatWidget` | none in package | Wirechat and widget `Livewire.on` | Public entry |
| `chat-opened` | chat view (`$wire.dispatch`) | Chats Alpine, one listener per list row | N row listeners duplicate the root one |
| `chat-closed` | widget Alpine | Chats Alpine, every row | same |
| `open-attachment` | none in package | Chat::jumpToMessage | Public entry |
| `openWirechatModal` | actions.open-modal, Chats x-init, Chat::handleOpenChat (`$this->js`) | Modal | |
| `closeWirechatModal` | ModalComponent, close buttons | modal Alpine | |
| `openChatDrawer` / `openChatListDrawer` | actions components | Drawer / ChatsDrawer | |
| `closeChatDrawer`, `closeChatListDrawer` | ModalComponent, views, widget shell | drawer Alpine | |
| `destroyWirechatModal`, `destroyChatDrawer`, `destroyChatListDrawer`, `destroyChatWidget` | shell Alpine | matching shell | |
| `active*ComponentChanged` (4) | shells (PHP) | shell Alpine `Livewire.on` | |
| `closingModalOnEscape`, `closingModalOnClickAway`, `wireChatModalClosed`, `chatDrawerClosed`, `chatsDrawerClosed` | shell Alpine | none in package | Extension points |
| `scroll-bottom`, `scroll-to-message`, `older-loaded`, `focus-input-field` | Chat | Alpine `.window` in body/footer | `scroll-bottom` also from widget shell |
| `wirechat-toast` | many | toast component | |
| `show-member-limit-error` | New\Group, AddMembers | Alpine in the two views | |
| `wirechat-join-requests-banner-updated` | Join\Requests | chat header Alpine | Local browser only |

## Echo

| Channel (`{panel}.`) | Event | Class | Listener |
|---|---|---|---|
| `conversation.{id}` | MessageCreated (queued, messages queue) | conversation | Chat::appendNewMessage |
| same | MessageDeleted (now) | | Chat::removeDeletedMessage |
| same | MessageUpdated, MessageReactionUpdated (queued) | | Chat::refreshChangedMessage, only if the panel feature is on |
| `participant.{type}.{id}` | NotifyParticipant (now, sent by NotifyParticipants job) | | Chats::refreshComponent; Requests::refreshFromNotify; `@wirechatAssets` script (web push on) |
| same | MessageRequestUpdated (now) | | Chats::refreshComponent, Chat::handleMessageRequestUpdated, Requests::refreshRequests (panel has message requests) |

Other JS: chat view calls `resyncConversation()` on reconnect, `online` and tab visible (only when `hasBroadcasting()`).

- `MessageCreated`/`MessageDeleted` listeners are `#[On]` attributes and are registered even with `broadcasting(false)`; no sender checks `hasBroadcasting()` either. The flag only controls resync.
- Channel authorization (`routes/channels.php`) per panel and guard: conversation = panel access + `Access::viewChat`; participant = panel access + same key and morph type. It runs at subscribe time only, so a removed member keeps receiving ids until reload or until a listener bounces them.
- Payloads of conversation events are ids only. NotifyParticipant carries the message resource and is sent only to recipients that pass `canNotify()`. No payload differs per viewer within a conversation channel.
- `toOthers()` on MessageCreated, Updated, ReactionUpdated. MessageDeleted has none.
- Events are broadcast on the sender's panel only; a participant using another panel gets nothing.
