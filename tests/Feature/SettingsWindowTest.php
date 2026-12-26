<?php

use App\Models\Admin;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Livewire\Features\SupportEvents\SupportEvents;
use Livewire\Livewire;
use Wirechat\Wirechat\Enums\NotificationSetting;
use Wirechat\Wirechat\Facades\Wirechat;
use Wirechat\Wirechat\Livewire\Chat\Chat;
use Wirechat\Wirechat\Livewire\Chats\Chats;
use Wirechat\Wirechat\Livewire\Chats\ChatsDrawer;
use Wirechat\Wirechat\Livewire\Chats\Requests;
use Wirechat\Wirechat\Livewire\Chats\Settings\Index;
use Wirechat\Wirechat\Livewire\Chats\Settings\Notifications;
use Wirechat\Wirechat\Livewire\Chats\Settings\SecurityPrivacy;

class HostSettingsIndex extends Index
{
    #[Override]
    public function render()
    {
        return view('wirechat::livewire.chats.settings.index', ['profileName' => 'Provided by the host']);
    }
}

it('keeps account data and app commands out of a package settings window', function () {
    giveUsersSubtitles();
    $user = User::factory()->create(['name' => 'Алиса Иванова']);

    Livewire::actingAs($user)->test(Index::class)
        ->assertSee($user->name)
        ->assertSee('АИ')
        ->assertSee('@member-'.$user->getKey())
        ->assertDontSee($user->email)
        ->assertDontSeeHtml('dusk="settings-edit-profile"')
        ->assertDontSeeHtml('dusk="settings-appearance"')
        ->assertDontSeeHtml('dusk="locale"')
        ->assertDontSeeHtml('dusk="logout"');
});

it('supports a custom settings render method and another participant type', function () {
    $actor = Admin::factory()->create(['name' => 'Second Guard']);

    Livewire::actingAs($actor)->test(HostSettingsIndex::class)
        ->assertSee('Provided by the host')
        ->assertSeeHtml('dusk="settings-search"')
        ->assertDontSee($actor->email);

    Livewire::actingAs($actor)->test(Notifications::class)->call('toggleNotificationSetting', 'sound');
    expect(Wirechat::settings($actor)->sound_enabled)->toBeFalse();
});

it('indexes each localized setting and provides a real focus target in the widget', function () {
    $user = User::factory()->create();
    $arguments = ['panel' => 'test', 'widget' => true];
    $window = Livewire::actingAs($user)->test(Index::class, $arguments)
        ->assertSeeHtml('widget: true')
        ->assertSeeHtml("panel: 'test'")
        ->assertSeeHtml('role="searchbox"')
        ->assertSeeHtml('role="status"');

    $notifications = Livewire::test(Notifications::class, $arguments);
    foreach (NotificationSetting::cases() as $option) {
        $key = $option->value;
        $window->assertSeeHtml('dusk="settings-result-'.$key.'"')
            ->assertSeeHtml("focusSetting: '$key'")
            ->assertSee(__('wirechat::chats.settings.notifications.options.'.$key.'.label'));
        $notifications->assertSeeHtml('data-wc-setting="'.$key.'"')
            ->assertSeeHtml('dusk="settings-notifications-'.$key.'-toggle"');
    }

    $privacy = Livewire::test(SecurityPrivacy::class, $arguments);
    foreach (['add-me', 'read-receipts'] as $key) {
        $window->assertSeeHtml("focusSetting: '$key'");
        $privacy->assertSeeHtml('data-wc-setting="'.$key.'"');
    }
});

it('keeps requests in the list and passes a search destination to settings', function () {
    $arguments = ['widget' => false, 'panel' => 'test'];
    $drawer = Livewire::actingAs(User::factory()->create())->test(ChatsDrawer::class)
        ->call('openChatListDrawer', 'wirechat.chats.settings.notifications', $arguments, ['focusSetting' => 'sound'])
        ->assertDispatched('activeChatListDrawerComponentChanged');

    $entry = $drawer->get('drawerComponents')[$drawer->get('activeDrawerComponent')];
    expect($entry['modalAttributes'])->toMatchArray(['settingsWindow' => true, 'focusSetting' => 'sound'])
        ->and($entry['arguments'])->toMatchArray($arguments)
        ->and(Requests::modalAttributes())->not->toHaveKey('settingsWindow');
});

it('rejects unauthenticated settings requests on mount and after sign out', function (string $component) {
    Livewire::test($component)->assertStatus(401);
    $window = Livewire::actingAs(User::factory()->create())->test($component);
    Auth::logout();
    $window->call('$refresh')->assertStatus(401);
})->with([Index::class, Notifications::class, SecurityPrivacy::class]);

it('checks current panel settings access again before writing preferences', function () {
    $user = User::factory()->create();
    $notifications = Livewire::actingAs($user)->test(Notifications::class);
    $privacy = Livewire::test(SecurityPrivacy::class);

    testPanelProvider()->settings(false);
    $notifications->call('toggleNotificationSetting', 'messages')->assertNotFound();
    $privacy->call('toggleReadReceipts')->assertNotFound();

    expect(Wirechat::settings($user)->direct_message_notifications_enabled)->toBeTrue()
        ->and(Wirechat::settings($user)->read_receipts_enabled)->toBeTrue();
});

it('opens a chat list with settings and only subscribes when broadcasting is enabled', function (bool $enabled) {
    testPanelProvider()->settings()->messageRequests()->broadcasting($enabled);

    $user = User::factory()->create();
    $list = Livewire::actingAs($user)->test(Chats::class)
        ->assertSeeHtml('dusk="open-settings-drawer-button"');

    foreach ([$list, Livewire::test(Requests::class)] as $component) {
        $events = SupportEvents::getListenerEventNames($component->instance());
        expect(preg_grep('/^echo-private:/', $events))->toHaveCount($enabled ? 2 : 0);
    }

    $conversation = $user->createConversationWith(User::factory()->create());
    $chat = Livewire::test(Chat::class, ['conversation' => $conversation->id]);
    $listeners = SupportEvents::getListenerEventNames($chat->instance());
    expect($listeners)->toContain('refresh');
    expect(preg_grep('/^echo-private:/', $listeners) !== [])->toBe($enabled);
})->with([true, false]);

it('protects the existing child of an application settings page on account switch', function () {
    [$viewer, $next] = User::factory()->count(2)->create();
    $this->actingAs($viewer);
    testPanelProvider()->settings();
    Livewire::component('host.settings.index', HostSettingsIndex::class);
    $host = Livewire::test(ChatsDrawer::class)
        ->call('openChatListDrawer', 'host.settings.index')->assertOk();
    $this->actingAs($next);
    $host->call('openChatListDrawer', 'host.settings.index')->assertForbidden();
});
