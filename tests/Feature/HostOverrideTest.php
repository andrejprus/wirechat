<?php

use App\Models\User;
use Livewire\Livewire;
use Wirechat\Wirechat\Livewire\Chat\Chat;
use Wirechat\Wirechat\Livewire\Chat\Group\Info;
use Wirechat\Wirechat\Livewire\Chat\Group\Links\Create;
use Wirechat\Wirechat\Livewire\Chat\Group\Members\AddMembers;
use Wirechat\Wirechat\Livewire\Chat\Group\Members\Members;
use Wirechat\Wirechat\Livewire\Chats\Requests;
use Wirechat\Wirechat\Livewire\Chats\Settings\SecurityPrivacy;
use Wirechat\Wirechat\Livewire\New\Group as NewGroup;

/*
 * A host application's subclass keeps the render() it was written with and
 * returns the package view. The bodies are the ones the package had before the
 * views stopped computing their own variables.
 */
class HostChat extends Chat
{
    public function render()
    {
        return view('wirechat::livewire.chat.chat');
    }
}
class HostInfo extends Info
{
    public function render()
    {
        return view('wirechat::livewire.chat.group.info', [
            'receiver' => $this->conversation->getReceiver(),
            'participant' => $this->conversation->participant(auth()->user()),
        ]);
    }
}
class HostCreate extends Create
{
    public function render()
    {
        return view('wirechat::livewire.chat.group.links.create');
    }
}
class HostAddMembers extends AddMembers
{
    public function render()
    {
        return view('wirechat::livewire.chat.group.members.add', ['maxGroupMembers' => $this->panel()->getMaxGroupMembers()]);
    }
}
class HostMembers extends Members
{
    public function render()
    {
        $this->participants->loadMissing('participantable');

        return view('wirechat::livewire.chat.group.members.list', ['participant' => $this->conversation->participant(auth()->user())]);
    }
}
class HostRequests extends Requests
{
    public function render()
    {
        return view('wirechat::livewire.chats.requests');
    }
}
class HostSecurity extends SecurityPrivacy
{
    public function render()
    {
        return view('wirechat::livewire.chats.settings.security-privacy');
    }
}
class HostDeletedGroupInfo extends HostInfo
{
    public function loseGroup(): void
    {
        // As after deleteGroup(): the row is gone, the public property still holds the model.
        $this->conversation->group->delete();
        $this->conversation->unsetRelation('group');
    }
}
class HostOwnValue extends SecurityPrivacy
{
    public function render()
    {
        return view('wirechat::livewire.chats.settings.security-privacy', ['appName' => 'Name from render']);
    }
}
class HostNewGroup extends NewGroup
{
    public function render()
    {
        return view('wirechat::livewire.new.group', ['maxGroupMembers' => $this->panel()->getMaxGroupMembers()]);
    }
}

function hostGroupChat(): array
{
    testPanelProvider()->messageRequests()->groupInvitations()->emojiPicker()->createGroupAction()->settings();

    $auth = User::factory()->create(['name' => 'Host Owner']);
    $conversation = $auth->createGroup('Host group');
    $conversation->addParticipant(User::factory()->create(['name' => 'Host Member']));

    return [$auth, $conversation];
}

test('a subclass with its own render() still renders the package view', function (string $class, bool $needsConversation, string $expected) {
    [$auth, $conversation] = hostGroupChat();

    Livewire::actingAs($auth)
        ->test($class, $needsConversation ? ['conversation' => $conversation] : [])
        ->assertOk()
        ->assertSee(__($expected));
})->with([
    'chat' => [HostChat::class, true, 'Host group'],
    'group info' => [HostInfo::class, true, 'wirechat::chat.group.info.actions.add_members.label'],
    'new invite link' => [HostCreate::class, true, 'wirechat::chat.group.invite_link.create.heading.label'],
    'add members' => [HostAddMembers::class, true, 'wirechat::chat.group.add_members.heading.label'],
    'members' => [HostMembers::class, true, 'Host Member'],
    'message requests' => [HostRequests::class, false, 'wirechat::chats.requests.labels.description'],
    'security and privacy' => [HostSecurity::class, false, 'wirechat::chats.settings.security_privacy.read_receipts.options.share.label'],
    'new group' => [HostNewGroup::class, false, 'wirechat::new.group.inputs.name.label'],
]);

test('what render() passes wins over the value the package would add', function () {
    [$auth] = hostGroupChat();

    Livewire::actingAs($auth)->test(HostOwnValue::class)->assertSee('Name from render');
});

test('the group view does not keep a group that was deleted during the request', function () {
    [$auth, $conversation] = hostGroupChat();

    Livewire::actingAs($auth)
        ->test(HostDeletedGroupInfo::class, ['conversation' => $conversation])
        ->call('loseGroup')
        ->assertViewHas('group', fn ($group) => $group === null);
});

test('search results of an overriding subclass are listed', function (string $class, bool $needsConversation) {
    [$auth, $conversation] = hostGroupChat();
    User::factory()->create(['name' => 'Findable Person']);

    Livewire::actingAs($auth)
        ->test($class, $needsConversation ? ['conversation' => $conversation] : [])
        ->set('search', 'Findable')
        ->assertSee('Findable Person');
})->with([
    'add members' => [HostAddMembers::class, true],
    'new group' => [HostNewGroup::class, false],
]);
