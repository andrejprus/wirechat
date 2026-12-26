<?php

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Wirechat\Wirechat\Enums\ParticipantRole;
use Wirechat\Wirechat\Livewire\Chat\Chat;
use Wirechat\Wirechat\Livewire\Chat\Group\Info;
use Wirechat\Wirechat\Livewire\Chat\Group\Join\Lobby;
use Wirechat\Wirechat\Livewire\Chat\Group\Join\Requests;
use Wirechat\Wirechat\Livewire\Chat\Group\Links\Links;
use Wirechat\Wirechat\Livewire\Chat\Group\Members\Banned;
use Wirechat\Wirechat\Livewire\Chat\Group\Members\Members;
use Wirechat\Wirechat\Livewire\Chat\Group\Members\PastMembers;
use Wirechat\Wirechat\Livewire\Chat\Group\Permissions;
use Wirechat\Wirechat\Livewire\Chats\Chats;

/*
 * The browser side is tests/JavaScript/live-updates.test.mjs; here the listener's
 * settings and what syncLiveState() does on the server.
 */

beforeEach(function () {
    $this->owner = User::factory()->create(['name' => 'Owner']);
    $this->member = User::factory()->create(['name' => 'Member']);
    $this->group = $this->owner->createGroup('My Group', 'About');
    $this->membership = $this->group->addParticipant($this->member);
});

/** The call the listener makes. */
function sync($component, array $scopes)
{
    return $component->call('syncLiveState', $scopes);
}

test('the group info listens to its conversation', function () {
    Livewire::actingAs($this->owner)->test(Info::class, ['conversation' => $this->group])
        ->assertSeeHtml('wirechatLive(')
        ->assertSeeHtml("test.conversation.{$this->group->id}")
        ->assertSeeHtml('ConversationStateChanged');
});

test('a panel without broadcasting or live updates renders no listener', function (Closure $configure) {
    $configure(testPanelProvider());

    Livewire::actingAs($this->owner)->test(Info::class, ['conversation' => $this->group])
        ->assertDontSeeHtml('wirechatLive(');
})->with([
    'no broadcasting' => [fn ($panel) => $panel->broadcasting(false)],
    'no live updates' => [fn ($panel) => $panel->liveUpdates(false)],
]);

test('the group info shows the new name and member count after another user changes them', function () {
    $dialog = Livewire::actingAs($this->owner)->test(Info::class, ['conversation' => $this->group]);

    $this->group->group->update(['name' => 'Renamed', 'description' => 'New about']);
    $this->group->addParticipant(User::factory()->create());

    sync($dialog, ['info', 'members'])
        ->assertSet('groupName', 'Renamed')
        ->assertSet('description', 'New about')
        ->assertSet('totalParticipants', 3);
});

test('a name being typed is not replaced', function () {
    $dialog = Livewire::actingAs($this->owner)->test(Info::class, ['conversation' => $this->group]);

    $this->group->group->update(['name' => 'Renamed']);
    $dialog->update(
        [['method' => 'syncLiveState', 'params' => [['info']], 'path' => '']],
        ['groupName' => 'Half typ'],
    )->assertSet('groupName', 'Half typ');
});

test('unknown scopes render nothing', function () {
    $dialog = Livewire::actingAs($this->owner)->test(Info::class, ['conversation' => $this->group]);

    sync($dialog, ['nonsense', ['nested']]);

    expect($dialog->effects)->not->toHaveKey('html');
});

test('a dialog of a removed member closes instead of failing or rendering', function () {
    $dialog = Livewire::actingAs($this->member)->test(Info::class, ['conversation' => $this->group]);

    $this->membership->removeByAdmin($this->owner);

    sync($dialog, ['members'])->assertOk()
        ->assertDispatched('closeChatDrawer', force: true)
        ->assertDispatched('closeWirechatModal', force: true);

    expect($dialog->effects)->not->toHaveKey('html');
});

test('a removed member still cannot act through a request that also syncs', function () {
    $dialog = Livewire::actingAs($this->member)->test(Info::class, ['conversation' => $this->group]);

    $this->membership->removeByAdmin($this->owner);

    $dialog->update([
        ['method' => 'syncLiveState', 'params' => [['members']], 'path' => ''],
        ['method' => '$refresh', 'params' => [], 'path' => ''],
    ])->assertForbidden();
});

/** The signed-in user's component for the group. */
function component($test, string $class, ?User $as = null)
{
    return Livewire::actingAs($as ?? $test->owner)->test($class, ['conversation' => $test->group]);
}

function rendered($component): bool
{
    return array_key_exists('html', $component->effects);
}

test('the chat ignores member changes that change nothing it shows', function () {
    $chat = Livewire::actingAs($this->owner)->test(Chat::class, ['conversation' => $this->group->id]);

    $this->group->addParticipant(User::factory()->create());
    sync($chat, ['members']);

    expect(rendered($chat))->toBeFalse();
});

test('the chat renders when the group is renamed', function () {
    $chat = Livewire::actingAs($this->owner)->test(Chat::class, ['conversation' => $this->group->id]);

    $this->group->group->update(['name' => 'Renamed']);

    sync($chat, ['info'])->assertSee('Renamed');
    expect(rendered($chat))->toBeTrue();
});

test('a demoted or silenced member sees it without reloading', function () {
    $chat = Livewire::actingAs($this->member)->test(Chat::class, ['conversation' => $this->group->id]);

    $this->group->group->forceFill(['allow_members_to_send_messages' => false])->save();

    sync($chat, ['permissions']);
    expect(rendered($chat))->toBeTrue();
});

test('a removed member leaves the chat', function () {
    $chat = Livewire::actingAs($this->member)->test(Chat::class, ['conversation' => $this->group->id]);

    $this->membership->removeByAdmin($this->owner);

    sync($chat, ['members'])->assertRedirect(testPanelProvider()->chatsUrl());
});

test('a join request updates the banner without rendering the chat', function () {
    testPanelProvider()->groupInvitations();
    $this->group->group->forceFill(['admins_must_approve_new_members' => true])->save();
    $chat = Livewire::actingAs($this->owner)->test(Chat::class, ['conversation' => $this->group->id])
        ->assertSeeHtml('join-requests');

    $this->group->group->requestToJoin(User::factory()->create());

    sync($chat, ['join-requests'])->assertDispatched(
        'wirechat-join-requests-banner-updated',
        count: 1,
        panel: $chat->get('panel'),
        viewer: $chat->get('wirechatViewer'),
    );
    expect(rendered($chat))->toBeFalse();
});

test('a banner dismissal key belongs to a single reviewer and panel', function () {
    testPanelProvider()->groupInvitations();
    $this->group->group->forceFill(['admins_must_approve_new_members' => true])->save();
    $this->membership->update(['role' => ParticipantRole::ADMIN]);
    $this->group->group->requestToJoin(User::factory()->create());

    $keys = [];
    foreach ([$this->owner, $this->member] as $reviewer) {
        $chat = Livewire::actingAs($reviewer)->test(Chat::class, ['conversation' => $this->group->id]);
        $key = 'wirechat.join-requests-banner.test.'.$chat->get('wirechatViewer').'.'.$this->group->id;
        $chat->assertSeeHtml($key);
        $keys[] = $key;
    }

    expect($keys[0])->not->toBe($keys[1]);
});

test('the member list shows a new member and keeps the search', function () {
    $members = component($this, Members::class)->set('search', 'Newcomer');

    $this->group->addParticipant(User::factory()->create(['name' => 'Newcomer']));

    sync($members, ['members'])->assertSet('search', 'Newcomer')->assertSee('Newcomer')->assertSet('totalMembersCount', 3);
});

test('a removed member\'s member list closes', function () {
    $members = component($this, Members::class, $this->member);

    $this->membership->removeByAdmin($this->owner);

    sync($members, ['members'])->assertOk()->assertDispatched('closeWirechatModal', force: true);
    expect(rendered($members))->toBeFalse();
});

test('past and banned member lists follow removals and bans', function (string $class, string $action) {
    $list = component($this, $class);

    $this->membership->{$action}($this->owner);

    sync($list, ['members'])->assertSee('Member');
})->with([
    'past' => [PastMembers::class, 'removeByAdmin'],
    'banned' => [Banned::class, 'banByAdmin'],
]);

test('permission switches follow another admin and close after a demotion', function () {
    $permissions = component($this, Permissions::class);

    $this->group->group->forceFill(['allow_members_to_add_others' => true])->save();

    sync($permissions, ['permissions'])->assertSet('allow_members_to_add_others', true);

    // Only the owner has these switches; ownership is moved by the host, not by the package.
    $this->group->participant($this->owner)->update(['role' => ParticipantRole::PARTICIPANT]);

    sync($permissions, ['members'])->assertOk()->assertDispatched('closeChatDrawer', force: true);
    expect(rendered($permissions))->toBeFalse();
});

test('the join request list shows a new request', function () {
    testPanelProvider()->groupInvitations();
    $this->group->group->forceFill(['admins_must_approve_new_members' => true])->save();
    $requests = component($this, Requests::class);

    $this->group->group->requestToJoin(User::factory()->create(['name' => 'Asker']));

    sync($requests, ['join-requests'])->assertSee('Asker');
});

test('the link dialog shows the link another admin reset', function () {
    testPanelProvider()->groupInvitations();
    $links = component($this, Links::class);
    $old = $links->get('invite');

    $other = component($this, Links::class);
    $other->call('resetLink');

    sync($links, ['invites'])->assertDispatched('refreshGroupInvites');
    expect($links->get('invite')->token)->not->toBe($old->token);
});

test('the chat list shows a group the user was added to', function () {
    $newcomer = User::factory()->create();
    $chats = Livewire::actingAs($newcomer)->test(Chats::class)->assertDontSee('My Group')
        ->assertSeeHtml('ParticipantStateChanged');

    $this->owner->sendMessageTo($this->group, 'Hello');
    $this->group->addParticipant($newcomer);

    sync($chats, ['membership'])->assertSee('My Group');
});

test('the chat list shows a new group name', function () {
    $this->owner->sendMessageTo($this->group, 'Hello');
    $chats = Livewire::actingAs($this->member)->test(Chats::class)->assertSee('My Group');

    $this->group->group->update(['name' => 'Renamed Group']);

    sync($chats, ['details'])->assertSee('Renamed Group');
});

test('a requester waiting in the lobby sees the answer', function () {
    testPanelProvider()->groupInvitations();
    $this->group->group->forceFill(['admins_must_approve_new_members' => true])->save();
    $requester = User::factory()->create();
    $token = component($this, Links::class)->get('invite')->token;
    $lobby = Livewire::actingAs($requester)->test(Lobby::class, ['token' => $token])->call('proceed');

    component($this, Requests::class)->call('approve', $this->group->group->joinRequests()->value('id'));

    $this->actingAs($requester);
    sync($lobby, ['join-request'])->assertSet('isMember', true);
});

test('the listeners add no queries to a render', function (string $class) {
    testPanelProvider()->groupInvitations();

    $queries = function (bool $live) use ($class): int {
        testPanelProvider()->liveUpdates($live);
        $component = component($this, $class);

        DB::flushQueryLog();
        DB::enableQueryLog();
        $component->call('$refresh');
        DB::disableQueryLog();

        return count(DB::getQueryLog());
    };

    expect($queries(true))->toBe($queries(false));
})->with([Chat::class, Info::class, Links::class]);

test('the banner stays away while approval is off', function () {
    testPanelProvider()->groupInvitations();
    $chat = Livewire::actingAs($this->owner)->test(Chat::class, ['conversation' => $this->group->id]);

    $this->group->group->requestToJoin(User::factory()->create());

    sync($chat, ['join-requests'])->assertDispatched('wirechat-join-requests-banner-updated', count: 0);
});

test('a demoted admin\'s admin dialog closes', function (string $class) {
    testPanelProvider()->groupInvitations();
    $participant = $this->group->participant($this->member);
    $participant->update(['role' => ParticipantRole::ADMIN]);
    $dialog = component($this, $class, $this->member);

    $participant->update(['role' => ParticipantRole::PARTICIPANT]);

    sync($dialog, ['members'])->assertOk()->assertDispatched('closeChatDrawer', force: true);
})->with([Requests::class, Links::class]);
