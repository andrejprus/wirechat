<?php

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Wirechat\Wirechat\Facades\Wirechat;
use Wirechat\Wirechat\Livewire\Chat\Group\Info;
use Wirechat\Wirechat\Livewire\Chat\Group\Join\Requests;
use Wirechat\Wirechat\Queries\GroupMembership;

it('stops at the first other active group member when denying deletion', function () {
    testPanelProvider()->deleteChatAction();
    $owner = User::factory()->create();
    $group = $owner->createGroup('Group');
    $group->addParticipant(User::factory()->create());
    $screen = Livewire::actingAs($owner)->test(Info::class, ['conversation' => $group]);

    $queries = [];
    DB::listen(function ($event) use (&$queries) {
        if (str_contains($event->sql, Wirechat::participantModelTable()) && str_contains($event->sql, '"role" != ?')) {
            $queries[] = $event->sql;
        }
    });
    $screen->call('deleteGroup')->assertDispatched('wirechat-toast', type: 'error');

    expect($queries)->toHaveCount(1)
        ->and($queries[0])->toStartWith('select exists(')
        ->and($group->fresh())->not->toBeNull();
});

it('keeps the newest pending requests first across pages when timestamps tie', function () {
    $this->freezeSecond();
    testPanelProvider()->groupInvitations(true);
    $owner = User::factory()->create();
    $conversation = $owner->createGroup('Group');
    foreach (User::factory()->count(11)->create() as $user) {
        $conversation->group->requestToJoin($user);
    }
    $ids = $conversation->group->pendingJoinRequests()->orderByDesc('id')->pluck('id')->all();
    $screen = Livewire::actingAs($owner)->test(Requests::class, ['conversation' => $conversation]);

    foreach ([5, 10, 11] as $limit) {
        if ($limit > 5) {
            $screen->call('loadMore');
        }
        $screen->assertViewHas('requests', fn ($requests) => $requests->modelKeys() === array_slice($ids, 0, $limit))
            ->assertSet('hasMoreRequests', $limit < 11);
    }
    $screen->call('dismiss', $ids[0])
        ->assertViewHas('requests', fn ($requests) => $requests->modelKeys() === array_slice($ids, 1));
});

it('can read ordered member previews and review pages without sorting every match', function () {
    $owner = User::factory()->create();
    $conversation = $owner->createGroup('Group');
    $reads = [
        GroupMembership::preview($conversation),
        $conversation->group->pendingJoinRequests()->latest()->orderByDesc('id')->limit(6)->select('id'),
    ];
    foreach ($reads as $query) {
        $base = $query->toBase();
        $plan = DB::select('explain query plan '.$base->toSql(), $base->getBindings());
        $lines = implode("\n", array_column($plan, 'detail'));
        expect($lines)->toContain('SEARCH ')->not->toContain('TEMP B-TREE');
    }
});
