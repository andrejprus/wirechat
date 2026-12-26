<?php

use App\Models\User;
use App\Providers\Wirechat\TestPanelProvider;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Livewire\Attributes\Locked;
use Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException;
use Livewire\Livewire;
use Symfony\Component\Process\ExecutableFinder;
use Symfony\Component\Process\Process;
use Wirechat\Wirechat\Livewire\Chat\Drawer;
use Wirechat\Wirechat\Livewire\Chat\Group\Members\Members;
use Wirechat\Wirechat\Livewire\Chats\ChatsDrawer;
use Wirechat\Wirechat\Livewire\Concerns\ModalComponent;
use Wirechat\Wirechat\Livewire\Modals\Modal;
use Wirechat\Wirechat\Livewire\Widgets\Wirechat;
use Wirechat\Wirechat\Models\Conversation;
use Wirechat\Wirechat\Panel;
use Wirechat\Wirechat\PanelRegistry;
use Wirechat\Wirechat\Support\Enums\MessageRequestTab;

class WirechatShellConversation extends Conversation {}

abstract class AbstractShellDialog extends ModalComponent {}

class WirechatShellDialog extends ModalComponent
{
    #[Locked]
    public string $section = 'root';

    public ?MessageRequestTab $tab = null;

    public ?Conversation $conversation = null;

    public function render(): string
    {
        return '<div>{{ $section }} {{ $tab?->value }}</div>';
    }
}

beforeEach(function () {
    Livewire::component('host.shell-dialog', WirechatShellDialog::class);
});

dataset('wirechat dialog hosts', [
    'modal' => [Modal::class, 'openWirechatModal', 'destroyWirechatModal', 'components', 'activeComponent'],
    'conversation' => [Drawer::class, 'openChatDrawer', 'destroyChatDrawer', 'drawerComponents', 'activeDrawerComponent'],
    'list' => [ChatsDrawer::class, 'openChatListDrawer', 'destroyChatListDrawer', 'drawerComponents', 'activeDrawerComponent'],
]);

it('keeps destruction scoped to the host even when two dialogs have the same arguments', function ($class, $open, $destroy, $entries, $active) {
    $first = Livewire::test($class)->call($open, 'host.shell-dialog');
    $second = Livewire::test($class)->call($open, 'host.shell-dialog');
    $id = $first->get($active);
    $other = $second->get($active);

    $first->dispatch($destroy, id: $id)->assertSet($active, null);
    $second->dispatch($destroy, id: $id)->assertSet($active, $other)->assertCount($entries, 1);
})->with('wirechat dialog hosts');

it('restores a surviving entry and clears active state when the last dialog is destroyed', function ($class, $open, $destroy, $entries, $active) {
    $host = Livewire::test($class)
        ->assertSet($active, null)
        ->dispatch($open, component: 'host.shell-dialog', arguments: ['section' => 'first', 'tab' => 'incoming'])
        ->assertSee('first incoming');
    $first = $host->get($active);
    $firstChild = $host->snapshot['memo']['children'][$first];

    $host->call($open, 'host.shell-dialog', ['section' => 'second']);
    $second = $host->get($active);

    $host->call($open, 'host.shell-dialog', ['section' => 'first', 'tab' => 'incoming'], ['closeOnEscape' => false])
        ->assertSet($active, $first)
        ->assertCount($entries, 2)
        ->assertSet("$entries.$first.modalAttributes.closeOnEscape", false);

    expect($host->snapshot['memo']['children'][$first])->toBe($firstChild);

    $host->call($destroy, 'stale')->assertSet($active, $first)
        ->dispatch($destroy, id: $first)->assertSet($active, $second)
        ->call($destroy, $second)->assertSet($active, null)
        ->assertSet($entries, [])
        ->call($open, 'host.shell-dialog', ['section' => 'again'])
        ->assertSee('again')
        ->call('resetState')->assertSet($active, null)
        ->assertSet($entries, []);
})->with('wirechat dialog hosts');

it('pops and skips dialogs without destroying retained state or accepting stale returns', function ($class, $open, $destroy, $entries, $active) {
    $host = Livewire::test($class)->call($open, 'host.shell-dialog');
    $root = $host->get($active);
    $host->call($open, 'host.shell-dialog', ['section' => 'skip']);
    $skip = $host->get($active);
    $host->call($open, 'host.shell-dialog', ['section' => 'retain']);
    $retain = $host->get($active);
    $child = $host->snapshot['memo']['children'][$retain];

    $host->call('returnToDialog', $skip, null)->assertSet($active, $retain)
        ->call('returnToDialog', $retain, 'unknown')->assertSet($active, $retain)
        ->call('returnToDialog', $retain, $root, true)->assertSet($active, $root)
        ->assertCount($entries, 2);

    expect($host->get($entries))->not->toHaveKey($skip)
        ->and($host->snapshot['memo']['children'][$retain])->toBe($child);

    $host->call($open, 'host.shell-dialog', ['section' => 'retain'], ['destroyOnClose' => true])
        ->assertSet($active, $retain)
        ->call('returnToDialog', $retain, $root)->assertSet($active, $root)
        ->assertCount($entries, 1)
        ->call('returnToDialog', $root, null)
        ->assertSet($active, null)
        ->assertSet($entries, []);
})->with('wirechat dialog hosts');

it('refuses browser edits of the active dialog id', function ($class, $open, $destroy, $entries, $active) {
    $host = Livewire::test($class);
    expect(fn () => $host->set($active, 'untrusted'))->toThrow(CannotUpdateLockedPropertyException::class);
})->with('wirechat dialog hosts');

it('keeps reflection helpers available to PHP without making them browser actions', function () {
    $host = Livewire::test(Modal::class);
    $dialog = new WirechatShellDialog;
    $props = $host->instance()->resolveComponentProps(['tab' => 'outgoing', 'conversation' => null], $dialog);
    expect($props->all())->toBe(['tab' => MessageRequestTab::Outgoing, 'conversation' => null]);

    $host->call('getPublicPropertyTypes', [])->assertForbidden();
    Livewire::test(Drawer::class)->call('resolveComponentProps', [], 'invalid')->assertForbidden();
});

it('keeps drafts for two widget owners in separate modal children', function () {
    $host = Livewire::test(Modal::class)
        ->call('openWirechatModal', 'host.shell-dialog');
    $standalone = $host->get('activeComponent');
    $host->call('openWirechatModal', 'host.shell-dialog', [], ['widgetId' => 'widget-one'])
        ->assertSeeHtml('data-wc-widget-owner="widget-one"');
    $one = $host->get('activeComponent');
    $host->call('openWirechatModal', 'host.shell-dialog', [], ['widgetId' => 'widget-two'])
        ->assertCount('components', 3)
        ->assertSeeHtml('data-wc-widget-owner="widget-two"');
    $two = $host->get('activeComponent');

    $host->call('returnToDialog', $two, $one)
        ->assertSet('activeComponent', $one)
        ->call('openWirechatModal', 'host.shell-dialog', [], ['closeOnEscape' => false])
        ->assertSet('activeComponent', $standalone)
        ->assertCount('components', 3);
});

it('rejects unknown and abstract modal targets before construction', function ($component) {
    Livewire::component('host.abstract-dialog', AbstractShellDialog::class);
    Livewire::test(Modal::class)
        ->call('openWirechatModal', $component)
        ->assertForbidden();
})->with(['host.unknown-dialog', 'host.abstract-dialog']);

it('rejects invalid dialog arguments before mounting the child', function ($component, $arguments, $attributes) {
    Livewire::test(Modal::class)
        ->call('openWirechatModal', $component, $arguments, $attributes)
        ->assertStatus(422);
})->with([
    'name' => [[], [], []],
    'arguments' => ['host.shell-dialog', 'bad', []],
    'attributes' => ['host.shell-dialog', [], 'bad'],
    'enum' => ['host.shell-dialog', ['tab' => 'unknown'], []],
    'model' => ['host.shell-dialog', ['conversation' => [1]], []],
    'missing conversation' => ['wirechat.chat.group.members.list', [], []],
    'missing invite' => ['wirechat.chat.group.links.send', ['conversation' => 1], []],
    'invalid widget owner' => ['host.shell-dialog', [], ['widgetId' => []]],
    'invalid widget' => ['wirechat.new.chat', ['widget' => ['yes']], []],
    'invalid form field' => ['wirechat.new.group', ['showAddMembers' => ['yes']], []],
    'invalid token' => ['wirechat.chat.group.join.lobby', ['token' => []], []],
]);

it('does not seed a locked member page size through the dynamic child mount', function () {
    $owner = User::factory()->create();
    $group = $owner->createGroup('Membership');
    $group->addParticipant(User::factory()->create(['name' => 'Second member']));

    $drawer = Livewire::actingAs($owner)->test(Drawer::class)
        ->call('openChatDrawer', 'wirechat.chat.group.members', ['conversation' => $group->id, 'perPage' => 0])
        ->assertSeeLivewire(Members::class)
        ->assertSee('Second member');

    $entry = $drawer->get('drawerComponents')[$drawer->get('activeDrawerComponent')];
    expect($entry['arguments'])->not->toHaveKey('perPage')
        ->and($entry['attributes'])->toBe($entry['arguments']);
});

it('resolves model overrides for dialog arguments', function () {
    config(['wirechat.models.conversation' => WirechatShellConversation::class]);
    $conversation = Conversation::factory()->create();
    $host = Livewire::test(Modal::class)
        ->call('openWirechatModal', 'host.shell-dialog', ['conversation' => $conversation->id]);
    $entry = $host->get('components')[$host->get('activeComponent')];
    expect($entry['arguments']['conversation'])->toBeInstanceOf(WirechatShellConversation::class);
});

it('routes panel-specific opens only to their drawer, also accepting its provider', function ($class, $open) {
    app(PanelRegistry::class)->register(Panel::make()->id('other')->path('other'));
    $host = Livewire::test($class, ['panel' => 'test'])
        ->dispatch($open, component: 'host.shell-dialog', arguments: ['panel' => 'other'])
        ->assertSet('drawerComponents', [])
        ->dispatch($open, component: 'host.shell-dialog', arguments: ['panel' => TestPanelProvider::class])
        ->assertCount('drawerComponents', 1)
        ->call('resetState')
        ->dispatch($open, component: 'host.shell-dialog');
    $entry = $host->get('drawerComponents')[$host->get('activeDrawerComponent')];
    expect($entry['arguments']['panel'])->toBe('test');
    expect(fn () => $host->set('panel', 'other'))->toThrow(CannotUpdateLockedPropertyException::class);
})->with([
    [Drawer::class, 'openChatDrawer'],
    [ChatsDrawer::class, 'openChatListDrawer'],
]);

it('keeps only the active widget chat, ignores stale events and clears selection on destroy', function () {
    $user = User::factory()->create();
    $one = $user->createConversationWith(User::factory()->create());
    $two = $user->createConversationWith(User::factory()->create());
    $host = Livewire::actingAs($user)->test(Wirechat::class)
        ->dispatch('open-chat', conversation: $one->id, arguments: ['widgetId' => 'different'])
        ->assertSet('widgetComponents', [])
        ->dispatch('open-chat', conversation: $one->id, arguments: ['panel' => 'other'])
        ->assertSet('widgetComponents', [])
        ->dispatch('open-chat', conversation: $one->id);

    $first = $host->get('activeWirechatWidgetComponent');
    $host->call('openChatWidget', $one->id)->assertSet('activeWirechatWidgetComponent', $first)
        ->dispatch('openChatWidget', conversation: $two->id)
        ->assertCount('widgetComponents', 1)
        ->dispatch('destroyChatWidget', id: $first)
        ->assertSet('selectedConversationId', $two->id)
        ->set('selectedConversationId', $one->id)
        ->assertSet('selectedConversationId', $two->id)
        ->dispatch('destroyChatWidget', id: $host->get('activeWirechatWidgetComponent'))
        ->assertSet('activeWirechatWidgetComponent', null)
        ->assertSet('selectedConversationId', null)
        ->assertSet('widgetComponents', [])
        ->dispatch('open-chat', conversation: $one->id)
        ->assertSet('selectedConversationId', $one->id)
        ->dispatch('closeChatWidget')->assertSet('selectedConversationId', null);
    expect(fn () => $host->set('activeWirechatWidgetComponent', 'untrusted'))->toThrow(CannotUpdateLockedPropertyException::class);
});

it('validates widget events before using their values', function ($conversation, $arguments, $attributes) {
    Livewire::actingAs(User::factory()->create())->test(Wirechat::class)
        ->call('openChatWidget', $conversation, $arguments, $attributes)
        ->assertStatus(422);
})->with([
    'nested id' => [['conversation' => []], [], []],
    'empty id' => ['', [], []],
    'attributes' => [1, [], false],
    'arguments' => [1, true, []],
]);

it('omits the widget render only when an unrelated open arrives alone', function (array $scope) {
    $actor = User::factory()->create();
    $conversation = $actor->createConversationWith(User::factory()->create());
    $widget = Livewire::actingAs($actor)->test(Wirechat::class)
        ->dispatch('open-chat', conversation: $conversation->id, arguments: $scope)
        ->assertSet('widgetComponents', []);

    expect($widget->effects)->not->toHaveKey('html');

    $widget->update(calls: [
        ['method' => 'openChatWidget', 'params' => [$conversation->id, $scope]],
        ['method' => 'openChatWidget', 'params' => [$conversation->id]],
    ])->assertSet('selectedConversationId', $conversation->id);
    expect($widget->effects['html'] ?? '')->toContain('wirechat.chat');
})->with([
    'other host' => [['widgetId' => 'other']],
    'other panel' => [['panel' => 'other']],
]);

it('rechecks access when reopening an already mounted widget child', function (bool $closeFirst) {
    $user = User::factory()->create();
    $group = User::factory()->create()->createGroup('Membership');
    $group->addParticipant($user);
    $host = Livewire::actingAs($user)->test(Wirechat::class)
        ->dispatch('open-chat', conversation: $group->id)->assertOk();

    $group->participant($user)->delete();
    if ($closeFirst) {
        $host->update(calls: [
            ['method' => 'closeChatWidget', 'params' => []],
            ['method' => 'openChatWidget', 'params' => [$group->id]],
        ])->assertForbidden();
    } else {
        $host->dispatch('open-chat', conversation: $group->id)->assertForbidden();
    }
})->with(['repeated open' => false, 'bundled close and reopen' => true]);

it('checks the viewer and membership when reusing an existing group dialog', function ($reason, $back) {
    $actor = User::factory()->create();
    $owner = User::factory()->create();
    $group = $owner->createGroup('Membership');
    $group->addParticipant($actor);
    $dialog = Livewire::actingAs($actor)->test(Drawer::class)
        ->call('openChatDrawer', 'wirechat.chat.group.members', ['conversation' => $group->id])
        ->assertOk();
    $members = $dialog->get('activeDrawerComponent');
    if ($back) {
        $dialog->call('openChatDrawer', 'host.shell-dialog');
    }

    match ($reason) {
        'logout' => Auth::logout(),
        'different viewer' => Livewire::actingAs($owner),
        'removed' => $group->participant($actor)->delete(),
    };
    if ($back) {
        $dialog->call('returnToDialog', $dialog->get('activeDrawerComponent'), $members);
    } else {
        $dialog->call('openChatDrawer', 'wirechat.chat.group.members', ['conversation' => $group->id]);
    }
    $dialog->assertStatus($reason === 'logout' ? 401 : 403);
})->with(['logout', 'different viewer', 'removed'])->with(['reopen' => false, 'back' => true]);

it('accepts a legacy selection update bundled with a widget-scoped open', function () {
    $actor = User::factory()->create();
    $chat = $actor->createConversationWith(User::factory()->create());
    $widget = Livewire::actingAs($actor)->test(Wirechat::class);
    $widget->update(calls: [[
        'method' => '__dispatch',
        'params' => ['open-chat', [
            'conversation' => $chat->id,
            'arguments' => ['panel' => 'test', 'widgetId' => $widget->instance()->getId()],
        ]],
    ]], updates: ['selectedConversationId' => $chat->id])
        ->assertOk()
        ->assertSet('selectedConversationId', $chat->id)
        ->assertCount('widgetComponents', 1);
});

it('scopes the public destroy event even for the same conversation in two widgets', function () {
    $actor = User::factory()->create();
    $chat = $actor->createConversationWith(User::factory()->create());
    $first = Livewire::actingAs($actor)->test(Wirechat::class)->call('openChatWidget', $chat->id);
    $second = Livewire::test(Wirechat::class)->call('openChatWidget', $chat->id);
    $id = $first->get('activeWirechatWidgetComponent');

    $first->dispatch('destroyChatWidget', id: $id)->assertSet('selectedConversationId', null);
    $second->dispatch('destroyChatWidget', id: $id)->assertSet('selectedConversationId', $chat->id);
});

it('honours the owner and panel in a scoped widget close while retaining a global close', function (array $scope) {
    $actor = User::factory()->create();
    $chat = $actor->createConversationWith(User::factory()->create());
    $host = Livewire::actingAs($actor)->test(Wirechat::class)->call('openChatWidget', $chat->id);
    $host->dispatch('closeChatWidget', data: $scope)->assertSet('selectedConversationId', $chat->id);
    $host->dispatch('closeChatWidget', data: ['widgetId' => $host->instance()->getId(), 'panel' => 'test'])
        ->assertSet('selectedConversationId', null)
        ->call('openChatWidget', $chat->id)
        ->dispatch('closeChatWidget')
        ->assertSet('selectedConversationId', null);
})->with([
    'other host' => [['widgetId' => 'other']],
    'other panel' => [['panel' => 'other']],
]);

it('checks panel access before binding a dialog model', function () {
    $user = User::factory()->unverified()->create();
    Livewire::actingAs($user)->test(Drawer::class, ['panel' => 'test'])
        ->call('openChatDrawer', 'wirechat.chat.info', ['conversation' => 99999])
        ->assertForbidden();
});

it('uses the bound panel guard on every drawer navigation', function () {
    config(['auth.guards.alternate' => config('auth.guards.web')]);
    $panel = Panel::make()->id('staff')->path('staff')->guards(['alternate', 'web'])->settings();
    app(PanelRegistry::class)->register($panel);
    $actor = User::factory()->create(['name' => 'Alternate actor']);
    Auth::guard('alternate')->setUser($actor);
    $this->actingAs($actor, 'web');

    $host = Livewire::test(ChatsDrawer::class, ['panel' => 'staff'])
        ->call('openChatListDrawer', 'wirechat.chats.settings')
        ->assertSee('Alternate actor');
    Auth::guard('alternate')->logout();
    $host->call('openChatListDrawer', 'wirechat.chats.settings')->assertForbidden();
});

it('cancels stale focus, scroll and reset work when a shell reopens', function () {
    $node = (new ExecutableFinder)->find('node');
    if ($node === null) {
        $this->markTestSkipped('Node is needed to exercise the rendered shell controllers.');
    }

    Livewire::actingAs(User::factory()->create());
    $scripts = [];
    foreach ([Wirechat::class, Modal::class, Drawer::class, ChatsDrawer::class] as $class) {
        $script = collect(Livewire::test($class)->effects['scripts'] ?? [])->first();
        expect($script)->not->toBeNull();
        $scripts[] = Str::between($script, '<script>', '</script>');
    }

    $checks = <<<'JS'
        const assert = require('node:assert/strict');
        const document = { activeElement: { closest() {}, getClientRects: () => [1], focus: () => assert.fail('stale opener') } };
        const CustomEvent = class { constructor(type) { this.type = type; } };
        const ticks = [], jobs = new Set();
        const tick = () => { while (ticks.length) ticks.shift()(); };
        const setTimeout = fn => { jobs.add(fn); return fn; };
        const clearTimeout = fn => jobs.delete(fn);
        const requestAnimationFrame = setTimeout, cancelAnimationFrame = clearTimeout;
        const ResizeObserver = class {
            constructor(callback) { this.callback = callback; }
            observe(node) {
                this.job = setTimeout(() => {
                    node.offsetWidth = 320;
                    this.callback();
                });
            }
            disconnect() { clearTimeout(this.job); }
        };
        const flush = () => { for (const fn of jobs) { jobs.delete(fn); fn(); } };
        for (const factory of [window.ChatWidget, window.WirechatModal, window.ChatDrawer, window.ChatListDrawer]) {
            const state = factory(), events = [];
            state.$el = { isConnected: true, contains: () => false, dispatchEvent: event => events.push(event.type) };
            state.$nextTick = fn => ticks.push(fn);
            state.$refs = {};
            state.$wire = {
                get(key) { return this[key]; }, dispatch() {},
                returnToDialog: (id, previous) => events.push([id, previous]),
                destroyChatWidget: id => events.push([id, null]),
            };
            const open = id => {
                state.$refs[id] = { isConnected: true, offsetWidth: 0, offsetHeight: 0, contains: () => false, querySelector: () => ({ focus: () => events.push(id) }) };
                state.$wire[state.entriesProperty ?? 'widgetComponents'] = { [id]: { conversation: id, modalAttributes: {} } };
                state.$wire[state.activeProperty ?? 'activeWirechatWidgetComponent'] = id;
                if (state.activeProperty) state.activate(id);
                else state.setActiveWidgetComponent(id);
            };
            open('first');
            tick();
            assert.ok(jobs.size > 0, 'Focus waits for layout');
            if (state.activeProperty) state.closeDialog(true);
            else state.closeWidget();
            open('second');
            tick();
            flush();
            assert.deepEqual(events, [['first', null], 'second', ...(state.activeProperty ? [] : ['scroll-bottom'])]);
            open('third');
            tick();
            state.destroy();
            assert.equal(jobs.size, 0);
        }
        JS;

    $process = new Process([$node, '-']);
    $process->setInput("const window = {};\n".implode("\n", $scripts)."\n".$checks);
    $process->mustRun();
});

it('does not reopen disabled settings through a keyed child', function (bool $back) {
    $this->actingAs(User::factory()->create());
    testPanelProvider()->settings();
    $host = Livewire::test(ChatsDrawer::class)->call('openChatListDrawer', 'wirechat.chats.settings');
    $index = $host->get('activeDrawerComponent');
    $host->call('openChatListDrawer', 'wirechat.chats.settings.notifications');
    $next = $host->get('activeDrawerComponent');
    testPanelProvider()->settings(false);

    ($back ? $host->call('returnToDialog', $next, $index)
        : $host->call('openChatListDrawer', 'wirechat.chats.settings'))->assertNotFound();
})->with([false, true]);

it('checks the host view policy before reusing a conversation details child', function () {
    $viewer = User::factory()->create();
    $this->actingAs($viewer);
    $conversation = $viewer->createConversationWith(User::factory()->create());
    $arguments = ['conversation' => $conversation->getKey()];
    $drawer = Livewire::test(Drawer::class)->call('openChatDrawer', 'wirechat.chat.info', $arguments);
    Gate::before(static fn ($actor, $ability) => $ability === 'viewChat' ? false : null);
    $drawer->call('openChatDrawer', 'wirechat.chat.info', $arguments)->assertForbidden();
});
