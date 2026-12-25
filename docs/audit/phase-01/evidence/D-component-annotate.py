"""Adds hand-checked annotations to the reflection inventory and prints the markdown component tables.
Usage: python3 D-component-annotate.py components.raw.json components.json tables.md"""
import json, sys
P='Wirechat\\Wirechat\\Livewire\\'
# class -> (feature, purpose, authorization, data/queries, client side / realtime)
A={
 'Chat\\Chat':('chat','Open conversation: window of messages, composer, message actions, request accept/dismiss','mount: auth + Access::viewChat (Chat.php:1659); hydrate re-checks viewChat (2034-2052); each action re-checks','window queries (1286-1605), canLoad flags 2x exists (1263-1281); unbounded window','Echo: MessageCreated/Deleted (#[On]), MessageUpdated/ReactionUpdated/RequestUpdated (getListeners); x-wirechat::live; scroll Alpine in body.blade.php'),
 'Chat\\Drawer':('chat','Host for chat side drawers','only ModalComponent subclasses may be mounted; panel check left to the child','none','ChatDrawer() Alpine; events openChatDrawer/closeChatDrawer'),
 'Chat\\Info':('chat','Private/self chat details, delete chat','membership in mount and on every hydrate (ReauthorizesDialog)','participants.participantable','-'),
 'Chat\\Group\\Info':('group','Group profile: name, description, photo, delete, exit','membership per request; Access::group editGroupInfo/deleteGroup','loadCount(participants), participant(), pending request count per render','x-wirechat::live (info, members, permissions, join-requests)'),
 'Chat\\Group\\Permissions':('group','Group permission switches','mount: managePermissions; updating(): re-checks inside a transaction with a locked participant; no per-request hydrate re-check','group row','x-wirechat::live'),
 'Chat\\Group\\Members\\Members':('group','Member list, role changes, remove/ban, start DM','membership per request; manageMembers/manageAdmins per action','pages of perPage=10, excluding loaded ids; role CASE ordering','x-wirechat::live (throttle x2); member menu Alpine'),
 'Chat\\Group\\Members\\AddMembers':('group','Search and add members','Access::group addMembers per request','panel user search; participants of results in one query','show-member-limit-error browser event'),
 'Chat\\Group\\Members\\PastMembers':('group','Exited/removed/banned history','manageMembers','offset pagination over updated_at, then PHP filter (PastMembers.php)','x-wirechat::live'),
 'Chat\\Group\\Members\\Banned':('group','Banned members, lift ban','manageMembers per action','all banned rows with get(), no limit','x-wirechat::live'),
 'Chat\\Group\\Join\\Lobby':('invite','Invite preview and join / request to join','invite token scoped to panel, isActive; join re-checks under lock','invite, group, 6 member preview','x-wirechat::live on own participant channel'),
 'Chat\\Group\\Join\\Requests':('invite','Admin review of join requests, bulk actions','manageJoinRequests per request and action','visible window +5; approveAll chunkById(100)','dispatches wirechat-join-requests-banner-updated'),
 'Chat\\Group\\Links\\Links':('invite','Primary invite link, reset','inviteViaLink; manageInvites for reset','fresh group + invite per render','x-wirechat::live'),
 'Chat\\Group\\Links\\ListLinks':('invite','Additional invite links','authorizeAccess() in mount, loadMore and render','take(perPage+1), perPage +10','refreshGroupInvites'),
 'Chat\\Group\\Links\\Create':('invite','New invite link','manageInvites','insert with unique-token retry','slider Alpine'),
 'Chat\\Group\\Links\\Show':('invite','Single link details, revoke','manageInvites in mount, per request and on revoke; invite must belong to group and panel','one invite','clipboard Alpine'),
 'Chat\\Group\\Links\\Send':('invite','Send the link to users as messages','authorizeSendAccess() per request and action','per recipient: conversation, participant, message, broadcast, job (sequential, rate limited)','refresh-chats to Chats'),
 'Chats\\Chats':('list','Conversation list, search, cursor paging','auth in mount; panel access on hydrate; membership filter on every render','ids in state, models re-queried per render; unread subquery','Echo NotifyParticipant/MessageRequestUpdated; x-wirechat::live; scroll Alpine'),
 'Chats\\ChatsDrawer':('list','Host for chat-list drawers','only ModalComponent subclasses','none','ChatListDrawer() Alpine'),
 'Chats\\Requests':('list','Incoming/outgoing message requests','auth + panel flag; rows filtered to own requests','two unbounded get() computed lists','Echo MessageRequestUpdated/NotifyParticipant; refresh-requests'),
 'Chats\\Settings\\Index':('settings','Settings menu','SettingsPage::mount','none','-'),
 'Chats\\Settings\\Notifications':('settings','Notification toggles','own settings only; master switch re-read from storage','user settings','-'),
 'Chats\\Settings\\SecurityPrivacy':('settings','Group-add and read-receipt toggles','own settings only','user settings','-'),
 'Chats\\Settings\\SettingsPage':('settings','Abstract base of the settings pages','auth and settings availability','-','-'),
 'Concerns\\ModalComponent':('shared','Abstract base of everything mounted by modal/drawer hosts; jsonSerialize() returns null','none itself','-','closeWirechatModal/closeChatDrawer/closeChatListDrawer'),
 'Modals\\Modal':('shell','Global modal host','only ModalComponent subclasses; client arguments are route-bound and the child authorizes','route-model binding per model argument','WirechatModal() Alpine; openWirechatModal/closeWirechatModal'),
 'New\\Chat':('new','Search users, open a chat or request','panel createChatAction per request; canSendMessageTo; rate limit chats','panel user search','debounced search'),
 'New\\Group':('new','Create group with members','panel groups + createGroupAction + Access::createGroups per request','transaction around createGroup + addParticipant','show-member-limit-error'),
 'Pages\\Chat':('shell','Full-page layout: list + chat','route middleware; mount: auth + Access::viewChat','conversation lookup','-'),
 'Pages\\Chats':('shell','Full-page list layout','route middleware + HasPanel','none','-'),
 'Widgets\\Wirechat':('shell','Embeddable widget: list + one chat','auth; empty div without panel access; widgetComponents Locked','none; Chat authorizes itself','ChatWidget() Alpine; open-chat/close-chat'),
}
abstract={'Concerns\\ModalComponent','Chats\\Settings\\SettingsPage'}
raw,out,md=sys.argv[1:4]
d=json.load(open(raw))
for c in d['components']:
    k=c['class'].replace(P,'')
    f,p,az,q,cs=A[k]
    c['abstract']=k in abstract
    c['annotation']={'feature':f,'purpose':p,'authorization':az,'queries':q,'clientAndRealtime':cs,'status':'STATIC_ANALYSIS_ONLY'}
    c['queryString']=[]
    c['applicationCache']='send-retry lock/key only (Chat::sendWithRetryProtection)' if k=='Chat\\Chat' else None
d['notes']={'reflection':'properties, methods, attributes, listeners, hooks, traits','regex':'aliases, views, childComponents, referencedBy, dispatches, authorizationCalls, tests (heuristic: a test that names the class or an alias)','hand':'annotation.*'}
json.dump(d,open(out,'w'),indent=1)
rows=[]
order=['shell','chat','list','group','invite','new','settings','shared']
for f in order:
    rows.append(f'\n### {f}\n\n| Class (alias) | Lines | Public props / locked | Listeners | Tests* | Purpose; authorization | Queries; client/realtime |\n|---|---|---|---|---|---|---|')
    for c in d['components']:
        a=c['annotation']
        if a['feature']!=f: continue
        pub=[x for x in c['properties'] if x['visibility']=='public' and x['name']!='paginators']
        ls=', '.join(f"{l['method']}" for l in c['listeners'])+(' +getListeners' if c['dynamicListeners'] else '')
        al=c['aliases'][0] if c['aliases'] else 'abstract'
        more=f' +{len(c["aliases"])-1} legacy' if len(c['aliases'])>1 else ''
        rows.append(f"| `{c['class'].replace(P,'')}` (`{al}`{more}) | {c['lines']} | {len(pub)} / {sum(x['locked'] for x in pub)} | {ls or '-'} | {len(c['tests'])} | {a['purpose']}. {a['authorization']} | {a['queries']}. {a['clientAndRealtime']} |")
open(md,'w').write('\n'.join(rows))
cs=d['components']
pubs=[x for c in cs for x in c['properties'] if x['visibility']=='public' and x['name']!='paginators']
print('classes',len(cs),'abstract',sum(c['abstract'] for c in cs),'aliases',sum(len(c['aliases']) for c in cs),'public',len(pubs),'locked',sum(x['locked'] for x in pubs))
