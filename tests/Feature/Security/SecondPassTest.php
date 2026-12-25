<?php

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Wirechat\Wirechat\Facades\Wirechat;
use Wirechat\Wirechat\Livewire\Chat\Chat;
use Wirechat\Wirechat\Livewire\Chat\Group\Info as GroupInfo;
use Wirechat\Wirechat\Livewire\Chat\Group\Join\Lobby;
use Wirechat\Wirechat\Livewire\Chat\Group\Join\Requests;
use Wirechat\Wirechat\Livewire\Chat\Group\Members\Banned;
use Wirechat\Wirechat\Livewire\Chat\Group\Members\Members;
use Wirechat\Wirechat\Livewire\Chat\Group\Members\PastMembers;
use Wirechat\Wirechat\Livewire\Chat\Group\Permissions;
use Wirechat\Wirechat\Livewire\Concerns\ModalComponent;
use Wirechat\Wirechat\Livewire\New\Chat as NewChat;
use Wirechat\Wirechat\Livewire\New\Group as NewGroup;
use Wirechat\Wirechat\Models\Conversation;
use Wirechat\Wirechat\Models\Invite;

beforeEach(fn () => testPanelProvider()->groupInvitations()->messageRequests()->createChatAction()->createGroupAction()->deleteChatAction()->deleteMessageActions()->messageReplyAction());

/** A real update request, with exception handling. Each entry: [snapshot, calls, updates]. */
function lwPost(array $entries)
{
    return test()->postJson(app('livewire')->getUpdateUri(), ['components' => array_map(fn (array $e) => [
        'snapshot' => json_encode($e[0]),
        'calls' => $e[1] ?? [],
        'updates' => (object) ($e[2] ?? []),
    ], $entries)], ['X-Livewire' => 'true']);
}

function lwCall(string $method, mixed ...$params): array
{
    return ['method' => $method, 'params' => $params, 'metadata' => []];
}

/** @return array{User, User, User, Conversation} owner, member, other, group */
function auditGroup(): array
{
    [$owner, $member] = User::factory()->count(2)->create();
    $other = User::factory()->create(['email' => 'victim-secret@example.com']);
    test()->actingAs($owner);
    $group = $owner->createGroup('Original');
    $group->addParticipant($member);
    $group->addParticipant($other);

    return [$owner, $member, $other, $group];
}

function auditInvite($group, User $owner): Invite
{
    return $group->group->inviteLinks()->create(['panel_id' => 'test', 'created_by_id' => $owner->getKey(), 'created_by_type' => $owner->getMorphClass(), 'token' => Invite::generateToken(), 'is_primary' => true]);
}

it('F1 returns no models from the public dialog helpers', function (string $method) {
    [, $member, , $group] = auditGroup();
    test()->actingAs($member);
    $snapshot = Livewire::test(Members::class, ['conversation' => $group])->snapshot;

    $response = lwPost([[$snapshot, [lwCall($method)]]])->assertOk();

    expect(json_encode($response->json('components.0.effects.returns')))->not->toContain('victim-secret');
})->with(['forceClose', 'skipPreviousModal', 'skipPreviousModals', 'destroySkippedModals']);

it('F1 does not give out any account found by search through the new group dialog', function () {
    $me = User::factory()->create();
    $stranger = User::factory()->create(['name' => 'Zed', 'email' => 'zed-secret@example.com']);
    testPanelProvider()->messageRequests(false);
    test()->actingAs($me);
    $snapshot = Livewire::test(NewGroup::class)->set('search', 'Zed')->call('toggleMember', $stranger->id, $stranger->getMorphClass())->snapshot;

    $response = lwPost([[$snapshot, [lwCall('forceClose')]]])->assertOk();

    expect(json_encode($response->json('components.0.effects.returns')))->not->toContain('zed-secret');
});

class SecondPassFluentDialog extends ModalComponent
{
    public ?User $user = null;

    public function finish()
    {
        return $this->skipPreviousModal()->forceClose();
    }

    public function render()
    {
        return '<div></div>';
    }
}

it('F1 returns no models from a host method that returns the fluent result', function () {
    $user = User::factory()->create(['email' => 'victim-secret@example.com']);
    test()->actingAs($user);
    Livewire::component('second-pass-fluent-dialog', SecondPassFluentDialog::class);
    $snapshot = Livewire::test('second-pass-fluent-dialog', ['user' => $user])->snapshot;

    $response = lwPost([[$snapshot, [lwCall('finish')]]])->assertOk();

    expect(json_encode($response->json('components.0.effects.returns')))->not->toContain('victim-secret')
        ->and($response->json('components.0.snapshot'))->toContain('"forceClose":true');
});

it('F1 keeps the helpers fluent in PHP', function () {
    $dialog = new SecondPassFluentDialog;

    expect($dialog->finish())->toBe($dialog)->and($dialog->forceClose)->toBeTrue()->and($dialog->skipModals)->toBe(1);
});

it('F2 keeps refusing a demoted admin who sends the dialog twice in one request', function (string $class) {
    [$owner, $member, , $group] = auditGroup();
    $group->participant($member)->update(['role' => 'admin']);
    $group->group->update(['admins_must_approve_new_members' => true]);
    test()->actingAs($member);
    $snapshot = Livewire::test($class, ['conversation' => $group])->snapshot;
    $group->participant($member)->update(['role' => 'participant']);

    $new = User::factory()->create(['name' => 'SecretNewcomer']);
    if ($class === Requests::class) {
        $group->group->requestToJoin($new);
    } else {
        $group->addParticipant($new);
        $class === Banned::class ? $group->participant($new)->banByAdmin($owner) : $group->participant($new)->removeByAdmin($owner);
    }
    test()->actingAs($member);

    $response = lwPost([
        [$snapshot, [lwCall('syncLiveState', [])]],
        $class === Requests::class ? [$snapshot, [lwCall('loadMore')]] : [$snapshot, [], ['search' => 'Secret']],
    ]);

    $response->assertForbidden();
    expect($response->getContent())->not->toContain('SecretNewcomer');
})->with([PastMembers::class, Banned::class, Requests::class]);

it('F2 does not let a removed member list the group or message its members that way', function () {
    [$owner, $member, $other, $group] = auditGroup();
    test()->actingAs($member);
    $snapshot = Livewire::test(Members::class, ['conversation' => $group])->snapshot;
    $group->participant($member)->removeByAdmin($owner);
    test()->actingAs($member);
    $table = Wirechat::formatTableName('conversations');
    $before = DB::table($table)->count();

    lwPost([
        [$snapshot, [lwCall('syncLiveState', ['members'])]],
        [$snapshot, [lwCall('sendMessage', (string) $group->participant($other)->id)]],
    ])->assertForbidden();

    expect(DB::table($table)->count())->toBe($before);
});

it('F3 shows a removed member nothing new in an open chat', function (string $method) {
    [$owner, $member, , $group] = auditGroup();
    $message = $owner->sendMessageTo($group, 'before removal');
    test()->actingAs($member);
    $snapshot = Livewire::test(Chat::class, ['conversation' => $group->id])->snapshot;
    $group->participant($member)->removeByAdmin($owner);
    $message->update(['body' => 'EDITED-AFTER-REMOVAL']);
    $group->group->update(['name' => 'RENAMED-AFTER-REMOVAL']);
    test()->actingAs($member);

    $response = lwPost([[$snapshot, [lwCall($method)]]]);

    expect($response->getContent())->not->toContain('EDITED-AFTER-REMOVAL')->not->toContain('RENAMED-AFTER-REMOVAL');
})->with(['$refresh', 'removeReply', 'cancelEditingMessage', 'resetAttachmentErrors']);

it('F3 still sends the requester of a dismissed request back to the list', function () {
    [$sender, $recipient] = User::factory()->count(2)->create();
    test()->actingAs($sender);
    $conversation = $sender->sendMessageRequestTo($recipient);
    $snapshot = Livewire::test(Chat::class, ['conversation' => $conversation->id])->snapshot;
    $conversation->dismissMessageRequestFor($recipient, $recipient);
    test()->actingAs($sender);

    $response = lwPost([[$snapshot, [lwCall('handleMessageRequestUpdated', ['conversation_id' => $conversation->id, 'status' => 'dismissed'])]]]);

    $response->assertOk();
    expect($response->json('components.0.effects.redirect'))->toBe(testPanelProvider()->chatsUrl());
});

it('F3 leaves the open chat of a member as it was, and renders it', function (bool $widget) {
    [$owner, $member, , $group] = auditGroup();
    $message = $owner->sendMessageTo($group, 'first body');
    test()->actingAs($member);
    $snapshot = Livewire::test(Chat::class, ['conversation' => $group->id, 'widget' => $widget])->snapshot;
    $message->update(['body' => 'EDITED-LATER']);

    $response = lwPost([[$snapshot, [lwCall('$refresh')]]])->assertOk();

    expect($response->json('components.0.effects.html'))->toContain('EDITED-LATER')
        ->and($response->json('components.0.effects.redirect'))->toBeNull();
})->with([false, true]);

it('F3 closes the open chat of a removed member in the widget', function () {
    [$owner, $member, , $group] = auditGroup();
    test()->actingAs($member);
    $snapshot = Livewire::test(Chat::class, ['conversation' => $group->id, 'widget' => true])->snapshot;
    $group->participant($member)->removeByAdmin($owner);
    test()->actingAs($member);

    $response = lwPost([[$snapshot, [lwCall('$refresh')]]])->assertOk();

    expect($response->json('components.0.effects.html'))->toBeNull()
        ->and(collect($response->json('components.0.effects.dispatches'))->pluck('name'))->toContain('close-chat');
});

it('F4 keeps the chat usable when the message being replied to is deleted', function () {
    [$owner, $member, , $group] = auditGroup();
    $message = $owner->sendMessageTo($group, 'to be deleted');
    test()->actingAs($member);
    $snapshot = Livewire::test(Chat::class, ['conversation' => $group->id])->call('setReply', encrypt($message->id))->snapshot;
    test()->actingAs($owner);
    Livewire::test(Chat::class, ['conversation' => $group->id])->call('deleteForEveryone', encrypt($message->id))->assertOk();
    test()->actingAs($member);

    lwPost([[$snapshot, [lwCall('sendMessage')], ['body' => 'my typed answer']]])->assertOk();

    expect($group->messages()->where('body', 'my typed answer')->count())->toBe(1);
});

it('F7 answers 404 in the invite lobby of a deleted group', function (string $method) {
    [$owner, $member, $other, $group] = auditGroup();
    $invite = auditInvite($group, $owner);
    $joiner = User::factory()->create();
    test()->actingAs($joiner);
    $snapshot = Livewire::test(Lobby::class, ['token' => $invite->token])->snapshot;
    test()->actingAs($owner);
    $group->participant($member)->removeByAdmin($owner);
    $group->participant($other)->removeByAdmin($owner);
    Livewire::test(GroupInfo::class, ['conversation' => $group->fresh()])->call('deleteGroup')->assertOk();
    test()->actingAs($joiner);

    lwPost([[$snapshot, [lwCall($method)]]])->assertNotFound();
})->with(['proceed', '$refresh']);

it('F6 applies the length limits to array values too', function () {
    [$owner, , , $group] = auditGroup();
    test()->actingAs($owner);
    $snapshot = Livewire::test(GroupInfo::class, ['conversation' => $group])->snapshot;

    lwPost([[$snapshot, [lwCall('updateGroupName')], ['groupName' => [str_repeat('A', 5000)]]]]);
    lwPost([[$snapshot, [], ['description' => [str_repeat('B', 5000)]]]]);

    expect(strlen((string) $group->group->fresh()->name))->toBeLessThanOrEqual(120)
        ->and(strlen((string) $group->group->fresh()->description))->toBeLessThanOrEqual(500);
});

it('F6 answers an array value without a 500', function (string $case) {
    [$owner, , , $group] = auditGroup();
    test()->actingAs($owner);
    $snapshot = Livewire::test(GroupInfo::class, ['conversation' => $group])->snapshot;

    lwPost([$case === 'name'
        ? [$snapshot, [lwCall('updateGroupName')], ['groupName' => ['a']]]
        : [$snapshot, [], ['description' => ['a']]]])->assertOk();

    expect($group->group->fresh()->name)->toBe('Original')->and($group->group->fresh()->description)->toBeNull();
})->with(['name', 'description']);

it('F6 shows the stored name and description after a rejected one', function () {
    [$owner, , , $group] = auditGroup();
    $group->group->update(['description' => 'Stored about']);
    test()->actingAs($owner);
    $component = Livewire::test(GroupInfo::class, ['conversation' => $group]);

    $component->set('groupName', str_repeat('N', 121))->call('updateGroupName')->assertHasErrors('groupName')
        ->assertDontSeeHtml('>'.str_repeat('N', 121));
    $component->set('description', str_repeat('D', 501))->assertHasErrors('description')
        ->assertDontSeeHtml('whitespace-pre-line ">'.str_repeat('D', 501))
        ->assertSee('Original')->assertSee('Stored about');
});

it('F5 answers without a 500 when the database stays locked', function (string $case) {
    [$a, $b] = User::factory()->count(2)->create();
    $b->update(['name' => 'Bbb']);
    test()->actingAs($a);
    $needle = '1 = 0';
    $calls = $updates = [];

    if ($case === 'accept' || $case === 'dismiss') {
        $conversation = $a->sendMessageRequestTo($b);
        test()->actingAs($b);
        $component = Livewire::test(Chat::class, ['conversation' => $conversation->id]);
        $calls = [lwCall($case.'MessageRequest')];
    } elseif ($case === 'newchat') {
        $component = Livewire::test(NewChat::class)->set('search', 'Bbb');
        $calls = [lwCall('createConversation', $b->id, $b->getMorphClass())];
    } elseif ($case === 'newgroup') {
        testPanelProvider()->messageRequests(false);
        $component = Livewire::test(NewGroup::class)->set('name', 'x');
        $calls = [lwCall('create')];
        $needle = 'insert into "'.Wirechat::formatTableName('groups').'"';
    } elseif ($case === 'permissions') {
        $component = Livewire::test(Permissions::class, ['conversation' => $a->createGroup('g')]);
        $updates = ['allow_members_to_send_messages' => false];
    } else {
        $component = Livewire::test(GroupInfo::class, ['conversation' => $a->createGroup('g')]);
        $updates = ['description' => 'new'];
        $needle = 'update "'.Wirechat::formatTableName('groups').'"';
    }

    $snapshot = $component->snapshot;
    DB::listen(function ($query) use ($needle) {
        if (str_contains($query->sql, $needle)) {
            throw new PDOException('SQLSTATE[HY000]: General error: 5 database is locked');
        }
    });

    lwPost([[$snapshot, $calls, $updates]])->assertOk()->assertJsonPath('components.0.effects.dispatches.0.name', 'wirechat-toast');
})->with(['accept', 'dismiss', 'newchat', 'newgroup', 'permissions', 'description']);

it('F5 does not skip authorization when the lock error comes from a hydrate check', function () {
    [$owner, $member, , $group] = auditGroup();
    test()->actingAs($member);
    $snapshot = Livewire::test(Members::class, ['conversation' => $group])->snapshot;
    $group->participant($member)->removeByAdmin($owner);
    test()->actingAs($member);
    $thrown = false;
    DB::listen(function ($query) use (&$thrown) {
        if (! $thrown && str_starts_with($query->sql, 'select exists') && str_contains($query->sql, Wirechat::formatTableName('participants'))) {
            $thrown = true;
            throw new PDOException('database is locked');
        }
    });

    $response = lwPost([[$snapshot, [lwCall('$refresh')]]]);

    expect($thrown)->toBeTrue()->and($response->status())->not->toBe(200);
});

it('F5 shows the stored switch when a permission could not be saved', function () {
    $owner = User::factory()->create();
    test()->actingAs($owner);
    $group = $owner->createGroup('g');
    $snapshot = Livewire::test(Permissions::class, ['conversation' => $group])->snapshot;
    DB::listen(function ($query) {
        if (str_contains($query->sql, '1 = 0')) {
            throw new PDOException('database is locked');
        }
    });

    $response = lwPost([[$snapshot, [], ['allow_members_to_send_messages' => false]]])->assertOk();

    expect(json_decode($response->json('components.0.snapshot'), true)['data']['allow_members_to_send_messages'])->toBeTrue()
        ->and($group->group->fresh()->allow_members_to_send_messages)->toBeTrue();
});

it('F5 leaves no half made conversation behind the busy toast', function (string $case) {
    [$a, $b] = User::factory()->count(2)->create();
    $b->update(['name' => 'Bbb']);
    test()->actingAs($a);
    testPanelProvider()->messageRequests($case === 'newchat');

    if ($case === 'newchat') {
        $snapshot = Livewire::test(NewChat::class)->set('search', 'Bbb')->snapshot;
        $call = lwCall('createConversation', $b->id, $b->getMorphClass());
        $needle = '1 = 0';
    } else {
        $snapshot = Livewire::test(NewGroup::class)->set('name', 'x')->snapshot;
        $call = lwCall('create');
        $needle = 'insert into "'.Wirechat::formatTableName('groups').'"';
    }

    $before = DB::table(Wirechat::formatTableName('conversations'))->count();
    DB::listen(function ($query) use ($needle) {
        if (str_contains($query->sql, $needle)) {
            throw new PDOException('database is locked');
        }
    });

    lwPost([[$snapshot, [$call]]])->assertOk();

    expect(DB::table(Wirechat::formatTableName('conversations'))->count())->toBe($before);
})->with(['newchat', 'newgroup']);

it('F5 does not report a later action of the same request as busy', function () {
    [$sender, $recipient] = User::factory()->count(2)->create();
    test()->actingAs($sender);
    $conversation = $sender->sendMessageRequestTo($recipient);
    test()->actingAs($recipient);
    $snapshot = Livewire::test(Chat::class, ['conversation' => $conversation->id])->snapshot;
    DB::listen(function ($query) {
        if (str_starts_with($query->sql, 'insert into "'.Wirechat::formatTableName('messages').'"')) {
            throw new PDOException('database is locked');
        }
    });

    $response = lwPost([[$snapshot, [lwCall('acceptMessageRequest'), lwCall('sendMessage')], ['body' => 'hello']]]);

    expect($response->status())->toBe(500);
});

it('F5 does not call an accepted request busy when only its timestamp is locked', function () {
    [$sender, $recipient] = User::factory()->count(2)->create();
    test()->actingAs($sender);
    $conversation = $sender->sendMessageRequestTo($recipient);
    test()->actingAs($recipient);
    $snapshot = Livewire::test(Chat::class, ['conversation' => $conversation->id])->snapshot;
    // touch() writes nothing within the second the row was last saved in.
    test()->travel(1)->hours();
    $locked = false;
    DB::listen(function ($query) use (&$locked) {
        if (str_starts_with($query->sql, 'update "'.Wirechat::formatTableName('conversations').'" set "updated_at"')) {
            $locked = true;
            throw new PDOException('database is locked');
        }
    });

    $response = lwPost([[$snapshot, [lwCall('acceptMessageRequest')]]])->assertOk();

    expect($locked)->toBeTrue()
        ->and(collect($response->json('components.0.effects.dispatches'))->pluck('params.message'))
        ->toContain(__('wirechat::chat.message_request.messages.accepted'))
        ->not->toContain(__('wirechat::errors.busy'));
});
