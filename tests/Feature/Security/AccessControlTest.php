<?php

use App\Models\User;
use Illuminate\Contracts\Broadcasting\Factory as BroadcastFactory;
use Livewire\Component;
use Livewire\Livewire;
use Wirechat\Wirechat\Enums\ParticipantRole;
use Wirechat\Wirechat\Helpers\MorphClassResolver;
use Wirechat\Wirechat\Livewire\Chat\Chat;
use Wirechat\Wirechat\Livewire\Chat\Drawer;
use Wirechat\Wirechat\Livewire\Chat\Group\Info as GroupInfo;
use Wirechat\Wirechat\Livewire\Chat\Group\Join\Requests;
use Wirechat\Wirechat\Livewire\Chat\Group\Links\Links;
use Wirechat\Wirechat\Livewire\Chat\Group\Members\AddMembers;
use Wirechat\Wirechat\Livewire\Chat\Group\Members\Banned;
use Wirechat\Wirechat\Livewire\Chat\Group\Members\Members;
use Wirechat\Wirechat\Livewire\Chat\Group\Members\PastMembers;
use Wirechat\Wirechat\Livewire\Chat\Info as ChatInfo;
use Wirechat\Wirechat\Livewire\Chats\Chats;
use Wirechat\Wirechat\Livewire\Chats\ChatsDrawer;
use Wirechat\Wirechat\Livewire\Modals\Modal;
use Wirechat\Wirechat\Livewire\Widgets\Wirechat as Widget;
use Wirechat\Wirechat\Models\Group;
use Wirechat\Wirechat\Models\Message;
use Wirechat\Wirechat\Panel;
use Wirechat\Wirechat\PanelRegistry;
use Wirechat\Wirechat\Policies\GroupPolicy;

class SecurityHostComponent extends Component
{
    public $who = '';

    public function render()
    {
        return '<div>HOST-ADMIN-PANEL for {{ $who }}</div>';
    }
}

beforeEach(function () {
    testPanelProvider()->groupInvitations(true)->registerRoutes(true)->heart();
    Livewire::component('security-host-component', SecurityHostComponent::class);
    User::$wirechatMessageDenyList = [];
});

/** An owner, one plain member and a group holding one message. */
function securityGroup(): array
{
    $owner = User::factory()->create(['name' => 'Olive Owner']);
    $member = User::factory()->create(['name' => 'Quentin Secretmember']);
    $conversation = $owner->createGroup('Secret plans');
    $conversation->addParticipant($member);
    $owner->sendMessageTo($conversation, 'TOP-SECRET-BODY');

    return [$owner, $member, $conversation->fresh()];
}

function securityMessages(string ...$bodies): int
{
    return Message::withoutGlobalScopes()->whereIn('body', $bodies)->count();
}

foreach ([
    [Modal::class, 'components', 'openWirechatModal'],
    [Drawer::class, 'drawerComponents', 'openChatDrawer'],
    [ChatsDrawer::class, 'drawerComponents', 'openChatListDrawer'],
    [Widget::class, 'widgetComponents', null],
] as [$class, $property, $open]) {
    it("does not let the browser fill $property of $class", function () use ($class, $property, $open) {
        $user = User::factory()->create();

        if ($open) {
            Livewire::actingAs($user)->test($class)->call($open, 'security-host-component')->assertStatus(403);
        }

        $entry = ['name' => 'security-host-component', 'arguments' => ['who' => 'attacker'], 'conversation' => 1, 'modalAttributes' => []];
        $component = Livewire::actingAs($user)->test($class);

        expect(fn () => $component->set($property, ['x' => $entry]))->toThrow(Exception::class)
            ->and($component->html())->not->toContain('HOST-ADMIN-PANEL');
    });
}

it('does not list a conversation the user is not in', function () {
    [, , $conversation] = securityGroup();
    $component = Livewire::actingAs(User::factory()->create())->test(Chats::class);

    expect(fn () => $component->set('conversationIds', [$conversation->id]))->toThrow(Exception::class);
    $component->assertDontSee('TOP-SECRET-BODY')->assertDontSee('Secret plans');
});

it('drops a listed conversation once the user leaves it', function () {
    [$owner, $member, $conversation] = securityGroup();
    $component = Livewire::actingAs($member)->test(Chats::class)->assertSee('Secret plans');

    $conversation->participant($member)->removeByAdmin($owner);
    $owner->sendMessageTo($conversation->fresh(), 'AFTER-REMOVAL');

    $component->call('$refresh')->assertDontSee('AFTER-REMOVAL')->assertDontSee('Secret plans');
});

it('refuses the member list to an outsider', function () {
    [, , $conversation] = securityGroup();
    $outsider = User::factory()->create();

    Livewire::actingAs($outsider)->test(Members::class, ['conversation' => $conversation])
        ->assertStatus(403);
});

it('keeps a blocked sender blocked when the browser clears the receiver', function () {
    $a = User::factory()->create();
    $b = User::factory()->create();
    $conversation = $a->createConversationWith($b);
    User::$wirechatMessageDenyList[(string) $a->id] = [(string) $b->id];

    $component = Livewire::actingAs($a)->test(Chat::class, ['conversation' => $conversation->id]);

    expect(fn () => $component->set('receiver', null))->toThrow(Exception::class);
    $component->set('body', 'got through')->call('sendMessage');

    expect(securityMessages('got through'))->toBe(0);
});

foreach (['removed', 'banned', 'exited'] as $how) {
    it("stops an open chat from reading or writing after the member is $how", function () use ($how) {
        [$owner, $member, $conversation] = securityGroup();
        $component = Livewire::actingAs($member)->test(Chat::class, ['conversation' => $conversation->id]);
        $participant = $conversation->participant($member);

        match ($how) {
            'removed' => $participant->removeByAdmin($owner),
            'banned' => $participant->banByAdmin($owner),
            'exited' => $participant->exitConversation(),
        };
        $owner->sendMessageTo($conversation->fresh(), 'AFTER-REMOVAL');
        auth()->login($member);

        foreach (['loadLatestWindow', 'loadMore', 'loadMessages'] as $method) {
            $reader = clone $component;
            $reader->call($method);
            expect(collect($reader->get('loadedMessages'))->flatten(1)->pluck('body'))->not->toContain('AFTER-REMOVAL');
        }

        $component->set('body', 'ghost message')->call('sendMessage')->assertStatus(403);
        Livewire::actingAs($member);

        expect(securityMessages('ghost message', '❤️'))->toBe(0);
    });

    it("stops the like button after the member is $how", function () use ($how) {
        [$owner, $member, $conversation] = securityGroup();
        $component = Livewire::actingAs($member)->test(Chat::class, ['conversation' => $conversation->id]);
        $participant = $conversation->participant($member);

        match ($how) {
            'removed' => $participant->removeByAdmin($owner),
            'banned' => $participant->banByAdmin($owner),
            'exited' => $participant->exitConversation(),
        };

        $component->call('sendLike')->assertStatus(403);

        expect(securityMessages('❤️'))->toBe(0);
    });
}

it('stops muted members from posting, but not admins', function () {
    [$owner, $member, $conversation] = securityGroup();
    $conversation->group->forceFill(['allow_members_to_send_messages' => false])->save();

    Livewire::actingAs($member)->test(Chat::class, ['conversation' => $conversation->id])
        ->set('body', 'muted but sent')->call('sendMessage')->assertStatus(403);
    Livewire::actingAs($member)->test(Chat::class, ['conversation' => $conversation->id])
        ->call('sendLike')->assertStatus(403);
    Livewire::actingAs($owner)->test(Chat::class, ['conversation' => $conversation->id])
        ->set('body', 'from the owner')->call('sendMessage');

    expect(securityMessages('muted but sent', '❤️'))->toBe(0)
        ->and(securityMessages('from the owner'))->toBe(1);
});

it('does not let an admin delete messages of another conversation', function () {
    $mallory = User::factory()->create();
    $victim = User::factory()->create();
    $private = $mallory->createConversationWith($victim);
    $message = $victim->sendMessageTo($private, 'evidence');
    $own = $mallory->createGroup('mine');

    Livewire::actingAs($mallory)->test(Chat::class, ['conversation' => $own->id])
        ->call('deleteForEveryone', encrypt($message->id))->assertStatus(403);

    expect(securityMessages('evidence'))->toBe(1);
});

it('keeps a plain member from editing a locked group', function () {
    [, $member, $conversation] = securityGroup();
    $conversation->group->forceFill(['allow_members_to_edit_group_info' => false])->save();

    Livewire::actingAs($member)->test(GroupInfo::class, ['conversation' => $conversation])
        ->set('groupName', 'pwned')->call('updateGroupName')
        ->call('saveDescription', 'pwned description')
        ->call('deletePhoto');

    expect($conversation->group->fresh()->name)->toBe('Secret plans')
        ->and($conversation->group->fresh()->description)->not->toBe('pwned description');
});

it('lets a plain member edit the group when the group allows it', function () {
    [, $member, $conversation] = securityGroup();
    $conversation->group->forceFill(['allow_members_to_edit_group_info' => true])->save();

    Livewire::actingAs($member)->test(GroupInfo::class, ['conversation' => $conversation])
        ->set('groupName', 'Renamed')->call('updateGroupName');

    expect($conversation->group->fresh()->name)->toBe('Renamed');
});

it('keeps a banned member from renaming the group from an open panel', function () {
    [$owner, $member, $conversation] = securityGroup();
    $conversation->group->forceFill(['allow_members_to_edit_group_info' => true])->save();
    $component = Livewire::actingAs($member)->test(GroupInfo::class, ['conversation' => $conversation]);

    $component->set('groupName', 'after ban');
    $conversation->participant($member)->banByAdmin($owner);
    $component->call('updateGroupName');

    expect($conversation->group->fresh()->name)->toBe('Secret plans');
});

it('does not let the browser switch panels', function () {
    testPanelProvider()->messageRequests(true)->maxPendingRequestMessages(1);
    app(PanelRegistry::class)->register(Panel::make()->id('second')->path('second'));
    $a = User::factory()->create();
    $b = User::factory()->create();
    $conversation = $a->sendMessageRequestTo($b);
    $component = Livewire::actingAs($a)->test(Chat::class, ['conversation' => $conversation->id, 'panel' => 'test']);
    $component->set('body', 'one')->call('sendMessage');

    expect(fn () => $component->set('panel', 'second'))->toThrow(Exception::class);
    (clone $component)->call('initializePanel', 'second')->assertStatus(403);
    $component->set('body', 'two')->call('sendMessage');

    expect(Message::count())->toBe(1);
    testPanelProvider()->messageRequests(false);
});

it('refuses an open add-members dialog of a removed member', function () {
    [$owner, $member, $conversation] = securityGroup();
    $conversation->group->forceFill(['allow_members_to_add_others' => true])->save();
    $friend = User::factory()->create(['name' => 'Zed Friend']);
    $member->createConversationWith($friend);
    $component = Livewire::actingAs($member)->test(AddMembers::class, ['conversation' => $conversation]);

    $conversation->participant($member)->removeByAdmin($owner);
    $component->set('search', 'Zed')->assertStatus(403);

    expect($friend->belongsToConversation($conversation->fresh()))->toBeFalse();
});

it('refuses an open invite link dialog of a removed member', function () {
    [$owner, $member, $conversation] = securityGroup();
    $conversation->group->forceFill(['allow_members_to_invite_others_via_link' => true])->save();
    $component = Livewire::actingAs($member)->test(Links::class, ['conversation' => $conversation]);

    $conversation->participant($member)->removeByAdmin($owner);

    $component->call('$refresh')->assertStatus(403);
});

it('refuses an open member list of a removed member', function () {
    [$owner, $member, $conversation] = securityGroup();
    $component = Livewire::actingAs($member)->test(Members::class, ['conversation' => $conversation]);

    $conversation->participant($member)->removeByAdmin($owner);

    $component->set('search', 'Olive')->assertStatus(403);
});

it('does not delete a chat when the delete action is off', function () {
    $a = User::factory()->create();
    $conversation = $a->createConversationWith(User::factory()->create());
    $a->sendMessageTo($conversation, 'x');
    testPanelProvider()->deleteChatAction(false);

    Livewire::actingAs($a)->test(ChatInfo::class, ['conversation' => $conversation])
        ->call('deleteChat')->assertStatus(403);

    expect($conversation->fresh()->participant($a)->conversation_deleted_at)->toBeNull();
});

it('applies canAccessWirechatPanel to channels', function () {
    $denied = User::factory()->unverified()->create();
    $other = User::factory()->create();
    $conversation = $other->createGroup('g');
    $conversation->addParticipant($denied);
    $channels = app(BroadcastFactory::class)->driver()->getChannels();

    expect($denied->canAccessWirechatPanel(testPanelProvider()))->toBeFalse()
        ->and($channels['test.conversation.{conversationId}']($denied, $conversation->id))->toBeFalse()
        ->and($channels['test.participant.{encodedType}.{id}']($denied, MorphClassResolver::encode($denied->getMorphClass()), $denied->id))->toBeFalse();
});

it('applies canAccessWirechatPanel to components', function () {
    $denied = User::factory()->unverified()->create();
    $conversation = User::factory()->create()->createGroup('g');
    $conversation->addParticipant($denied);

    Livewire::actingAs($denied)->test(Chat::class, ['conversation' => $conversation->id])->assertStatus(403);
    Livewire::actingAs($denied)->test(Chats::class)->assertStatus(403);
    Livewire::actingAs($denied)->test(Widget::class)->assertStatus(200)->assertDontSee('wirechat.chats');
});

it('refuses an open chat once panel access is withdrawn', function () {
    $user = User::factory()->create();
    $conversation = $user->createGroup('g');
    $component = Livewire::actingAs($user)->test(Chat::class, ['conversation' => $conversation->id]);

    $component->set('body', 'too late');
    $user->forceFill(['email_verified_at' => null])->save();
    $component->call('sendMessage')->assertStatus(403);

    expect(securityMessages('too late'))->toBe(0);
});

it('refuses an open admin dialog once its user is demoted', function (string $dialog) {
    [$owner, $member, $conversation] = securityGroup();
    $conversation->participant($member)->update(['role' => ParticipantRole::ADMIN]);
    $component = Livewire::actingAs($member)->test($dialog, ['conversation' => $conversation]);

    $conversation->participant($member)->update(['role' => ParticipantRole::PARTICIPANT]);

    $component->call('$refresh')->assertStatus(403);
})->with([Requests::class, PastMembers::class, Banned::class]);

test('the group policy denies a group whose conversation is missing', function (string $ability) {
    $group = (new Group)->setRelation('conversation', null);

    expect((new GroupPolicy)->{$ability}(User::factory()->create(), $group))->toBeFalse();
})->with(['manageMembers', 'managePermissions']);
