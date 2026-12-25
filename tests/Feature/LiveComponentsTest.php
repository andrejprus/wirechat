<?php

use App\Models\User;
use Livewire\Livewire;
use Wirechat\Wirechat\Livewire\Chat\Group\Info;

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
