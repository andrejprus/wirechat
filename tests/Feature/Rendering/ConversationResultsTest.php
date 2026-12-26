<?php

use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\View;
use Livewire\Livewire;
use Wirechat\Wirechat\Facades\Wirechat;
use Wirechat\Wirechat\Livewire\Chats\Chats;
use Wirechat\Wirechat\Tests\Support\LivewireProbe;
use Wirechat\Wirechat\Tests\Support\PerformanceFixtures;

beforeEach(function () {
    testPanelProvider()->chatsSearch()->settings()->createChatAction()->createGroupAction()->messageRequests();
    $this->actingAs($me = User::factory()->create());
    PerformanceFixtures::dialogs($me, 35);
    $this->searchResults = fn ($list, string $value, array $extra = []) => $list->update([
        ['method' => '$commit', 'params' => [], 'metadata' => ['type' => 'model.live']], ...$extra,
    ], ['search' => $value]);
});

it('isolates live search, empty state and paging without implicitly targeting the header', function (bool $widget) {
    $list = Livewire::test(Chats::class, ['widget' => $widget]);
    $children = $list->snapshot['memo']['children'];
    $probe = app(LivewireProbe::class);
    foreach (['Peer 2', null, 'Peer 1', 'unmatched name', ''] as $term) {
        [, $metrics] = $probe->measure(fn () => $term === null ? $list->call('loadMore') : ($this->searchResults)($list, $term));
        expect($list->effects)->not->toHaveKey('html')
            ->and($list->effects['islandFragments'])->toHaveCount(1)
            ->and($list->snapshot['memo']['children'])->toBe($children)
            ->and($metrics['root_renders'])->toBe(0)
            ->and($metrics['mounts'])->toBe(0)
            ->and($metrics['views'])->not->toHaveKeys(['livewire.chats.partials.header', 'livewire.chats.chats']);
        $html = $list->effects['islandFragments'][0];
        expect($html)->toContain('name=conversation-results|')->not->toContain('chats-search-field');
        match ($term) {
            'Peer 1' => expect($html)->toContain('Peer 19')->not->toContain('Peer 22'),
            null => expect($html)->toContain('Peer 20', 'id="conversation-1'.($widget ? '-'.$list->instance()->getId() : '').'"')->not->toContain('loadMoreButton'),
            'Peer 2' => expect($html)->toContain('Peer 29', 'loadMoreButton')->not->toContain('Peer 19'),
            'unmatched name' => expect($html)->toContain('chats-empty-state')->not->toContain('Peer 29', 'loadMoreButton'),
            '' => expect($html)->toContain('Peer 36', 'loadMoreButton')->not->toContain('chats-empty-state'),
        };
    }
    $list->assertCount('conversationIds', 10);
    $list->dispatch('refresh');
    expect($list->effects['html'])->toContain('Peer 36', 'chats-search-field');
})->with([false, true]);

it('keeps the session value, panel and actor scoped after a model commit', function () {
    $list = Livewire::test(Chats::class);
    ($this->searchResults)($list, 'Peer 15');
    Livewire::test(Chats::class)->assertSet('search', 'Peer 15')->assertSee('Peer 15')->assertDontSee('Peer 16');
    Livewire::test(Chats::class, ['widget' => true])->assertSet('search', null);
    Livewire::actingAs(User::factory()->create())->test(Chats::class)->assertSet('search', null)->assertDontSee('Peer 15');
});

it('keeps capabilities, pending counts and combined actions on the full list root', function (string $change) {
    $list = Livewire::test(Chats::class);
    match ($change) {
        'pending' => User::factory()->create()->sendMessageRequestTo(auth()->user()),
        'disabled' => testPanelProvider()->chatsSearch(false),
        'permissions' => Gate::before(static fn ($actor, $ability) => $ability === 'createChats' ? false : null),
        'settings' => testPanelProvider()->settings(false),
        'bundled' => null,
    };
    ($this->searchResults)($list, 'Peer 2', $change === 'bundled' ? [['method' => 'refreshLoadedChats', 'params' => []]] : []);
    expect($list->effects)->toHaveKey('html')->not->toHaveKey('islandFragments');
    $html = $list->effects['html'];
    match ($change) {
        'pending' => expect($html)->toMatch('/open-requests-drawer-button.*?>\s*1\s*<\/span>/s'),
        'disabled' => expect($html)->not->toContain('chats-search-field'),
        'permissions' => expect($html)->not->toContain('open-new-chat-modal-button'),
        'settings' => expect($html)->not->toContain('open-settings-drawer-button'),
        'bundled' => expect($html)->toContain('chats-search-field', 'Peer 29'),
    };
})->with(['pending', 'disabled', 'permissions', 'settings', 'bundled']);

it('checks current membership on every isolated page', function () {
    $list = Livewire::test(Chats::class);
    Wirechat::participantModelClass()::query()->whereParticipantable(auth()->user())->where('conversation_id', 35)->update(['exited_at' => now()]);
    $list->call('loadMore');
    expect($list->effects['html'] ?? $list->effects['islandFragments'][0])->toContain('Sample 34')->not->toContain('Sample 35');
});

it('preserves a custom render collection even when a subclass reuses the shipped template', function () {
    $list = Livewire::test(HostChatsWithSubset::class, ['panel' => testPanelProvider()->getId()]);
    $list->assertSee('Peer 36')->assertDontSee('Peer 35');
    ($this->searchResults)($list, 'Peer 1');
    expect($list->effects)->toHaveKey('html')->not->toHaveKey('islandFragments')
        ->and($list->effects['html'])->toContain('Peer 19')->not->toContain('Peer 18');
});

it('falls back to the complete published list if the host lacks a results island', function () {
    View::prependNamespace('wirechat', dirname(__DIR__, 2).'/Fixtures/PublishedList');
    $list = Livewire::test(Chats::class);
    ($this->searchResults)($list, 'Peer 2');
    expect($list->effects)->toHaveKey('html')->not->toHaveKey('islandFragments')
        ->and($list->effects['html'])->toContain('Host list', 'Peer 29')->not->toContain('Peer 19');
});

it('preserves independent HTML labels and stable Livewire keys for two widget lists', function () {
    $rendered = [];
    for ($i = 0; $i < 2; $i++) {
        $list = Livewire::test(Chats::class, ['widget' => true]);
        $id = $list->instance()->getId();
        $list->assertSeeHtml('for="chats-search-field-'.$id.'"')
            ->assertSeeHtml('id="chats-search-field-'.$id.'"');
        $drawer = $list->snapshot['memo']['children']['chats-drawer'];
        preg_match_all('/\sid="([^"]+)"/', $list->html(), $matches);
        $rendered[] = $matches[1];
        ($this->searchResults)($list, 'Peer 2');
        $first = $list->get('conversationIds')[0];
        expect($list->effects['islandFragments'][0])->toContain(
            "id=\"conversation-{$first}-{$id}\"", "wire:key=\"conversation-em-{$first}\""
        )->and($list->snapshot['memo']['children']['chats-drawer'])->toBe($drawer);
    }

    expect(array_intersect(...$rendered))->toBeEmpty();
});

class HostChatsWithSubset extends Chats
{
    public function render()
    {
        $this->initialize();

        return view('wirechat::livewire.chats.chats', ['conversations' => $this->conversations->take(1)]);
    }
}
