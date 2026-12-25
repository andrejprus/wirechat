<?php

use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Livewire\Livewire;
use Wirechat\Wirechat\Livewire\Chat\Group\Info;
use Wirechat\Wirechat\Livewire\Chat\Group\Join\Requests;
use Wirechat\Wirechat\Livewire\Chat\Group\Links\Create;
use Wirechat\Wirechat\Livewire\Chat\Group\Links\Links;
use Wirechat\Wirechat\Livewire\Chat\Group\Links\ListLinks;
use Wirechat\Wirechat\Livewire\Chat\Group\Links\Send;
use Wirechat\Wirechat\Livewire\Chat\Group\Links\Show;
use Wirechat\Wirechat\Livewire\Chat\Group\Members\AddMembers;
use Wirechat\Wirechat\Models\Group;
use Wirechat\Wirechat\Policies\GroupPolicy;

/** A host policy whose answers each test decides. */
class InviteGroupPolicy extends GroupPolicy
{
    /** @var array<string, bool> */
    public static array $answers = [];

    public function manageInvites($user, Group $group, $actorParticipant = null): bool
    {
        return self::$answers[__FUNCTION__] ?? parent::manageInvites($user, $group, $actorParticipant);
    }

    public function inviteViaLink($user, Group $group, $actorParticipant = null): bool
    {
        return self::$answers[__FUNCTION__] ?? parent::inviteViaLink($user, $group, $actorParticipant);
    }

    public function manageJoinRequests($user, Group $group, $actorParticipant = null): bool
    {
        return self::$answers[__FUNCTION__] ?? parent::manageJoinRequests($user, $group, $actorParticipant);
    }
}

beforeEach(function () {
    testPanelProvider()->groupInvitations()->registerRoutes(true);
    InviteGroupPolicy::$answers = [];
    Gate::policy(Group::class, InviteGroupPolicy::class);

    $this->owner = User::factory()->create();
    $this->member = User::factory()->create();
    $this->conversation = $this->owner->createGroup('Policy');
    $this->conversation->addParticipant($this->member);
    $this->conversation = $this->conversation->fresh();

    $group = $this->conversation->group;
    $group->forceFill(['admins_must_approve_new_members' => true])->save();

    $this->invite = $group->inviteLinks()->create([
        'panel_id' => testPanelProvider()->getId(),
        'token' => str_repeat('a', 22),
        'created_by_id' => $this->owner->getKey(),
        'created_by_type' => $this->owner->getMorphClass(),
        'is_primary' => false,
    ]);
});

dataset('managed dialogs', [
    'join requests' => [Requests::class, false],
    'create link' => [Create::class, false],
    'link list' => [ListLinks::class, false],
    'show link' => [Show::class, true],
]);

function inviteDialog(User $user, string $component, bool $needsInvite)
{
    $arguments = ['conversation' => test()->conversation];

    if ($needsInvite) {
        $arguments['invite'] = test()->invite;
    }

    return Livewire::actingAs($user)->test($component, $arguments);
}

it('keeps the default answers: admins open the dialog, members do not', function (string $component, bool $needsInvite) {
    inviteDialog($this->owner, $component, $needsInvite)->assertOk();
    inviteDialog($this->member, $component, $needsInvite)->assertForbidden();
})->with('managed dialogs');

it('asks the policy when the dialog opens', function (string $component, bool $needsInvite) {
    InviteGroupPolicy::$answers = ['manageInvites' => false, 'manageJoinRequests' => false];
    inviteDialog($this->owner, $component, $needsInvite)->assertForbidden();

    InviteGroupPolicy::$answers = ['manageInvites' => true, 'manageJoinRequests' => true];
    inviteDialog($this->member, $component, $needsInvite)->assertOk();
})->with('managed dialogs');

it('lets a member the policy allows create and revoke links', function () {
    InviteGroupPolicy::$answers = ['manageInvites' => true];

    inviteDialog($this->member, Create::class, false)->call('createLink')->assertHasNoErrors();
    expect($this->conversation->group->inviteLinks()->count())->toBe(2);

    inviteDialog($this->member, Show::class, true)->call('revokeLink')->assertOk();
    expect($this->invite->fresh()->isActive())->toBeFalse();
});

it('refuses to reset or send links when the policy denies an admin', function () {
    InviteGroupPolicy::$answers = ['manageInvites' => false];

    Livewire::actingAs($this->owner)->test(Links::class, ['conversation' => $this->conversation])
        ->assertViewHas('canManageInvites', false)
        ->assertViewHas('canResetLink', false)
        ->call('resetLink')
        ->assertDispatched('wirechat-toast');

    expect($this->conversation->group->inviteLinks()->count())->toBe(2)
        ->and($this->conversation->group->inviteLinks()->active()->whereKey($this->invite->getKey())->exists())->toBeTrue();

    Livewire::actingAs($this->owner)->test(Send::class, ['conversation' => $this->conversation, 'invite' => $this->invite])
        ->assertForbidden();
});

it('hides the join request count in group info when the policy denies an admin', function () {
    InviteGroupPolicy::$answers = ['manageJoinRequests' => false];

    Livewire::actingAs($this->owner)->test(Info::class, ['conversation' => $this->conversation])
        ->assertDontSeeHtml('group_info_join_requests_count');
});

it('does not offer or create an invite link while adding members when the policy denies an admin', function () {
    InviteGroupPolicy::$answers = ['inviteViaLink' => false];

    Livewire::actingAs($this->owner)->test(AddMembers::class, ['conversation' => $this->conversation])
        ->assertSet('primaryInviteUrl', null);

    expect($this->conversation->group->inviteLinks()->primary()->exists())->toBeFalse();

    InviteGroupPolicy::$answers = [];

    Livewire::actingAs($this->owner)->test(AddMembers::class, ['conversation' => $this->conversation])
        ->assertNotSet('primaryInviteUrl', null);
});

it('refuses to delete a group when the panel has no delete chat action', function () {
    testPanelProvider()->deleteChatAction(false);
    $conversation = $this->owner->createGroup('Kept');

    Livewire::actingAs($this->owner)->test(Info::class, ['conversation' => $conversation])
        ->call('deleteGroup')
        ->assertDispatched('wirechat-toast')
        ->assertNotDispatched('close-chat');

    expect($conversation->fresh())->not->toBeNull()
        ->and($conversation->participant($this->owner)->conversation_deleted_at)->toBeNull();
});
