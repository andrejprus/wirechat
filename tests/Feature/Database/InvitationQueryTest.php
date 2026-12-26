<?php

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Queue;
use Livewire\Livewire;
use Wirechat\Wirechat\Livewire\Chat\Chat;
use Wirechat\Wirechat\Models\Group;
use Wirechat\Wirechat\Models\Invite;
use Wirechat\Wirechat\Panel;
use Wirechat\Wirechat\PanelRegistry;
use Wirechat\Wirechat\Support\InviteLookups;
use Wirechat\Wirechat\Tests\Support\PerformanceFixtures;
use Wirechat\Wirechat\Tests\Support\QueryProbe;

beforeEach(function () {
    Queue::fake();
    testPanelProvider()->groupInvitations()->registerRoutes(true);
    $this->owner = User::factory()->create();
    $this->group = $this->owner->createGroup('Preview group');
    $this->actingAs($this->owner);
});

it('loads distinct previews in one batch per rendered window and retains negative results', function () {
    PerformanceFixtures::invites($this->owner, $this->group, 8);
    $bad = testPanelProvider()->inviteRouteIfRegistered(Invite::generateToken());
    $this->owner->sendMessageTo($this->group, $bad);
    $this->owner->sendMessageTo($this->group, $bad);

    [$component, $trace] = app(QueryProbe::class)->measure(
        fn () => Livewire::test(Chat::class, ['conversation' => $this->group->id]), profile: true
    );
    $component->assertSee('Preview group');
    $lookups = app(InviteLookups::class);
    expect($lookups->previews)->toHaveCount(9)
        ->and(array_filter($lookups->previews))->toHaveCount(8)
        ->and(array_unique(array_column(array_filter($lookups->previews), 'members_count')))->toBe([1]);

    $queries = collect($trace['statements'])->filter(fn ($row) => str_contains($row['sql'], (new Invite)->getTable()));
    expect($queries)->toHaveCount(1);

    app()->forgetScopedInstances();
    $this->group->group->inviteLinks()->firstOrFail()->delete();
    $component->call('$refresh')->assertOk();
    expect(array_filter(app(InviteLookups::class)->previews))->toHaveCount(7);
});

it('does not reuse a preview when the body or panel changes', function () {
    $panel = testPanelProvider();
    $other = Panel::make()->id('other')->path('other')->groupInvitations();
    app(PanelRegistry::class)->register($other);
    $invite = primaryInviteFor($this->owner);
    $message = $this->owner->sendMessageTo($this->group, $panel->inviteRouteIfRegistered($invite->token));

    expect($message->groupInvitePreview($panel)['token'])->toBe($invite->token);
    $message->body = '/other/invites/'.$invite->token;
    expect($message->groupInvitePreview($other))->toBeNull();
    $message->body = $panel->inviteRouteIfRegistered(Invite::generateToken());
    expect($message->groupInvitePreview($panel))->toBeNull();
    $message->body = 'No link';
    expect($message->groupInvitePreview($panel))->toBeNull();
});

class HistoricPreviewGroup extends Group {}

it('batches older group subclasses without lazy loading and leaves other invite targets alone', function () {
    $panel = testPanelProvider();
    $tokens = [];
    foreach ([$this->group, $this->owner->createGroup('Second')] as $group) {
        $link = $group->group->inviteLinks()->create([
            'panel_id' => $panel->getId(), 'token' => Invite::generateToken(),
            'created_by_id' => $this->owner->id, 'created_by_type' => $this->owner->getMorphClass(),
        ]);
        $link->forceFill(['inviteable_type' => HistoricPreviewGroup::class])->save();
        $tokens[] = $link->token;
    }
    $other = primaryInviteFor($this->owner);
    $other->forceFill(['inviteable_type' => $this->group->getMorphClass(), 'inviteable_id' => $this->group->id])->save();
    $tokens[] = $other->token;
    $lazy = Model::preventsLazyLoading();
    try {
        Model::preventLazyLoading();
        $lookups = app(InviteLookups::class);
        [, $metrics] = app(QueryProbe::class)->measure(fn () => $lookups->loadPreviews($panel, $tokens));
        expect(array_column(array_filter($lookups->previews), 'name'))->toBe(['Preview group', 'Second'])
            ->and($lookups->previews[$panel->getId().':'.$other->token])->toBeNull()
            ->and($metrics['queries'])->toBe(5);
    } finally {
        Model::preventLazyLoading($lazy);
    }
});
