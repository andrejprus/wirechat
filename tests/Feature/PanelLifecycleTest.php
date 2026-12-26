<?php

use App\Models\Admin;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException;
use Livewire\Livewire;
use Wirechat\Wirechat\Http\Resources\WirechatUserResource;
use Wirechat\Wirechat\Livewire\Chat\Chat;
use Wirechat\Wirechat\Livewire\Chat\Group\Info;
use Wirechat\Wirechat\Livewire\Chat\Group\Members\Members;
use Wirechat\Wirechat\Livewire\Chats\Settings\Index;
use Wirechat\Wirechat\Livewire\Pages\Chat as ChatPage;
use Wirechat\Wirechat\Livewire\Widgets\Wirechat as Widget;
use Wirechat\Wirechat\Models\Message;
use Wirechat\Wirechat\Panel;
use Wirechat\Wirechat\PanelRegistry;

beforeEach(function () {
    config([
        'auth.guards.admin' => ['driver' => 'session', 'provider' => 'admins'],
        'auth.providers.admins' => ['driver' => 'eloquent', 'model' => Admin::class],
    ]);
});

it('binds an open draft to its author even when both accounts can read the thread', function () {
    [$first, $second] = User::factory()->count(2)->create();
    $dialog = $first->createConversationWith($second);
    $chat = Livewire::actingAs($first)->test(Chat::class, ['conversation' => $dialog->id])->set('body', 'old draft');

    $this->actingAs($second);
    $chat->call('sendMessage')->assertForbidden();
    expect(Message::withoutGlobalScopes()->count())->toBe(0);
});

it('does not give a different model the widget of an account with the same key', function () {
    $first = User::factory()->create();
    $widget = Livewire::actingAs($first)->test(Widget::class);
    $this->actingAs(Admin::factory()->create(['id' => $first->id]));
    $widget->call('$refresh')->assertForbidden();
});

it('rejects stale widget actions on logout', function () {
    $widget = Livewire::actingAs(User::factory()->create())->test(Widget::class);
    Auth::logout();
    $widget->call('closeChatWidget')->assertUnauthorized();
});

it('uses the first signed-in guard configured by each panel for the entire component request', function () {
    $host = User::factory()->create(['name' => 'Application identity']);
    $admin = Admin::factory()->create(['id' => $host->id, 'name' => 'Panel identity']);
    $dialog = $admin->createConversationWith(User::factory()->create());
    $secondary = Panel::make()->id('staff')->path('staff')->guards(['admin', 'web'])->settings();
    $registry = app(PanelRegistry::class);
    $registry->register($secondary);
    Auth::guard('admin')->setUser($admin);
    $this->actingAs($host, 'web');

    Livewire::test(Index::class, ['panel' => 'staff'])->assertSee('Panel identity')->assertDontSee('Application identity');
    expect(Auth::user()->is($host))->toBeTrue();
    Livewire::test(Chat::class, ['conversation' => $dialog->id, 'panel' => 'staff'])
        ->assertOk()->set('body', 'using the staff panel')->call('sendMessage')->assertHasNoErrors();

    expect(Message::withoutGlobalScopes()->sole()->participant_id)->toBe($dialog->participant($admin)->getKey())
        ->and(Auth::user()->is($host))->toBeTrue()
        ->and($registry->getCurrent()->getId())->toBe('test');
    Livewire::test(Index::class)->assertSee('Application identity')->assertDontSee('Panel identity');
});

it('does not fall back to an ambient session when the panel has no authenticated guard', function () {
    $this->actingAs(User::factory()->create(), 'web');
    testPanelProvider()->guards(['admin']);
    Livewire::test(Index::class)->assertUnauthorized();
});

it('does not transfer mounted state between guards of the same model', function () {
    config(['auth.guards.other' => config('auth.guards.web')]);
    $actor = User::factory()->create();
    $this->actingAs($actor);
    Auth::guard('other')->setUser($actor);
    testPanelProvider()->guards(['other', 'web']);
    $dialog = Livewire::test(Index::class);
    Auth::guard('other')->logout();
    $dialog->call('$refresh')->assertForbidden();
});

it('keeps the mounted viewer binding under server control', function () {
    Livewire::actingAs(User::factory()->create())->test(Index::class)
        ->set('wirechatViewer', 'changed');
})->throws(CannotUpdateLockedPropertyException::class);

it('rechecks access to the full page alias after a member was removed', function () {
    [$owner, $member] = User::factory()->count(2)->create();
    $room = $owner->createGroup('Read access');
    $membership = $room->addParticipant($member);
    $page = Livewire::actingAs($member)->test(ChatPage::class, ['conversation' => $room->id])->assertOk();
    $membership->forceDelete();
    $page->call('$refresh')->assertForbidden();
});

it('renders a sibling action when an irrelevant passive signal shares its request', function () {
    $owner = User::factory()->create();
    $room = $owner->createGroup('Original name');
    $dialog = Livewire::actingAs($owner)->test(Info::class, ['conversation' => $room]);
    $dialog->update([
        ['method' => 'syncLiveState', 'params' => [['unknown']], 'path' => ''],
        ['method' => 'updateGroupName', 'params' => [], 'path' => ''],
    ], ['groupName' => 'Replacement name'])->assertHasNoErrors();
    expect($room->group()->value('name'))->toBe('Replacement name')
        ->and($dialog->effects['html'] ?? '')->toContain('Replacement name');
});

it('closes a passively refreshed dialog if its conversation no longer exists', function () {
    $owner = User::factory()->create();
    $room = $owner->createGroup('Obsolete');
    $dialog = Livewire::actingAs($owner)->test(Info::class, ['conversation' => $room]);
    $room->delete();
    $dialog->call('syncLiveState', ['info'])->assertOk()
        ->assertDispatched('closeChatDrawer')->assertDispatched('closeWirechatModal');
    expect($dialog->effects)->not->toHaveKey('html');
});

it('does not pass the previous modal event arguments to a plain notification', function () {
    $dialog = Livewire::actingAs(User::factory()->create())->test(Index::class);
    $dialog->call('closeModalWithEvents', [['refresh-chats', ['conversation' => 17]], 'refresh-requests']);
    $events = collect($dialog->effects['dispatches'])->keyBy('name');

    expect($events['refresh-chats']['params'])->toBe(['conversation' => 17])
        ->and($events['refresh-requests']['params'])->toBe([]);
});

it('uses the host model primary key in the panel search resource', function () {
    $user = User::factory()->make();
    $user->setKeyName('account_number')->forceFill(['account_number' => 75]);
    expect(WirechatUserResource::make($user)->resolve()['id'])->toBe(75);
});

it('gives the localized missing member error without returning model details', function () {
    $owner = User::factory()->create();
    $room = $owner->createGroup('Membership');
    $member = $room->addParticipant(User::factory()->create());
    $dialog = Livewire::actingAs($owner)->test(Members::class, ['conversation' => $room]);
    $member->forceDelete();
    $dialog->call('makeAdmin', $member->getKey())->assertDispatched('wirechat-toast',
        type: 'error', message: __('wirechat::errors.group_action_gone'));
});

it('honours the host view decision when opening or restoring direct chat details', function (bool $alreadyOpen) {
    [$viewer, $peer] = User::factory()->count(2)->create();
    $dialog = $viewer->createConversationWith($peer);
    $this->actingAs($viewer);
    $open = fn () => Livewire::test(Wirechat\Wirechat\Livewire\Chat\Info::class, ['conversation' => $dialog]);
    $details = $alreadyOpen ? $open()->assertOk() : null;
    Gate::before(static fn ($actor, $ability) => $ability === 'viewChat' ? false : null);
    ($details ? $details->call('$refresh') : $open())->assertForbidden();
})->with([false, true]);

it('resolves settings callbacks in the mounted panel before class hydration', function () {
    $actor = User::factory()->create();
    $registry = app(PanelRegistry::class);
    $panel = Panel::make()->id('staff')->path('staff')
        ->settings(fn (): bool => $registry->getCurrent()?->getId() === 'staff');
    $registry->register($panel);
    $page = Livewire::actingAs($actor)->test(Index::class, ['panel' => 'staff'])->assertOk();
    expect($registry->getCurrent()->getId())->toBe('test');
    $page->call('$refresh')->assertOk();
    expect($registry->getCurrent()->getId())->toBe('test');
});

it('authorizes the full page in the explicit panel before the nested components mount', function () {
    $actor = User::factory()->create();
    $room = $actor->createGroup('Member group');
    $registry = app(PanelRegistry::class);
    $registry->register(Panel::make()->id('staff')->path('staff'));
    Gate::before(static fn ($actor, $ability) => $ability === 'viewChat' && $registry->getCurrent()?->getId() !== 'staff' ? false : null);
    Livewire::actingAs($actor)->test(ChatPage::class, ['conversation' => $room->getKey(), 'panel' => 'staff'])->assertOk();
    expect($registry->getCurrent()->getId())->toBe('test');
});

it('restores host guard and panel after a denied settings mount', function () {
    $this->actingAs(User::factory()->create(), 'web');
    Auth::guard('admin')->setUser(Admin::factory()->create());
    $registry = app(PanelRegistry::class);
    $registry->register(Panel::make()->id('staff')->path('staff')->guards(['admin'])->settings(false));
    Livewire::test(Index::class, ['panel' => 'staff'])->assertNotFound();
    expect(Auth::getDefaultDriver())->toBe('web')->and($registry->getCurrent()->getId())->toBe('test');
});

it('keeps the active guard for recoverable errors until the dialog has rendered', function (bool $validation) {
    $host = User::factory()->create();
    $actor = Admin::factory()->create();
    $room = $actor->createGroup('Support');
    $member = $room->addParticipant($host);
    $this->actingAs($host, 'web');
    Auth::guard('admin')->setUser($actor);
    $registry = app(PanelRegistry::class);
    $registry->register(Panel::make()->id('staff')->path('staff')->guards(['admin'])->settings()->groups());
    $dialog = Livewire::test($validation ? Info::class : Members::class, ['panel' => 'staff', 'conversation' => $room]);
    $view = $validation ? 'info' : 'members.list';
    $observed = [];
    view()->composer("wirechat::livewire.chat.group.$view", function () use (&$observed, $registry) {
        $observed[] = [Auth::getDefaultDriver(), $registry->getCurrent()?->getId()];
    });
    if ($validation) {
        $dialog->update([['method' => 'updateGroupName', 'params' => [], 'path' => '']], ['groupName' => ' '])
            ->assertHasErrors('groupName');
    } else {
        $member->forceDelete();
        $dialog->call('makeAdmin', $member->getKey())->assertDispatched('wirechat-toast');
    }
    expect($observed)->toBe([['admin', 'staff']])
        ->and(Auth::getDefaultDriver())->toBe('web')
        ->and($registry->getCurrent()->getId())->toBe('test');
})->with([true, false]);
