<?php

use App\Models\Admin;
use App\Models\User;
use Illuminate\Support\Facades\Queue;
use Livewire\Livewire;
use Wirechat\Wirechat\Livewire\Chat\Group\Members\Members;
use Wirechat\Wirechat\Models\Conversation;
use Wirechat\Wirechat\Models\Group;
use Wirechat\Wirechat\Models\Participant;
use Wirechat\Wirechat\Queries\GroupMembership;
use Wirechat\Wirechat\Tests\Support\PerformanceFixtures;
use Wirechat\Wirechat\Tests\Support\QueryProbe;

it('reuses only a complete group parent for policy checks and avoids a serialization cycle', function () {
    Queue::fake();
    $chat = User::factory()->create()->createGroup('Parent')->fresh();
    $projection = Conversation::query()->select('id', 'type')->findOrFail($chat->id);
    $projected = GroupMembership::forPolicy($projection);
    expect($projected->relationLoaded('conversation'))->toBeFalse()
        ->and($projected->conversation->getAttributes())->toHaveKey('disappearing_duration');

    $group = GroupMembership::forPolicy($chat);
    expect($group->relationLoaded('conversation'))->toBeTrue()
        ->and($group->conversation->is($chat))->toBeTrue()
        ->and($group->conversation->getRelations())->toBe([])
        ->and($chat->toArray()['group']['conversation'])->not->toHaveKey('group');
});

it('refreshes member policies without rehydrating every active ID or the current actor', function () {
    Queue::fake();
    $owner = User::factory()->create();
    $chat = $owner->createGroup('Checks');
    PerformanceFixtures::members($chat, 30);
    $dialog = Livewire::actingAs($owner)->test(Members::class, ['conversation' => $chat]);
    $dialog->call('loadMore')->assertCount('participants', 20);
    [, $profile] = app(QueryProbe::class)->measure(fn () => $dialog->call('$refresh'), profile: true);

    foreach ([Conversation::class, Participant::class, Group::class, User::class] as $class) {
        expect($profile['hydration'][$class]['repeated'])->toBe(0, $class);
    }
    expect($profile['hydration'][Participant::class]['count'])->toBe(20);
});

it('retains the right actor when another account type has the same ID and the actor is outside the search', function () {
    Queue::fake();
    $owner = User::factory()->create(['name' => 'Owner']);
    $chat = $owner->createGroup('Checks');
    $peer = Admin::factory()->create(['id' => $owner->id, 'name' => 'Other account']);
    $member = $chat->addParticipant($peer);
    $dialog = Livewire::actingAs($owner)->test(Members::class, ['conversation' => $chat]);
    $dialog->set('search', 'Other account')->assertCount('participants', 1)
        ->assertSeeHtml('wire:click="makeAdmin(\''.$member->id.'\')"');
    $member->exitConversation();
    $dialog->call('$refresh')->assertCount('participants', 0)
        ->assertSet('totalMembersCount', 1)->assertDontSee('Other account');
});
