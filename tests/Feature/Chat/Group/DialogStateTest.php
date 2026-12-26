<?php

use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Livewire\Livewire;
use Wirechat\Wirechat\Enums\ParticipantRole;
use Wirechat\Wirechat\Livewire\Chat\Group\Info;
use Wirechat\Wirechat\Livewire\Chat\Group\Join\Lobby;
use Wirechat\Wirechat\Livewire\Chat\Group\Join\Requests;
use Wirechat\Wirechat\Livewire\Chat\Group\Links\Create;
use Wirechat\Wirechat\Livewire\Chat\Group\Links\Links;
use Wirechat\Wirechat\Livewire\Chat\Group\Links\ListLinks;
use Wirechat\Wirechat\Livewire\Chat\Group\Links\Send;
use Wirechat\Wirechat\Livewire\Chat\Group\Links\Show;
use Wirechat\Wirechat\Livewire\Chat\Group\Members\AddMembers;
use Wirechat\Wirechat\Livewire\Chat\Group\Members\Banned;
use Wirechat\Wirechat\Livewire\Chat\Group\Members\Members;
use Wirechat\Wirechat\Livewire\Chat\Group\Members\PastMembers;
use Wirechat\Wirechat\Livewire\Chat\Group\Permissions;
use Wirechat\Wirechat\Livewire\New\Chat as NewChat;
use Wirechat\Wirechat\Livewire\New\Group as NewGroup;
use Wirechat\Wirechat\Models\Invite;
use Wirechat\Wirechat\Models\Message;

beforeEach(function () {
    testPanelProvider()->groupInvitations()->createChatAction()->createGroupAction()->messageRequests(false);
    $this->owner = User::factory()->create(['name' => 'Owner']);
    $this->actingAs($this->owner);
});

it('stops open invite dialogs when the panel disables invitations', function (string $class, string $method) {
    $invite = primaryInviteFor($this->owner);
    $group = $invite->inviteable;
    $chat = $group->conversation;
    $peer = User::factory()->create(['name' => 'Candidate']);
    $arguments = ['conversation' => $chat];

    if ($class === Lobby::class) {
        $this->actingAs($peer);
        $arguments = ['token' => $invite->token];
    } elseif ($class === Requests::class) {
        $group->requestToJoin($peer, $invite);
    } elseif ($class === Show::class || $class === Send::class) {
        $arguments['invite'] = $invite;
        $invite->update(['is_primary' => false]);
    }

    $dialog = Livewire::test($class, $arguments)->assertOk();
    if ($class === Send::class) {
        $dialog->set('search', 'Candidate')->call('toggleMember', $peer->getKey(), $peer->getMorphClass());
    }
    testPanelProvider()->groupInvitations(false);

    $dialog->call($method)->assertNotFound();

    expect($group->inviteLinks()->count())->toBe(1)
        ->and($invite->fresh()->revoked_at)->toBeNull()
        ->and($group->pendingJoinRequests()->count())->toBe($class === Requests::class ? 1 : 0)
        ->and($peer->belongsToConversation($chat))->toBeFalse()
        ->and(Message::count())->toBe(0);
})->with([
    'create' => [Create::class, 'createLink'],
    'reset' => [Links::class, 'resetLink'],
    'list' => [ListLinks::class, 'loadMore'],
    'show' => [Show::class, 'revokeLink'],
    'send' => [Send::class, 'save'],
    'join' => [Lobby::class, 'proceed'],
    'review' => [Requests::class, 'approveAll'],
]);

it('closes passive invite updates without rendering after access is lost', function () {
    $invite = primaryInviteFor($this->owner);
    $dialog = Livewire::test(Links::class, ['conversation' => $invite->inviteable->conversation]);
    testPanelProvider()->groupInvitations(false);

    $dialog->call('syncLiveState', ['invites'])->assertOk()->assertDispatched('closeChatDrawer');
    expect($dialog->effects)->not->toHaveKey('html');
});

it('stops an old invite dialog when the link moves outside its group', function (string $class, string $method) {
    $invite = primaryInviteFor($this->owner);
    $chat = $invite->inviteable->conversation;
    $other = $this->owner->createGroup('Other');
    $invite->update(['is_primary' => false]);
    $peer = User::factory()->create(['name' => 'Candidate']);

    if ($class === Lobby::class) {
        $this->actingAs($peer);
        $dialog = Livewire::test($class, ['token' => $invite->token]);
    } else {
        $dialog = Livewire::test($class, ['conversation' => $chat, 'invite' => $invite]);
    }
    if ($class === Send::class) {
        $dialog->set('search', 'Candidate')->call('toggleMember', $peer->getKey(), $peer->getMorphClass());
    }
    $invite->update(['inviteable_id' => $other->group->getKey()]);

    $dialog->call($method)->assertNotFound();

    expect($invite->fresh()->revoked_at)->toBeNull()
        ->and($peer->belongsToConversation($chat))->toBeFalse()
        ->and(Message::count())->toBe(0);
})->with([
    'show' => [Show::class, 'revokeLink'],
    'send' => [Send::class, 'save'],
    'join' => [Lobby::class, 'proceed'],
]);

it('stops exposing live group details through a revoked lobby', function () {
    $invite = primaryInviteFor($this->owner);
    $this->actingAs(User::factory()->create());
    $dialog = Livewire::test(Lobby::class, ['token' => $invite->token])->assertOk();
    $invite->revoke();
    $invite->inviteable->update(['name' => 'New private name']);

    $dialog->call('proceed')->assertDispatched('wirechat-toast', type: 'error');
    expect($dialog->effects)->not->toHaveKey('html');
    $dialog->call('$refresh')->assertStatus(410);
});

it('updates the copy link on the next render without creating links during refresh', function () {
    $invite = primaryInviteFor($this->owner);
    $args = ['conversation' => $invite->inviteable->conversation];
    $add = Livewire::test(AddMembers::class, $args)->assertSet('primaryInviteUrl', $invite->url());
    $links = Livewire::test(Links::class, $args)->assertSee($invite->token);
    Livewire::test(Links::class, $args)->call('resetLink');
    $new = $invite->inviteable->inviteLinks()->active()->sole();

    $add->call('$refresh')->assertSet('primaryInviteUrl', $new->url());
    $links->call('$refresh')->assertSee($new->token)->assertDontSee($invite->token);

    $new->revoke();
    $add->call('$refresh')->assertSet('primaryInviteUrl', null);
    expect($invite->inviteable->inviteLinks()->count())->toBe(2);
});

it('keeps the add-members dialog but removes its invite when sharing is disabled', function () {
    $invite = primaryInviteFor($this->owner);
    $add = Livewire::test(AddMembers::class, ['conversation' => $invite->inviteable->conversation]);
    testPanelProvider()->groupInvitations(false);

    $add->set('search', 'Owner')->assertOk()->assertSet('primaryInviteUrl', null)->assertDontSee($invite->token);
});

it('skips ineligible recipients at send time and still sends to the others', function (string $change) {
    $invite = primaryInviteFor($this->owner);
    $chat = $invite->inviteable->conversation;
    [$peer, $other] = User::factory()->count(2)->create(['name' => 'Candidate']);
    $member = $chat->addParticipant($peer);
    $dialog = Livewire::test(Send::class, ['conversation' => $chat, 'invite' => $invite])
        ->set('search', 'Candidate')
        ->call('toggleMember', $peer->getKey(), $peer->getMorphClass())
        ->call('toggleMember', $other->getKey(), $other->getMorphClass())
        ->assertCount('selectedMembers', 2)
        ->set('search', '');

    match ($change) {
        'ban' => $member->banByAdmin($this->owner),
        'remove' => $member->removeByAdmin($this->owner),
        'exit' => $member->exitConversation(),
        'deny' => User::$wirechatMessageDenyList[(string) $this->owner->getKey()] = [(string) $peer->getKey()],
    };

    $dialog->call('save')->assertDispatched('wirechat-toast', type: 'warning');

    expect($this->owner->hasConversationWith($peer))->toBeFalse()
        ->and($this->owner->hasConversationWith($other))->toBeTrue()
        ->and(Message::count())->toBe(1);
})->with(['ban', 'remove', 'exit', 'deny']);

it('checks current permission access on a read without a toggle', function () {
    $chat = $this->owner->createGroup('Group');
    $dialog = Livewire::test(Permissions::class, ['conversation' => $chat])->assertOk();
    $chat->participant($this->owner)->update(['role' => ParticipantRole::PARTICIPANT]);

    $dialog->call('$refresh')->assertForbidden();
});

it('rejects a self chat in the group member list', function () {
    $chat = $this->owner->createConversationWith($this->owner);
    Livewire::test(Members::class, ['conversation' => $chat])->assertForbidden();
});

it('removes departed members from an ordinary refresh of the current list', function (string $change) {
    $chat = $this->owner->createGroup('Group');
    $peer = User::factory()->create(['name' => 'Former member']);
    $member = $chat->addParticipant($peer);
    $dialog = Livewire::test(Members::class, ['conversation' => $chat])->assertSee('Former member');

    match ($change) {
        'ban' => $member->banByAdmin($this->owner),
        'remove' => $member->removeByAdmin($this->owner),
        'exit' => $member->exitConversation(),
    };

    $dialog->call('$refresh')->assertDontSee('Former member')
        ->assertCount('participants', 1)->assertSet('totalMembersCount', 1);
})->with(['ban', 'remove', 'exit']);

it('drops lifted bans on an ordinary refresh', function () {
    $chat = $this->owner->createGroup('Group');
    $member = $chat->addParticipant(User::factory()->create(['name' => 'Former ban']));
    $member->banByAdmin($this->owner);
    $dialog = Livewire::test(Banned::class, ['conversation' => $chat])->assertSee('Former ban');
    $member->liftBanByAdmin();

    $dialog->call('$refresh')->assertDontSee('Former ban')->assertCount('bannedMembers', 0);
});

it('renders a role change once through its existing self refresh', function () {
    $chat = $this->owner->createGroup('Group');
    $member = $chat->addParticipant(User::factory()->create());
    $dialog = Livewire::test(Members::class, ['conversation' => $chat]);
    $dialog->call('makeAdmin', $member->id)->assertDispatched('refresh');
    expect($dialog->effects)->not->toHaveKey('html');

    $dialog->dispatch('refresh')->assertSeeHtml('wire:click="dismissAdmin(\''.$member->id.'\')"');
    $dialog->update([
        ['method' => 'dismissAdmin', 'params' => [$member->id], 'path' => ''],
        ['method' => '$refresh', 'params' => [], 'path' => ''],
    ])->assertSeeHtml('wire:click="makeAdmin(\''.$member->id.'\')"');
});

it('applies host policies to the visible group controls', function () {
    testPanelProvider()->deleteChatAction();
    $chat = $this->owner->createGroup('Group');
    $chat->addParticipant(User::factory()->create());
    Gate::before(fn ($user, $ability) => in_array($ability, [
        'managePermissions', 'deleteGroup', 'editGroupInfo', 'addMembers', 'manageMembers', 'manageAdmins',
    ], true) ? false : null);

    Livewire::test(Info::class, ['conversation' => $chat])->assertOk()
        ->assertDontSeeHtml('wire:click="deleteGroup"')
        ->assertDontSeeHtml('wirechat.chat.group.permissions')
        ->assertDontSeeHtml('wirechat.chat.group.members.add')
        ->assertDontSeeHtml('wire:submit="updateGroupName"')
        ->assertDontSeeHtml('wire:click="exitConversation"');
    Livewire::test(Members::class, ['conversation' => $chat])->assertOk()
        ->assertDontSeeHtml('wire:click="makeAdmin(')
        ->assertDontSeeHtml('wire:click="removeFromGroup(')
        ->assertDontSeeHtml('wirechat.chat.group.members.banned');
    Livewire::test(Links::class, ['conversation' => $chat])->assertOk()
        ->assertDontSeeHtml('wirechat.chat.group.permissions');
});

it('prevents malformed search data from reaching panel and participant queries', function (string $class) {
    $invite = primaryInviteFor($this->owner);
    $arguments = match ($class) {
        NewGroup::class, NewChat::class => [],
        Send::class => ['conversation' => $invite->inviteable->conversation, 'invite' => $invite],
        default => ['conversation' => $invite->inviteable->conversation],
    };
    Livewire::test($class, $arguments)->set('search', ['not text'])->assertStatus(422);
})->with([
    NewChat::class, NewGroup::class, Send::class, AddMembers::class, Banned::class, Members::class, PastMembers::class,
]);

it('recovers from invalid group photo data without attempting a preview', function () {
    Livewire::test(NewGroup::class)->set('name', 'Next group')
        ->set('photo', 'invalid image')->assertHasErrors(['photo' => 'image'])
        ->call('deletePhoto')->assertHasNoErrors('photo')
        ->call('validateDetails')->assertSet('showAddMembers', true);
});

it('counts the creator once when also selected from search', function () {
    testPanelProvider()->maxGroupMembers(2);
    $peer = User::factory()->create(['name' => 'Candidate']);
    Livewire::test(NewGroup::class)->set('name', 'Two people')->call('validateDetails')
        ->set('search', 'Owner')->call('toggleMember', $this->owner->getKey(), $this->owner->getMorphClass())
        ->assertSee('1 / 2')
        ->set('search', 'Candidate')->call('toggleMember', $peer->getKey(), $peer->getMorphClass())
        ->assertSee('2 / 2')->call('create');

    expect($this->owner->conversations()->sole()->participants()->count())->toBe(2);
});
