<?php

use App\Models\Admin;
use App\Models\User;
use Livewire\Livewire;
use Wirechat\Wirechat\Livewire\Chats\Chats;
use Wirechat\Wirechat\Panel;
use Wirechat\Wirechat\PanelRegistry;

beforeEach(function () {
    $this->auth = User::factory()->create(['id' => 1]);
    $this->auth->createConversationWith(User::factory()->create(['name' => 'Alphonse']), 'hello');
    $this->auth->createConversationWith(User::factory()->create(['name' => 'Beatrice']), 'hello');
});

function searchChats($user, array $params = [], string $term = 'Alphonse')
{
    return Livewire::actingAs($user)->test(Chats::class, $params)->set('search', $term);
}

function mountChats($user, array $params = [])
{
    return Livewire::actingAs($user)->test(Chats::class, $params);
}

test('the chats search survives a new mount of the list', function () {
    searchChats($this->auth);

    mountChats($this->auth)
        ->assertSet('search', 'Alphonse')
        ->assertSee('Alphonse')
        ->assertDontSee('Beatrice');
});

test('a cleared search stays cleared', function () {
    searchChats($this->auth)->set('search', '');

    mountChats($this->auth)->assertSet('search', '')->assertSee('Beatrice');
});

test('a remembered search is not shared between accounts', function () {
    searchChats($this->auth);

    mountChats(User::factory()->create())->assertSet('search', null);

    // Same key, other model type.
    mountChats(Admin::factory()->create(['id' => 1]))->assertSet('search', null);
});

test('a remembered search is not shared between panels or with the widget', function () {
    app(PanelRegistry::class)->register(Panel::make()->id('second')->chatsSearch());

    searchChats($this->auth);

    mountChats($this->auth, ['panel' => 'second'])->assertSet('search', null);
    mountChats($this->auth, ['widget' => true])->assertSet('search', null);

    searchChats($this->auth, ['panel' => 'second', 'widget' => true], 'Beatrice');

    mountChats($this->auth, ['panel' => 'second', 'widget' => true])->assertSet('search', 'Beatrice');
    mountChats($this->auth, ['panel' => testPanelProvider()->getId()])->assertSet('search', 'Alphonse');
});

test('a remembered search is ignored once the panel has no search field', function () {
    searchChats($this->auth);

    testPanelProvider()->chatsSearch(false);

    mountChats($this->auth)->assertSet('search', null)->assertSee('Beatrice');
});

test('the stored search is no longer than the search field allows', function () {
    searchChats($this->auth, term: str_repeat('a', 500));

    mountChats($this->auth)->assertSet('search', str_repeat('a', 100));
});
