<?php

use App\Models\User;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Livewire\Livewire;
use Wirechat\Wirechat\Facades\Wirechat;
use Wirechat\Wirechat\Livewire\Chat\Group\Members\AddMembers;
use Wirechat\Wirechat\Livewire\Chat\Group\Members\PastMembers;
use Wirechat\Wirechat\Livewire\New\Group;
use Wirechat\Wirechat\Models\Conversation;
use Wirechat\Wirechat\Tests\Support\PerformanceFixtures;

it('batches fresh contact and privacy reads when a selection is submitted', function (bool $new) {
    Queue::fake();
    testPanelProvider()->createChatAction()->createGroupAction()->messageRequests();
    $me = User::factory()->create();
    $this->actingAs($me);
    $peers = User::factory(5)->create(['name' => 'Candidate']);
    foreach ($peers as $peer) {
        $me->createConversationWith($peer);
    }
    $form = $new
        ? Livewire::test(Group::class)->set('name', 'Submit')
        : Livewire::test(AddMembers::class, ['conversation' => $me->createGroup('Submit')]);
    $form->set('search', 'Candidate');
    foreach ($peers as $peer) {
        $form->call('toggleMember', $peer->getKey(), $peer->getMorphClass());
    }
    $form->assertCount('selectedMembers', 5);
    $settings = Wirechat::settingModelTable();
    $participants = Wirechat::participantModelTable();
    $contacts = $privacy = $history = 0;
    DB::listen(function (QueryExecuted $event) use (&$contacts, &$privacy, &$history, $settings, $participants) {
        if (str_starts_with($event->sql, 'select "participantable_type", "participantable_id"') && str_contains($event->sql, ' in (select')) {
            $contacts++;
        }
        if (str_contains($event->sql, 'from "'.$settings.'"')) {
            $privacy++;
        }
        if (str_starts_with($event->sql, 'select * from "'.$participants.'"')
            && str_contains($event->sql, '"participantable_id" in (') && ! str_contains($event->sql, 'exited_at')) {
            $history++;
        }
    });
    $form->call($new ? 'create' : 'save')->assertHasNoErrors();
    $members = Conversation::latest('id')->firstOrFail()->participants()->pluck('participantable_id');
    expect($members->sort()->values()->all())->toBe([$me->id, ...$peers->modelKeys()])
        ->and($privacy)->toBe(1)
        ->and($contacts)->toBe(1)
        ->and($history)->toBe($new ? 0 : 1);
})->with([true, false]);

it('keeps every remaining past member when someone rejoins between tied pages', function () {
    Queue::fake();
    $this->travelTo(now()->startOfSecond());
    $me = User::factory()->create();
    $chat = $me->createGroup('History');
    PerformanceFixtures::members($chat, 23);
    $history = $chat->participants()->withoutParticipantable($me);
    $keys = $history->orderBy('id')->pluck('id');
    $history->update(['exited_at' => now()]);
    $component = Livewire::actingAs($me)->test(PastMembers::class, ['conversation' => $chat])
        ->assertCount('pastMembers', 10)
        ->assertSet('canLoadMore', true);
    $returning = $component->get('pastMembers')->first()->getKey();
    $chat->participants()->withExited()->whereKey($returning)->update(['exited_at' => null]);

    $component->call('loadMore')->call('loadMore')->assertSet('canLoadMore', false);
    expect($component->get('pastMembers')->modelKeys())->toBe($keys->reject(fn ($key) => $key === $returning)->values()->all());
});
