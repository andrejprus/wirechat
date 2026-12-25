<?php

use App\Models\User;
use Livewire\Livewire;
use Wirechat\Wirechat\Livewire\Chat\Group\Members\Banned;
use Wirechat\Wirechat\Livewire\Chat\Group\Members\Members;
use Wirechat\Wirechat\Livewire\Chat\Group\Members\PastMembers;
use Wirechat\Wirechat\Livewire\Chats\Chats;
use Wirechat\Wirechat\Panel;
use Wirechat\Wirechat\Support\Like;

it('folds case for any letter in the default user search', function (string $needle) {
    User::factory()->create(['name' => 'Zoë ÄRGER Ωμέγας İstanbul Straße']);
    User::factory()->create(['name' => 'Somebody else']);
    $search = Panel::make()->id('plain')->searchableAttributes(['name']);

    expect($search->searchUsers($needle)->collection)->toHaveCount(1);
})->with(['ZOË', 'zoë', 'ärger', 'ωΜΈΓΑΣ', 'istanbul', 'İSTANBUL', 'strasse', 'STRAẞE']);

it('keeps wildcards ordinary characters while folding', function () {
    User::factory()->create(['name' => 'ÄB 100%']);
    User::factory()->create(['name' => 'äbc 1000']);
    $search = Panel::make()->id('plain')->searchableAttributes(['name']);

    expect($search->searchUsers('100%')->collection)->toHaveCount(1)
        ->and($search->searchUsers('_')->collection)->toHaveCount(0)
        ->and($search->searchUsers('äb')->collection)->toHaveCount(2);
});

it('searches empty values and numbers', function () {
    User::factory()->create(['name' => 'Ada']);
    $query = User::query()->where(function ($q) {
        Like::orWhereContains($q, 'email_verified_at', 'x');
        Like::orWhereContains($q, 'id', (string) User::query()->value('id'));
    });

    expect($query->count())->toBe(1);
});

it('folds case in the chat list, for people and for groups', function () {
    testPanelProvider()->searchableAttributes(['name']);
    $auth = User::factory()->create(['name' => 'Me']);
    $auth->createConversationWith(User::factory()->create(['name' => 'Øystein']), 'hello');
    $auth->createGroup('Éclair club');

    $chats = fn (string $needle) => Livewire::actingAs($auth)->test(Chats::class)->set('search', $needle);

    $chats('øYSTEIN')->assertSee('Øystein')->assertDontSee('Éclair club');
    $chats('éCLAIR')->assertSee('Éclair club')->assertDontSee('Øystein');
});

it('folds case in the member lists', function (string $component, string $state) {
    testPanelProvider()->searchableAttributes(['name']);
    $auth = User::factory()->create(['name' => 'Owner']);
    $conversation = $auth->createGroup('Test');
    $found = User::factory()->create(['name' => 'Ýrsa Found']);
    $other = User::factory()->create(['name' => 'Other Person']);

    foreach ([$found, $other] as $user) {
        $participant = $conversation->addParticipant($user);

        match ($state) {
            'member' => null,
            'banned' => $participant->banByAdmin($auth),
            'past' => $user->exitConversation($conversation),
        };
    }

    Livewire::actingAs($auth)
        ->test($component, ['conversation' => $conversation])
        ->set('search', 'ýRSA')
        ->assertSee('Ýrsa Found')
        ->assertDontSee('Other Person');
})->with([
    [Members::class, 'member'],
    [Banned::class, 'banned'],
    [PastMembers::class, 'past'],
]);
