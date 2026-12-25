<?php

use App\Models\User;
use Livewire\Livewire;
use Wirechat\Wirechat\Livewire\Chat\Group\Members\Members;
use Wirechat\Wirechat\Livewire\Concerns\ModalComponent;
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
