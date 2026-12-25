<?php

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException;
use Livewire\Livewire;
use Wirechat\Wirechat\Enums\ParticipantRole;
use Wirechat\Wirechat\Facades\Wirechat;
use Wirechat\Wirechat\Livewire\Chat\Chat;
use Wirechat\Wirechat\Livewire\Chat\Group\Info;
use Wirechat\Wirechat\Livewire\Chat\Group\Join\Requests;
use Wirechat\Wirechat\Livewire\Chat\Group\Links\ListLinks;
use Wirechat\Wirechat\Livewire\Chat\Group\Members\Banned;
use Wirechat\Wirechat\Livewire\Chat\Group\Members\Members;
use Wirechat\Wirechat\Livewire\Chat\Group\Members\PastMembers;
use Wirechat\Wirechat\Livewire\Chat\Group\Permissions;
use Wirechat\Wirechat\Models\Group;
use Wirechat\Wirechat\Models\Message;
use Wirechat\Wirechat\Policies\GroupPolicy;
use Workbench\App\Models\User;

/** A host policy whose answers each test decides. */
class HardeningGroupPolicy extends GroupPolicy
{
    /** @var array<string, bool> */
    public static array $answers = [];

    public function manageMembers($user, Group $group, $actorParticipant = null): bool
    {
        return self::$answers[__FUNCTION__] ?? parent::manageMembers($user, $group, $actorParticipant);
    }

    public function manageAdmins($user, Group $group, $actorParticipant = null): bool
    {
        return self::$answers[__FUNCTION__] ?? parent::manageAdmins($user, $group, $actorParticipant);
    }

    public function managePermissions($user, Group $group, $actorParticipant = null): bool
    {
        return self::$answers[__FUNCTION__] ?? parent::managePermissions($user, $group, $actorParticipant);
    }

    public function deleteGroup($user, Group $group, $actorParticipant = null): bool
    {
        return self::$answers[__FUNCTION__] ?? parent::deleteGroup($user, $group, $actorParticipant);
    }
}

beforeEach(function () {
    Storage::fake(Wirechat::storage()->disk());
    testPanelProvider()->attachments()->groupInvitations()->deleteChatAction()->registerRoutes(true);
    HardeningGroupPolicy::$answers = [];
    Gate::policy(Group::class, HardeningGroupPolicy::class);
});

/** An owner, a plain member and their group. */
function hardeningGroup(): array
{
    $owner = User::factory()->create();
    $member = User::factory()->create();
    $conversation = $owner->createGroup('Hardening');
    $conversation->addParticipant($member);

    return [$owner, $member, $conversation->fresh()];
}

function returnedBy($component): mixed
{
    return $component->effects['returns'][0] ?? null;
}

/* Response leak */

it('returns no message models from loadMessages', function () {
    [$owner, $member, $conversation] = hardeningGroup();
    $owner->sendMessageTo($conversation, 'Hello');

    $component = Livewire::actingAs($member)->test(Chat::class, ['conversation' => $conversation->id])
        ->call('loadMessages')
        ->assertOk();

    expect(returnedBy($component))->toBeNull()
        ->and(json_encode($component->effects['returns']))->not->toContain($owner->email)
        ->and(collect($component->get('loadedMessages'))->flatten(1))->toHaveCount(1);
});

/* Panel toggles */

it('refuses uploads of a kind the panel has turned off', function (string $toggle, string $property, string $file) {
    testPanelProvider()->{$toggle}(false);
    [, $member, $conversation] = hardeningGroup();

    Livewire::actingAs($member)->test(Chat::class, ['conversation' => $conversation->id])
        ->set($property, [UploadedFile::fake()->create($file, 1)])
        ->call('sendMessage')
        ->assertStatus(403);

    expect(Message::count())->toBe(0)
        ->and(Storage::disk(Wirechat::storage()->disk())->allFiles(Wirechat::storage()->attachmentsDirectory()))->toBe([]);
})->with([
    'media off' => ['mediaAttachments', 'media', 'photo.png'],
    'files off' => ['fileAttachments', 'files', 'notes.pdf'],
]);

it('still accepts the kind that stays on', function (string $toggle, string $property, string $file) {
    testPanelProvider()->{$toggle}(false);
    [, $member, $conversation] = hardeningGroup();

    Livewire::actingAs($member)->test(Chat::class, ['conversation' => $conversation->id])
        ->set($property, [UploadedFile::fake()->create($file, 1)])
        ->call('sendMessage')
        ->assertOk()
        ->assertHasNoErrors();

    expect(Message::count())->toBe(1);
})->with([
    'media off' => ['mediaAttachments', 'files', 'notes.pdf'],
    'files off' => ['fileAttachments', 'media', 'photo.png'],
]);

it('sends a like only when the panel enables the heart', function (bool $enabled) {
    testPanelProvider()->heart($enabled);
    [, $member, $conversation] = hardeningGroup();

    Livewire::actingAs($member)->test(Chat::class, ['conversation' => $conversation->id])
        ->call('sendLike')
        ->assertStatus($enabled ? 200 : 403);

    expect(Message::count())->toBe($enabled ? 1 : 0);
})->with([true, false]);

/* Host group policy. Group components turn a refused action into a toast. */

it('asks the host policy before managing members', function () {
    [$owner, $member, $conversation] = hardeningGroup();
    $participant = $conversation->participant($member);
    HardeningGroupPolicy::$answers = ['manageMembers' => false];

    foreach (['removeFromGroup', 'blockMember'] as $action) {
        Livewire::actingAs($owner)->test(Members::class, ['conversation' => $conversation])
            ->call($action, $participant->id)
            ->assertDispatched('wirechat-toast');
    }

    foreach ([Banned::class, PastMembers::class] as $dialog) {
        Livewire::actingAs($owner)->test($dialog, ['conversation' => $conversation])->assertStatus(403);
    }

    expect($member->belongsToConversation($conversation->fresh()))->toBeTrue();
});

it('lets the host policy give a plain member control of members', function () {
    [, $member, $conversation] = hardeningGroup();
    $removed = User::factory()->create();
    $other = $conversation->addParticipant($removed);
    HardeningGroupPolicy::$answers = ['manageMembers' => true];

    foreach ([Banned::class, PastMembers::class] as $dialog) {
        Livewire::actingAs($member)->test($dialog, ['conversation' => $conversation])->assertOk();
    }

    Livewire::actingAs($member)->test(Members::class, ['conversation' => $conversation])
        ->call('removeFromGroup', $other->id)
        ->assertNotDispatched('wirechat-toast');

    expect($removed->belongsToConversation($conversation->fresh()))->toBeFalse();
});

it('asks the host policy before changing admins', function (bool $allowed) {
    [$owner, $member, $conversation] = hardeningGroup();
    $target = $conversation->addParticipant(User::factory()->create());
    HardeningGroupPolicy::$answers = ['manageAdmins' => $allowed];

    Livewire::actingAs($allowed ? $member : $owner)->test(Members::class, ['conversation' => $conversation])
        ->call('makeAdmin', $target->id);

    expect($target->fresh()->role)->toBe($allowed ? ParticipantRole::ADMIN : ParticipantRole::PARTICIPANT);
})->with([true, false]);

it('asks the host policy before changing permissions', function (bool $allowed) {
    [$owner, $member, $conversation] = hardeningGroup();
    $actor = $allowed ? $member : $owner;
    $conversation->group->forceFill(['allow_members_to_add_others' => false])->save();
    HardeningGroupPolicy::$answers = ['managePermissions' => $allowed];

    $component = Livewire::actingAs($actor)->test(Permissions::class, ['conversation' => $conversation])
        ->assertStatus($allowed ? 200 : 403);

    if ($allowed) {
        $component->set('allow_members_to_add_others', true)->assertOk();
    }

    expect((bool) $conversation->group->fresh()->allow_members_to_add_others)->toBe($allowed);
})->with([true, false]);

it('asks the host policy again when an open permissions dialog saves', function () {
    [$owner, , $conversation] = hardeningGroup();
    $conversation->group->forceFill(['allow_members_to_add_others' => false])->save();
    $component = Livewire::actingAs($owner)->test(Permissions::class, ['conversation' => $conversation]);
    HardeningGroupPolicy::$answers = ['managePermissions' => false];

    $component->set('allow_members_to_add_others', true)->assertStatus(403);

    expect((bool) $conversation->group->fresh()->allow_members_to_add_others)->toBeFalse();
});

it('asks the host policy before deleting a group', function () {
    $owner = User::factory()->create();
    $conversation = $owner->createGroup('Doomed');
    HardeningGroupPolicy::$answers = ['deleteGroup' => false];

    Livewire::actingAs($owner)->test(Info::class, ['conversation' => $conversation])
        ->call('deleteGroup')
        ->assertDispatched('wirechat-toast');

    expect($conversation->participant($owner)->conversation_deleted_at)->toBeNull();
});

/* Page sizes */

it('does not let the browser choose a page size', function (string $component, string $property) {
    [$owner, , $conversation] = hardeningGroup();

    $test = Livewire::actingAs($owner)->test($component, ['conversation' => $component === Chat::class ? $conversation->id : $conversation]);

    expect(fn () => $test->set($property, 100000))->toThrow(CannotUpdateLockedPropertyException::class);
})->with([
    [Chat::class, 'chunk'],
    [Members::class, 'perPage'],
    [PastMembers::class, 'perPage'],
    [ListLinks::class, 'perPage'],
    [Requests::class, 'visibleRequestCount'],
]);

it('still grows the locked page sizes on load more', function () {
    [$owner, , $conversation] = hardeningGroup();

    Livewire::actingAs($owner)->test(ListLinks::class, ['conversation' => $conversation])
        ->call('loadMore')->assertSet('perPage', 13);
    Livewire::actingAs($owner)->test(Requests::class, ['conversation' => $conversation])
        ->call('loadMore')->assertSet('visibleRequestCount', 10);
});

/* Client-callable checks */

it('only answers canPostMessages about the signed-in participant', function () {
    [$owner, $member, $conversation] = hardeningGroup();
    $conversation->group->forceFill(['allow_members_to_send_messages' => false])->save();
    $component = Livewire::actingAs($member)->test(Chat::class, ['conversation' => $conversation->id]);

    // The owner is an admin and may post; a member must not learn that through this method.
    $component->call('canPostMessages', $conversation->participant($owner)->id);
    expect(returnedBy($component))->toBeFalse();

    $conversation->group->forceFill(['allow_members_to_send_messages' => true])->save();
    $component = Livewire::actingAs($member)->test(Chat::class, ['conversation' => $conversation->id]);
    $component->call('canPostMessages', $conversation->participant($member)->id);
    expect(returnedBy($component))->toBeTrue();
});

it('only answers canMessageParticipant about members of the open group', function () {
    [$owner, $member, $conversation] = hardeningGroup();
    $elsewhere = User::factory()->create()->createGroup('Other');
    $stranger = $elsewhere->participants()->first();
    $component = Livewire::actingAs($member)->test(Members::class, ['conversation' => $conversation]);

    $component->call('canMessageParticipant', $stranger->id);
    expect(returnedBy($component))->toBeFalse();

    $component->call('canMessageParticipant', $conversation->participant($owner)->id);
    expect(returnedBy($component))->toBeTrue();
});

it('does not let the browser claim it may answer a message request', function () {
    [, $member, $conversation] = hardeningGroup();
    $component = Livewire::actingAs($member)->test(Chat::class, ['conversation' => $conversation->id]);

    expect(fn () => $component->set('canRespondToMessageRequest', true))
        ->toThrow(CannotUpdateLockedPropertyException::class);
});
