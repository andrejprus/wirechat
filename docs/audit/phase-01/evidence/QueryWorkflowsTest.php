<?php

/**
 * Audit evidence (Phase 01): measured query inventory of the chat workflows on
 * in-memory SQLite with foreign keys on. Writes workflows.json (no bindings).
 *   AUDIT_OUT=<dir> vendor/bin/pest tests/Audit/QueryWorkflowsTest.php
 */

require_once __DIR__.'/QueryAuditCase.php';

use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Wirechat\Wirechat\Facades\Wirechat;
use Wirechat\Wirechat\Jobs\DeleteConversationJob;
use Wirechat\Wirechat\Jobs\DeleteExpiredMessagesJob;
use Wirechat\Wirechat\Jobs\NotifyParticipants;
use Wirechat\Wirechat\Livewire\Chat\Chat;
use Wirechat\Wirechat\Livewire\Chat\Group\Info;
use Wirechat\Wirechat\Livewire\Chat\Group\Join\Lobby;
use Wirechat\Wirechat\Livewire\Chat\Group\Join\Requests as JoinRequests;
use Wirechat\Wirechat\Livewire\Chat\Group\Members\AddMembers;
use Wirechat\Wirechat\Livewire\Chat\Group\Members\Banned;
use Wirechat\Wirechat\Livewire\Chat\Group\Members\Members;
use Wirechat\Wirechat\Livewire\Chat\Group\Members\PastMembers;
use Wirechat\Wirechat\Livewire\Chat\Info as ChatInfo;
use Wirechat\Wirechat\Livewire\Chats\Chats;
use Wirechat\Wirechat\Livewire\Chats\Requests;
use Wirechat\Wirechat\Livewire\New\Chat as NewChat;
use Wirechat\Wirechat\Livewire\New\Group as NewGroup;

uses(QueryAuditCase::class);

it('records every workflow', function (string $name) {
    Storage::fake(Wirechat::storage()->disk());
    testPanelProvider()->attachments()->groups()->createChatAction()->createGroupAction()->groupInvitations()
        ->deleteChatAction()->clearChatAction()->deleteMessageActions()->editMessageAction()->messageReactions()
        ->downloadAttachmentAction()->maxGroupMembers(1000)->registerRoutes(true);
    Queue::fake();
    Rec::boot();

    $d = aseed(chats: 25, members: 12, messages: 45);
    ['me' => $me, 'private' => $private, 'group' => $group, 'peers' => $peers, 'people' => $people] = $d;
    $as = function (User $u) {
        test()->actingAs(User::findOrFail($u->id));
        cache()->flush();
    };
    $as($me);
    $chats = fn () => Livewire::test(Chats::class);
    $g = fn () => Livewire::test(Chat::class, ['conversation' => $group->id]);
    $p = fn () => Livewire::test(Chat::class, ['conversation' => $private->id]);
    $lastOf = fn ($c, $mine = null) => Wirechat::messageModelClass()::withoutGlobalScopes()->where('conversation_id', $c->id)
        ->when($mine !== null, fn ($q) => $q->where('participant_id', $mine))->latest('id')->firstOrFail();
    $msgEvent = fn ($m) => ['message' => ['id' => $m->id, 'conversation_id' => $m->conversation_id, 'participant_id' => $m->participant_id]];
    $peerMessage = function () use ($group, $d) {
        return amsg($group, $d['participants'][1], now()->addSecond());
    };
    $newcomers = fn (int $n) => collect(range(1, $n))->map(function ($i) use ($me) {
        $u = au("Newcomer $i");
        $me->createConversationWith($u);

        return $u;
    });
    $invite = fn () => $group->group->inviteLinks()->create(['panel_id' => 'test', 'token' => str_repeat('q', 22), 'created_by_id' => $me->id, 'created_by_type' => $me->getMorphClass(), 'is_primary' => true]);

    $run = null;
    switch ($name) {
        case 'chats.initial': $run = fn () => $chats();
            break;
        case 'chats.loadMore': $c = $chats();
            $run = fn () => $c->call('loadMore');
            break;
        case 'chats.refresh': $c = $chats();
            $run = fn () => $c->call('$refresh');
            break;
        case 'chats.notifyRefresh': $c = $chats();
            $run = fn () => $c->call('refreshComponent', []);
            break;
        case 'chats.search': $c = $chats();
            $run = fn () => $c->set('search', 'Peer 1');
            break;
        case 'chat.open.private': $run = fn () => $p();
            break;
        case 'chat.open.group': $run = fn () => $g();
            break;
        case 'chat.refresh': $c = $g();
            $run = fn () => $c->call('$refresh');
            break;
        case 'chat.recent': $c = $g();
            $run = fn () => $c->call('loadLatestWindow');
            break;
        case 'chat.older': $c = $g();
            $run = fn () => $c->call('loadOlder');
            break;
        case 'chat.jump':
            $c = $g();
            $first = Wirechat::messageModelClass()::withoutGlobalScopes()->where('conversation_id', $group->id)->orderBy('created_at')->skip(5)->first();
            $run = fn () => $c->call('jumpToMessage', $first->id);
            break;
        case 'chat.newer':
            $c = $g();
            $first = Wirechat::messageModelClass()::withoutGlobalScopes()->where('conversation_id', $group->id)->orderBy('created_at')->skip(5)->first();
            $c->call('jumpToMessage', $first->id);
            $run = fn () => $c->call('loadNewer');
            break;
        case 'send.text': $c = $g()->set('body', 'hello');
            $run = fn () => $c->call('sendMessage');
            break;
        case 'send.5attachments':
            $c = $g()->set('media', collect(range(1, 5))->map(fn ($i) => UploadedFile::fake()->image("p$i.png", 40, 40))->all());
            $run = fn () => $c->call('sendMessage');
            break;
        case 'send.reply':
            $c = $g()->call('setReply', encrypt($lastOf($group)->id))->set('body', 'reply');
            $run = fn () => $c->call('sendMessage');
            break;
        case 'react': $c = $g();
            $id = encrypt($lastOf($group)->id);
            $run = fn () => $c->call('reactToMessage', $id, '👍');
            break;
        case 'unreact': $c = $g();
            $id = encrypt($lastOf($group)->id);
            $c->call('reactToMessage', $id, '👍');
            $run = fn () => $c->call('reactToMessage', $id, '👍');
            break;
        case 'edit':
            $c = $g();
            $mine = $lastOf($group, $d['participants'][0]);
            $id = encrypt($mine->id);
            $c->call('startEditingMessage', $id)->set('editBody', 'edited');
            $run = fn () => $c->call('updateMessage');
            break;
        case 'markRead': $run = fn () => $group->markAsRead();
            break;
        case 'unread.total': $run = fn () => Wirechat::conversationModelClass()::getTotalUnreadCountFor(auth()->user());
            break;
        case 'unread.userHelper': $run = fn () => auth()->user()->getUnreadCount();
            break;
        case 'search.newChat': $c = Livewire::test(NewChat::class);
            $run = fn () => $c->set('search', 'Peer 1');
            break;
        case 'search.members': $c = Livewire::test(Members::class, ['conversation' => $group]);
            $run = fn () => $c->set('search', 'Member 1');
            break;
        case 'search.pastMembers': $c = Livewire::test(PastMembers::class, ['conversation' => $group]);
            $run = fn () => $c->set('search', 'Past');
            break;
        case 'search.banned': $c = Livewire::test(Banned::class, ['conversation' => $group]);
            $run = fn () => $c->set('search', 'Past');
            break;
        case 'search.addMembers': $newcomers(5);
            $c = Livewire::test(AddMembers::class, ['conversation' => $group]);
            $run = fn () => $c->set('search', 'Newcomer');
            break;
        case 'create.private':
            $u = au('Zed Fresh');
            $c = Livewire::test(NewChat::class)->set('search', 'Zed Fresh');
            $run = fn () => $c->call('createConversation', $u->id, $u->getMorphClass());
            break;
        case 'create.group':
            $us = $newcomers(5);
            $c = Livewire::test(NewGroup::class)->set('name', 'G2')->call('validateDetails')->set('search', 'Newcomer');
            foreach ($us as $u) {
                $c->call('toggleMember', $u->id, $u->getMorphClass());
            }
            $run = fn () => $c->call('create');
            break;
        case 'members.add5':
            $us = $newcomers(5);
            $c = Livewire::test(AddMembers::class, ['conversation' => $group])->set('search', 'Newcomer');
            foreach ($us as $u) {
                $c->call('toggleMember', $u->id, $u->getMorphClass());
            }
            $run = fn () => $c->call('save');
            break;
        case 'members.remove':
            $c = Livewire::test(Members::class, ['conversation' => $group]);
            $run = fn () => $c->call('removeFromGroup', $d['participants'][2]);
            break;
        case 'members.ban':
            $c = Livewire::test(Members::class, ['conversation' => $group]);
            $run = fn () => $c->call('banMember', $d['participants'][2]);
            break;
        case 'group.leave': $as($people[0]);
            $c = $g();
            $run = fn () => $c->call('exitConversation');
            break;
        case 'chat.clear': $c = $p();
            $run = fn () => $c->call('clearConversation');
            break;
        case 'chat.delete.oneSide': $c = $p();
            $run = fn () => $c->call('deleteConversation');
            break;
        case 'chat.delete.bothSides':
            $as($peers[0]);
            $p()->call('deleteConversation');
            $as($me);
            Carbon::setTestNow(now()->addMinute());
            $c = $p();
            $run = fn () => $c->call('deleteConversation');
            break;
        case 'message.deleteForMe': $c = $p();
            $id = encrypt($lastOf($private)->id);
            $run = fn () => $c->call('deleteForMe', $id);
            break;
        case 'message.deleteForEveryone': $c = $g();
            $id = encrypt($lastOf($group, $d['participants'][0])->id);
            $run = fn () => $c->call('deleteForEveryone', $id);
            break;
        case 'broadcast.messageCreated': $c = $g();
            $m = $peerMessage();
            $run = fn () => $c->call('appendNewMessage', $msgEvent($m));
            break;
        case 'broadcast.messageDeleted': $c = $g();
            $m = $peerMessage();
            $run = fn () => $c->call('removeDeletedMessage', $msgEvent($m));
            break;
        case 'broadcast.messageChanged': $c = $g();
            $m = $lastOf($group);
            $run = fn () => $c->call('refreshChangedMessage', $msgEvent($m));
            break;
        case 'group.info': $run = fn () => Livewire::test(Info::class, ['conversation' => $group]);
            break;
        case 'chat.info': $run = fn () => Livewire::test(ChatInfo::class, ['conversation' => $private]);
            break;
        case 'members.open': $run = fn () => Livewire::test(Members::class, ['conversation' => $group]);
            break;
        case 'download.livewire': $c = $g();
            $run = fn () => $c->call('download', encrypt($d['attachment']->id));
            break;
        case 'preview.attachmentRoute':
            config()->set('wirechat.storage.protect_attachments', true);
            $url = $d['attachment']->fresh()->url;
            $run = function () use ($url) {
                test()->get($url)->assertOk();
            };
            break;
        case 'joinRequests.open':
        case 'joinRequests.approveAll':
            $group->group->update(['admins_must_approve_new_members' => true]);
            foreach (range(1, 10) as $i) {
                $group->group->requestToJoin(au("Asker $i"));
            }
            if ($name === 'joinRequests.open') {
                $run = fn () => Livewire::test(JoinRequests::class, ['conversation' => $group]);
                break;
            }
            $c = Livewire::test(JoinRequests::class, ['conversation' => $group]);
            $run = fn () => $c->call('approveAll');
            break;
        case 'invite.lobbyJoin':
            $inv = $invite();
            $as(au('Outsider'));
            $c = Livewire::test(Lobby::class, ['token' => $inv->token, 'panel' => 'test']);
            $run = fn () => $c->call('proceed');
            break;
        case 'messageRequest.send':
            testPanelProvider()->messageRequests();
            $u = au('Stranger');
            $run = fn () => auth()->user()->sendMessageRequestTo($u);
            break;
        case 'messageRequests.drawer':
            testPanelProvider()->messageRequests();
            foreach (range(1, 10) as $i) {
                $s = au("Req $i");
                $s->sendMessageRequestTo($me);
            }
            $as($me);
            $run = fn () => Livewire::test(Requests::class);
            break;
        case 'job.notifyParticipants':
            $m = $lastOf($group, $d['participants'][0]);
            $m->created_at = now();
            $m->saveQuietly();
            $job = new NotifyParticipants($group, $m->fresh(), 'test');
            $run = fn () => $job->handle();
            break;
        case 'job.deleteConversation':
            $job = new DeleteConversationJob($group, 'test');
            $run = fn () => $job->handle();
            break;
        case 'job.deleteExpired':
            foreach (Wirechat::conversationModelClass()::all() as $cv) {
                $cv->forceFill(['disappearing_duration' => 3600, 'disappearing_started_at' => '2026-01-01'])->saveQuietly();
            }
            auth()->logout();
            $job = new DeleteExpiredMessagesJob;
            $run = fn () => $job->handle();
            break;
    }

    $result = Rec::run($run);

    $out = getenv('AUDIT_OUT').'/workflows.json';
    $all = is_file($out) ? json_decode(file_get_contents($out), true) : ['workflows' => [], 'plans' => []];
    $all['workflows'][$name] = $result;
    $all['plans'] = $all['plans'] + Rec::$plans;
    file_put_contents($out, json_encode($all, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES)."\n");
    expect($result['error'])->toBeNull();
})->with([
    'chats.initial', 'chats.loadMore', 'chats.refresh', 'chats.notifyRefresh', 'chats.search',
    'chat.open.private', 'chat.open.group', 'chat.refresh', 'chat.recent', 'chat.older', 'chat.newer', 'chat.jump',
    'send.text', 'send.5attachments', 'send.reply', 'react', 'unreact', 'edit', 'markRead', 'unread.total', 'unread.userHelper',
    'search.newChat', 'search.members', 'search.pastMembers', 'search.banned', 'search.addMembers',
    'create.private', 'create.group', 'members.add5', 'members.remove', 'members.ban', 'group.leave',
    'chat.clear', 'chat.delete.oneSide', 'chat.delete.bothSides', 'message.deleteForMe', 'message.deleteForEveryone',
    'broadcast.messageCreated', 'broadcast.messageDeleted', 'broadcast.messageChanged',
    'group.info', 'chat.info', 'members.open', 'download.livewire', 'preview.attachmentRoute',
    'joinRequests.open', 'joinRequests.approveAll', 'invite.lobbyJoin', 'messageRequest.send', 'messageRequests.drawer',
    'job.notifyParticipants', 'job.deleteConversation', 'job.deleteExpired',
]);
