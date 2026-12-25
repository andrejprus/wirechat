<?php

use App\Models\User;
use Livewire\Livewire;
use Wirechat\Wirechat\Livewire\Chat\Group\Links\Send;
use Wirechat\Wirechat\Livewire\Chat\Group\Members\Banned;
use Wirechat\Wirechat\Livewire\Chat\Group\Members\Members;
use Wirechat\Wirechat\Models\Invite;

it('does not send a link that was revoked or belongs to another panel', function (string $case) {
    testPanelProvider()->groupInvitations()->searchableAttributes(['name']);
    [$owner, $friend] = [User::factory()->create(), User::factory()->create(['name' => 'Riley Friend'])];
    $this->actingAs($owner);
    $group = $owner->createGroup('Circle');
    $invite = $group->group->inviteLinks()->create(['panel_id' => testPanelProvider()->getId(), 'token' => Invite::generateToken(), 'is_primary' => true]);

    if ($case === 'panel') {
        $invite->update(['panel_id' => 'another-panel']);

        Livewire::test(Send::class, ['conversation' => $group, 'invite' => $invite])->assertStatus(404);

        return;
    }

    $component = Livewire::test(Send::class, ['conversation' => $group, 'invite' => $invite])
        ->set('search', 'Riley')
        ->call('toggleMember', $friend->getKey(), $friend->getMorphClass());
    $invite->revoke();

    $component->call('save')->assertStatus(410);

    expect($owner->conversations()->count())->toBe(1);
})->with(['revoked', 'panel']);

it('lists, removes and unbans a member whose account was deleted', function () {
    [$owner, $gone] = User::factory()->count(2)->create();
    $this->actingAs($owner);
    $group = $owner->createGroup('Circle');
    $member = $group->addParticipant($gone);
    $gone->delete();

    Livewire::test(Members::class, ['conversation' => $group])
        ->assertSee(__('wirechat::chat.labels.user'))
        ->call('banMember', $member->id)
        ->assertOk();

    Livewire::test(Banned::class, ['conversation' => $group])->call('liftBan', $member->id)->assertOk();
});
