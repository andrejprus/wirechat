<?php

use App\Models\User;
use App\Providers\Wirechat\TestPanelProvider;
use Livewire\Attributes\Locked;
use Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException;
use Livewire\Livewire;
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

it('rechecks access when reopening an already mounted widget child', function () {
    $user = User::factory()->create();
    $group = User::factory()->create()->createGroup('Membership');
    $group->addParticipant($user);
    $host = Livewire::actingAs($user)->test(Wirechat::class)
        ->dispatch('open-chat', conversation: $group->id)->assertOk();

    $group->participant($user)->delete();
    $host->dispatch('open-chat', conversation: $group->id)->assertForbidden();
});
