<?php

/**
 * Audit evidence (Phase 01): how queries, hydrated models and time grow with the
 * data at 1/10/50/100/500 records, with Model::preventLazyLoading (violations are
 * counted, not thrown). Timings are from a loaded machine. Writes growth.json.
 *   AUDIT_OUT=<dir> vendor/bin/pest tests/Audit/GrowthTest.php
 */

require_once __DIR__.'/QueryAuditCase.php';

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Wirechat\Wirechat\Facades\Wirechat;
use Wirechat\Wirechat\Jobs\DeleteConversationJob;
use Wirechat\Wirechat\Jobs\DeleteExpiredMessagesJob;
use Wirechat\Wirechat\Jobs\NotifyParticipants;
use Wirechat\Wirechat\Livewire\Chat\Chat;
use Wirechat\Wirechat\Livewire\Chat\Group\Info;
use Wirechat\Wirechat\Livewire\Chat\Group\Join\Requests as JoinRequests;
use Wirechat\Wirechat\Livewire\Chat\Group\Members\Banned;
use Wirechat\Wirechat\Livewire\Chat\Group\Members\Members;
use Wirechat\Wirechat\Livewire\Chat\Group\Members\PastMembers;
use Wirechat\Wirechat\Livewire\Chats\Chats;
use Wirechat\Wirechat\Livewire\Chats\Requests;

uses(QueryAuditCase::class);

it('measures growth', function (string $name, int $n) {
    Storage::fake(Wirechat::storage()->disk());
    testPanelProvider()->attachments()->groups()->groupInvitations()->messageReactions()->maxGroupMembers(100000);
    Queue::fake();
    Rec::boot();

    if ($name === 'banned.open' && $n === 500) {
        $this->markTestSkipped('Seeding 1000 removed members did not finish in 15 minutes on the loaded machine.');
    }

    $d = match ($name) {
        'chats.initial', 'chats.search', 'chats.loadAll' => aseed(chats: $n, members: 3, messages: 1, past: 0),
        'members.open', 'members.search', 'group.info', 'job.notifyParticipants' => aseed(chats: 1, members: $n + 1, messages: 1, past: 0),
        'pastMembers.open', 'banned.open' => aseed(chats: 1, members: 2, messages: 1, past: $n * 2),
        'joinRequests.open', 'joinRequests.approveAll', 'messageRequests.drawer', 'search.newChat' => aseed(chats: 1, members: 2, messages: 1, past: 0),
        default => aseed(chats: 1, members: 8, messages: $n, past: 0),
    };
    ['me' => $me, 'group' => $group] = $d;
    test()->actingAs(User::findOrFail($me->id));
    cache()->flush();
    $g = fn () => Livewire::test(Chat::class, ['conversation' => $group->id]);
    $component = null;
    $extra = [];

    switch ($name) {
        case 'chats.initial': case 'chats.initial.manyMessages': $run = function () use (&$component) {
            $component = Livewire::test(Chats::class);
        };
            break;
        case 'chats.search': $c = Livewire::test(Chats::class);
            $run = function () use ($c, &$component) {
                $component = $c->set('search', 'Peer');
            };
            break;
        case 'chats.loadAll':
            $c = Livewire::test(Chats::class);
            while ($c->get('canLoadMore')) {
                $c->call('loadMore');
            }
            $run = function () use ($c, &$component) {
                $component = $c->call('$refresh');
            };
            break;
        case 'chat.open': $run = function () use ($g, &$component) {
            $component = $g();
        };
            break;
        case 'chat.refresh.allLoaded':
            $c = $g();
            while ($c->get('canLoadOlder')) {
                $c->call('loadOlder');
            }
            $run = function () use ($c, &$component) {
                $component = $c->call('$refresh');
            };
            break;
        case 'unread.total': $run = fn () => Wirechat::conversationModelClass()::getTotalUnreadCountFor(auth()->user());
            break;
        case 'job.deleteConversation': $job = new DeleteConversationJob($group, 'test');
            $run = fn () => $job->handle();
            break;
        case 'job.deleteExpired':
            $group->forceFill(['disappearing_duration' => 3600, 'disappearing_started_at' => '2026-01-01'])->saveQuietly();
            auth()->logout();
            $job = new DeleteExpiredMessagesJob;
            $run = fn () => $job->handle();
            break;
        case 'members.open': $run = function () use ($group, &$component) {
            $component = Livewire::test(Members::class, ['conversation' => $group]);
        };
            break;
        case 'members.search': $c = Livewire::test(Members::class, ['conversation' => $group]);
            $run = function () use ($c, &$component) {
                $component = $c->set('search', 'Member');
            };
            break;
        case 'group.info': $run = function () use ($group, &$component) {
            $component = Livewire::test(Info::class, ['conversation' => $group]);
        };
            break;
        case 'job.notifyParticipants':
            $m = Wirechat::messageModelClass()::withoutGlobalScopes()->where('conversation_id', $group->id)->firstOrFail();
            $m->created_at = now();
            $m->saveQuietly();
            $job = new NotifyParticipants($group, $m->fresh(), 'test');
            $run = fn () => $job->handle();
            break;
        case 'pastMembers.open': $run = function () use ($group, &$component) {
            $component = Livewire::test(PastMembers::class, ['conversation' => $group]);
        };
            break;
        case 'banned.open': $run = function () use ($group, &$component) {
            $component = Livewire::test(Banned::class, ['conversation' => $group]);
        };
            break;
        case 'joinRequests.open': case 'joinRequests.approveAll':
            $group->group->update(['admins_must_approve_new_members' => true]);
            foreach (range(1, $n) as $i) {
                $group->group->requestToJoin(au("Asker $i"));
            }
            if ($name === 'joinRequests.open') {
                $run = function () use ($group, &$component) {
                    $component = Livewire::test(JoinRequests::class, ['conversation' => $group]);
                };
                break;
            }
            $c = Livewire::test(JoinRequests::class, ['conversation' => $group]);
            $run = fn () => $c->call('approveAll');
            break;
        case 'messageRequests.drawer':
            testPanelProvider()->messageRequests();
            foreach (range(1, $n) as $i) {
                au("Req $i")->sendMessageRequestTo($me);
            }
            test()->actingAs(User::findOrFail($me->id));
            $run = function () use (&$component) {
                $component = Livewire::test(Requests::class);
            };
            break;
        case 'search.newChat':
            foreach (range(1, $n) as $i) {
                au("Findme $i");
            }
            $run = fn () => testPanelProvider()->searchUsers('Findme');
            break;
    }

    $r = Rec::run($run, explain: false);
    if ($component !== null) {
        $snapshot = (fn () => $this->lastState->getSnapshot())->call($component);
        $extra = ['snapshot_bytes' => strlen(json_encode($snapshot)), 'html_bytes' => strlen($component->html(false))];
    }
    if ($name === 'job.deleteConversation') {
        foreach (['messages', 'actions', 'attachments', 'participants', 'groups', 'message_reactions'] as $t) {
            $extra['rows_left'][$t] = DB::table("wirechat_$t")->count();
        }
    }
    unset($r['shapes'], $r['repeated'], $r['models_by_class']);

    $out = getenv('AUDIT_OUT').'/growth.json';
    $all = is_file($out) ? json_decode(file_get_contents($out), true) : [];
    $all[$name][$n] = $r + $extra;
    file_put_contents($out, json_encode($all, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES)."\n");
    expect($r['error'])->toBeNull();
})->with([
    'chats.initial', 'chats.search', 'chats.loadAll', 'chats.initial.manyMessages', 'chat.open', 'chat.refresh.allLoaded', 'unread.total',
    'members.open', 'members.search', 'group.info', 'pastMembers.open', 'banned.open', 'joinRequests.open', 'joinRequests.approveAll',
    'messageRequests.drawer', 'search.newChat', 'job.notifyParticipants', 'job.deleteConversation', 'job.deleteExpired',
])->with([1, 10, 50, 100, 500]);
