<?php

use App\Models\Admin;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException;
use Livewire\Livewire;
use Symfony\Component\Process\ExecutableFinder;
use Symfony\Component\Process\Process;
use Wirechat\Wirechat\Facades\Wirechat;
use Wirechat\Wirechat\Livewire\Chats\Chats;
use Wirechat\Wirechat\Livewire\Chats\Requests;
use Wirechat\Wirechat\Livewire\Chats\Settings\Index;
use Wirechat\Wirechat\Livewire\Chats\Settings\Notifications;
use Wirechat\Wirechat\Livewire\Chats\Settings\SecurityPrivacy;
use Wirechat\Wirechat\Models\MessageRequest;
use Wirechat\Wirechat\Panel;
use Wirechat\Wirechat\PanelRegistry;
use Wirechat\Wirechat\Services\WirechatSettingsManager;
use Wirechat\Wirechat\Tests\Support\PerformanceFixtures;

it('requires a current account before restoring a populated list or request tab', function (string $class) {
    $actor = User::factory()->create();
    $actor->createConversationWith(User::factory()->create(), 'Hello');
    $component = Livewire::actingAs($actor)->test($class)->assertOk();

    Auth::logout();
    $component->call('$refresh')->assertUnauthorized();
})->with([Chats::class, Requests::class]);

it('does not apply an open preference window to the next account with the same id', function () {
    $actor = User::factory()->create();
    $next = Admin::factory()->create(['id' => $actor->id]);
    $window = Livewire::actingAs($actor)->test(SecurityPrivacy::class);
    Livewire::actingAs($next);
    $window->call('toggleReadReceipts')->assertForbidden();
    expect(Wirechat::settings($actor)->read_receipts_enabled)->toBeTrue()
        ->and(Wirechat::settings($next)->read_receipts_enabled)->toBeTrue();
});

it('uses the panel guard for remembered searches and preferences even when another guard is current', function () {
    config(['auth.guards.alternate' => config('auth.guards.web')]);
    $actor = User::factory()->create(['name' => 'Panel Owner']);
    $other = User::factory()->create(['name' => 'Web Owner']);
    Auth::guard('alternate')->setUser($actor);
    Auth::guard('web')->setUser($other);
    Auth::shouldUse('web');
    testPanelProvider()->guards(['alternate', 'web']);

    Livewire::test(Chats::class)->set('search', 'owner');
    Auth::shouldUse('web');
    Livewire::test(Index::class)->assertSee('Panel Owner')->assertDontSee('Web Owner');
    Livewire::test(Notifications::class)->call('toggleNotificationSetting', 'sound');
    expect(Wirechat::settings($actor)->sound_enabled)->toBeFalse()
        ->and(Wirechat::settings($other)->sound_enabled)->toBeTrue();

    Auth::guard('web')->setUser($actor);
    testPanelProvider()->guards(['web']);
    Livewire::test(Chats::class)->assertSet('search', null);
    testPanelProvider()->guards(['alternate']);
    Livewire::test(Chats::class)->assertSet('search', 'owner');
});

it('ignores malformed and oversized searches on mount as well as updates', function () {
    $user = User::factory()->create();
    Livewire::actingAs($user)->test(Chats::class, ['search' => ['x']])->assertSet('search', null);
    $term = str_repeat('я', 120);
    Livewire::test(Chats::class, ['search' => $term, 'widget' => true])->assertSet('search', str_repeat('я', 100))
        ->set('search', ['x'])->assertSet('search', null);
    Livewire::test(Chats::class, ['widget' => true])->assertSet('search', null);
});

it('drops hidden filters on capability changes while respecting an explicit host override', function () {
    $actor = User::factory()->create();
    $actor->createConversationWith(User::factory()->create(['name' => 'Visible peer']), 'Hello');
    $list = Livewire::actingAs($actor)->test(Chats::class)->set('search', 'Unmatched')->assertDontSee('Visible peer');
    testPanelProvider()->chatsSearch(false);
    $list->call('$refresh')->assertSet('search', null)->assertSee('Visible peer')->assertDontSeeHtml('id="chats-search-field"')
        ->set('search', 'Unmatched')->assertSet('search', null)->assertSee('Visible peer');
    testPanelProvider()->chatsSearch();
    $list->call('$refresh')->assertSeeHtml('id="chats-search-field"');
    Livewire::test(Chats::class)->assertSet('search', null);
    Livewire::test(Chats::class, ['chatsSearch' => false])->set('search', 'Unmatched')->assertSee('Visible peer');

    testPanelProvider()->chatsSearch(false);
    Livewire::test(Chats::class, ['chatsSearch' => true])->set('search', 'Unmatched')->assertDontSee('Visible peer');
});

it('refreshes enabled list actions without overwriting explicit host choices', function () {
    testPanelProvider()->createChatAction()->redirectToHomeAction();
    $list = Livewire::actingAs(User::factory()->create())->test(Chats::class)
        ->assertSeeHtml('id="open-new-chat-modal-button"')->assertSeeHtml('id="redirect-button"');
    $custom = Livewire::test(Chats::class, ['createChatAction' => true, 'redirectToHomeAction' => false]);

    testPanelProvider()->createChatAction(false)->redirectToHomeAction(false);
    $list->call('$refresh')->assertDontSeeHtml('id="open-new-chat-modal-button"')->assertDontSeeHtml('id="redirect-button"');
    $custom->call('$refresh')->assertSeeHtml('id="open-new-chat-modal-button"')->assertDontSeeHtml('id="redirect-button"');
});

it('honors policy changes on both creation buttons', function () {
    testPanelProvider()->createChatAction()->createGroupAction();
    $allow = true;
    Gate::before(function ($user, string $ability) use (&$allow) {
        return ! $allow && in_array($ability, ['createChats', 'createGroups'], true) ? false : null;
    });

    $list = Livewire::actingAs(User::factory()->create())->test(Chats::class)
        ->assertSeeHtml('id="open-new-chat-modal-button"')->assertSeeHtml('id="open-new-group-modal-button"');
    $allow = false;
    $list->call('$refresh')->assertDontSeeHtml('id="open-new-chat-modal-button"')->assertDontSeeHtml('id="open-new-group-modal-button"');
    $allow = true;
    $list->call('$refresh')->assertSeeHtml('id="open-new-chat-modal-button"')->assertSeeHtml('id="open-new-group-modal-button"');
});

it('leaves pending handoffs to their intended panel and consumes them only once', function () {
    $user = User::factory()->create();
    app(PanelRegistry::class)->register(Panel::make()->id('other')->groupInvitations());
    testPanelProvider()->groupInvitations();
    session([
        'wirechat_pending_invite_token' => 'panel-invite',
        'wirechat_pending_invite_panel' => 'test',
        'wirechat_pending_conversation_id' => 42,
        'wirechat_pending_conversation_panel' => 'test',
    ]);
    Livewire::actingAs($user)->test(Chats::class, ['panel' => 'other', 'widget' => true])
        ->assertSet('pendingInviteToken', null)->assertSet('pendingConversationId', null)->assertDontSee('panel-invite');
    Livewire::test(Chats::class)->assertSet('pendingInviteToken', 'panel-invite')->assertSet('pendingConversationId', 42);
    Livewire::test(Chats::class)->assertSet('pendingInviteToken', null)->assertSet('pendingConversationId', null);
});

it('keeps the cursor, handoffs, request tab and switches under server control', function (string $class, string $field, mixed $value) {
    $component = Livewire::actingAs(User::factory()->create())->test($class);
    expect(fn () => $component->set($field, $value))->toThrow(CannotUpdateLockedPropertyException::class);
})->with([
    [Chats::class, 'cursorId', 1],
    [Chats::class, 'cursorCreatedAt', '2030-01-01'],
    [Chats::class, 'cursorUpdatedAt', '2030-01-01'],
    [Chats::class, 'canLoadMore', true],
    [Chats::class, 'pendingInviteToken', 'changed'],
    [Chats::class, 'pendingConversationPanel', 'alternate'],
    [Chats::class, 'featureOverrides.chatsSearch', true],
    [Requests::class, 'activeTab', 'other'],
    [Notifications::class, 'enabled', false],
    [SecurityPrivacy::class, 'readReceipts', false],
]);

it('keeps all tied rows when a panel supplies the primary ordering', function () {
    $actor = User::factory()->create();
    PerformanceFixtures::dialogs($actor, 23);
    testPanelProvider()->modifyConversationsQuery(fn (Builder $query) => $query->orderBy($query->qualifyColumn('id')));

    Livewire::actingAs($actor)->test(Chats::class)
        ->assertSet('conversationIds', range(1, 10))
        ->call('loadMore')->assertSet('conversationIds', range(1, 20))
        ->dispatch('refresh-chats')->assertSet('conversationIds', range(1, 20))
        ->call('loadMore')->assertSet('conversationIds', range(1, 23))->assertSet('canLoadMore', false);
});

it('lets a hard reset win over a bundled depth-preserving refresh', function () {
    $actor = User::factory()->create();
    PerformanceFixtures::dialogs($actor, 21);
    $list = Livewire::actingAs($actor)->test(Chats::class)->call('loadMore')->assertCount('conversationIds', 20);
    $list->update(calls: [
        ['method' => 'refreshLoadedChats', 'params' => [], 'path' => ''],
        ['method' => 'hardRefresh', 'params' => [], 'path' => ''],
    ])->assertSet('conversationIds', range(21, 12));
});

it('keeps older results reachable when the entire visible page loses membership', function () {
    $actor = User::factory()->create();
    PerformanceFixtures::dialogs($actor, 11);
    $list = Livewire::actingAs($actor)->test(Chats::class);
    Wirechat::participantModelClass()::query()->whereParticipantable($actor)
        ->whereIn('conversation_id', $list->get('conversationIds'))->update(['exited_at' => now()]);

    $list->call('$refresh')->assertDontSee('Sample 11')->assertSeeHtml('dusk="loadMoreButton"')
        ->call('loadMore')->assertSee('Sample 1')->assertDontSee('Sample 11')->assertSet('canLoadMore', false);
});

it('distinguishes a zero preview from a request with no message', function () {
    $actor = User::factory()->create();
    $sender = User::factory()->create();
    $conversation = $sender->sendMessageRequestTo($actor);
    $sender->sendMessageTo($conversation, '0');
    Livewire::actingAs($actor)->test(Requests::class)
        ->assertDontSee(__('wirechat::chats.requests.labels.no_message'))
        ->assertSeeHtml('wire:target="openConversation"');
});

it('does not re-render the request list for an unrelated notification unless another call needs it', function () {
    $requests = Livewire::actingAs(User::factory()->create())->test(Requests::class);
    $requests->call('refreshFromNotify', ['is_request' => false]);
    expect($requests->effects)->not->toHaveKey('html');
    $requests->update(calls: [
        ['method' => 'refreshFromNotify', 'params' => [['is_request' => false]], 'path' => ''],
        ['method' => 'setActiveTab', 'params' => ['outgoing'], 'path' => ''],
    ])->assertSet('activeTab', 'outgoing');
    expect($requests->effects)->toHaveKey('html');
});

it('updates the visible request list immediately when the last request on a tab is resolved', function (string $event) {
    $actor = User::factory()->create();
    User::factory()->create(['name' => 'First sender'])->sendMessageRequestTo($actor);
    $actor->sendMessageRequestTo(User::factory()->create(['name' => 'Second recipient']));
    $requests = Livewire::actingAs($actor)->test(Requests::class)->assertSee('First sender');
    MessageRequest::query()->whereRecipient($actor)->sole()->dismiss($actor);
    $requests->call($event, ['is_request' => true])->assertSet('activeTab', 'outgoing')
        ->assertSee('Second recipient')->assertDontSee('First sender');
})->with(['refreshRequests', 'refreshFromNotify', 'refreshFromJs']);

it('renders the latest selected tab after a refresh in the same request', function () {
    $actor = User::factory()->create();
    User::factory()->create(['name' => 'First sender'])->sendMessageRequestTo($actor);
    $actor->sendMessageRequestTo(User::factory()->create(['name' => 'Second recipient']));
    $requests = Livewire::actingAs($actor)->test(Requests::class)->assertSee('First sender');
    $requests->update(calls: [
        ['method' => 'refreshRequests', 'params' => [], 'path' => ''],
        ['method' => 'setActiveTab', 'params' => ['outgoing'], 'path' => ''],
    ])->assertSet('activeTab', 'outgoing')->assertSee('Second recipient')->assertDontSee('First sender');
});

it('rechecks request availability on a later refresh', function () {
    $drawer = Livewire::actingAs(User::factory()->create())->test(Requests::class);
    testPanelProvider()->messageRequests(false);
    $drawer->call('$refresh')->assertNotFound();
});

it('never opens another account’s request or an obsolete one', function () {
    $actor = User::factory()->create();
    $peer = User::factory()->create();
    $peer->sendMessageRequestTo($actor);
    $request = MessageRequest::query()->sole();
    Livewire::actingAs(User::factory()->create())->test(Requests::class)
        ->call('openConversation', $request->id)->assertNotFound();

    $drawer = Livewire::actingAs($actor)->test(Requests::class);
    $request->dismiss($actor);
    $drawer->call('openConversation', $request->id)->assertNotFound();
});

it('restores the current master switch if another window disabled notifications', function () {
    $actor = User::factory()->create();
    $window = Livewire::actingAs($actor)->test(Notifications::class);
    app(WirechatSettingsManager::class)->updateFor($actor, ['notifications_enabled' => false]);

    $window->call('toggleNotificationSetting', 'sound')->assertSet('enabled', false)->assertSet('sound', true);
    expect(Wirechat::settings($actor)->sound_enabled)->toBeTrue();
});

it('reports busy storage without displaying a change that was not saved', function (string $class, string $method, array $arguments, string $field) {
    $actor = User::factory()->create();
    $window = Livewire::actingAs($actor)->test($class);
    $busy = true;
    DB::listen(function ($query) use (&$busy) {
        if ($busy && str_contains($query->sql, Wirechat::settingModel()->getTable())) {
            $busy = false;
            throw new PDOException('database is locked');
        }
    });

    $window->call($method, ...$arguments)->assertSet($field, true)
        ->assertDispatched('wirechat-toast', message: __('wirechat::errors.busy'));
    expect($actor->wirechatSettings()->exists())->toBeFalse();
    $window->call($method, ...$arguments)->assertSet($field, false);
})->with([
    [Notifications::class, 'toggleNotificationSetting', ['sound'], 'sound'],
    [SecurityPrivacy::class, 'toggleReadReceipts', [], 'readReceipts'],
]);

it('uses one pair of selection listeners per list and stable keys across a preview change', function () {
    $actor = User::factory()->create();
    PerformanceFixtures::dialogs($actor, 10);
    $list = Livewire::actingAs($actor)->test(Chats::class, ['widget' => true]);
    $html = $list->html();
    expect(substr_count($html, 'x-on:chat-opened.window'))->toBe(1)
        ->and(substr_count($html, 'x-on:chat-closed.window'))->toBe(1);
    preg_match_all('/wire:key="(conversation-em-[^"]+)"/', $html, $keys);
    expect($keys[1])->toHaveCount(10);
    $actor->sendMessageTo(User::findOrFail(11), 'Latest preview');
    $list->dispatch('refresh')->assertSee('Latest preview');
    preg_match_all('/wire:key="(conversation-em-[^"]+)"/', $list->html(), $updated);
    expect($updated[1])->toBe($keys[1]);
});

it('keeps selection local to the widget that opened the dialog', function () {
    $node = (new ExecutableFinder)->find('node');
    if ($node === null) {
        $this->markTestSkipped('Node is needed to exercise the rendered list controller.');
    }

    $list = Livewire::actingAs(User::factory()->create())->test(Chats::class, ['widget' => true]);
    preg_match('/x-data="([^"]+)"/', $list->html(), $controller);
    $script = 'const list = '.html_entity_decode($controller[1]).";\n".<<<'JS'
        const assert = require('node:assert/strict');
        const ownWidget = { getAttribute: name => name === 'wire:id' ? 'first' : null };
        list.$root = { closest: () => ownWidget };
        list.$wire = { panel: 'test' };
        function select(id, args = {}, source = null, conversation = id) {
            list.selectConversation({ target: { closest: () => source }, detail: { conversation, arguments: args } }, id);
        }
        select(1, {}, ownWidget);
        select(2, {}, {});
        select(3, { panel: 'other' });
        select(4, { widgetId: 'second' });
        assert.equal(list.$wire.selectedConversationId, 1);
        select('a-uuid', { widgetId: 'first' });
        select(null, {}, ownWidget, 1);
        assert.equal(list.selectedConversationId, 'a-uuid');
        select(null, {}, ownWidget, 'a-uuid');
        assert.equal(list.$wire.selectedConversationId, null);
        select(5);
        assert.equal(list.selectedConversationId, 5);
        JS;

    (new Process([$node, '--eval', $script]))->mustRun();
    $list->assertSeeHtml("widgetId: \$el.closest('[data-wc-widget]')");
});
