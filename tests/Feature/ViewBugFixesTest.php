<?php

use App\Models\User;
use Illuminate\Support\Facades\Blade;
use Livewire\Livewire;
use Wirechat\Wirechat\Livewire\Chat\Chat;
use Wirechat\Wirechat\Livewire\Chat\Group\Info as GroupInfo;
use Wirechat\Wirechat\Livewire\Chat\Group\Join\Lobby;
use Wirechat\Wirechat\Livewire\Chat\Group\Links\Create;
use Wirechat\Wirechat\Livewire\Chats\Settings\Notifications;

beforeEach(function () {
    testPanelProvider()->registerRoutes(true);
    testPanelProvider()->groupInvitations(true);
});

it('keeps the invite link sliders in place and sends their value on change only', function () {
    $owner = User::factory()->create();
    $conversation = $owner->createGroup('Test');

    Livewire::actingAs($owner)
        ->test(Create::class, ['conversation' => $conversation, 'panel' => testPanelProvider()->getId()])
        ->assertSeeHtml('wire:key="expiry-slider"')
        ->assertSeeHtml('wire:key="usage-slider"')
        ->assertSeeHtml('x-on:change="$wire.set(\'usagePreset\'')
        ->assertDontSeeHtml('x-on:input="$wire.set(');
});

it('closes dialogs in the browser without a request', function (string $component) {
    $owner = User::factory()->create();
    $conversation = $owner->createGroup('Test');

    $parameters = ['conversation' => $conversation, 'panel' => testPanelProvider()->getId()];

    if ($component === Lobby::class) {
        $parameters = ['token' => $conversation->group->inviteLinks()->create([
            'panel_id' => testPanelProvider()->getId(), 'token' => 'close-in-browser-token', 'is_primary' => true,
        ])->token, 'panel' => testPanelProvider()->getId()];
    }

    Livewire::actingAs($owner)
        ->test($component, $parameters)
        ->assertSeeHtml('Livewire.dispatch(\'closeWirechatModal\')')
        ->assertDontSeeHtml('wire:click="closeWirechatModal"');
})->with([Create::class, Lobby::class]);

it('closes the notification settings without a request', function () {
    Livewire::actingAs(User::factory()->create())
        ->test(Notifications::class, ['panel' => testPanelProvider()->getId()])
        ->assertSeeHtml('Livewire.dispatch(\'closeChatListDrawer\')')
        ->assertDontSeeHtml('wire:click="closeChatListDrawer"');
});

it('starts a new run of messages at a new date group', function () {
    $auth = User::factory()->create();
    $other = User::factory()->create(['name' => 'Jane Sender']);
    $conversation = $auth->createGroup('Test');
    $conversation->addParticipant($other);

    $this->travel(-2)->days();
    $other->sendMessageTo($conversation, 'first of the old day');
    $other->sendMessageTo($conversation, 'second of the old day');
    $this->travelBack();
    $today = $other->sendMessageTo($conversation, 'only one today');

    $html = Livewire::actingAs($auth)->test(Chat::class, ['conversation' => $conversation->id])->html();

    $message = substr($html, strpos($html, 'id="message-'.$today->getKey().'"'));
    preg_match('/<div\s+dusk="message-sender-name"\s+class="([^"]*)"/', $message, $sender);

    expect($sender[1])->not->toContain('hidden');
});

it('sends on keydown, leaves input method composition alone and counts files', function () {
    $auth = User::factory()->create();
    $conversation = $auth->createConversationWith(User::factory()->create());

    Livewire::actingAs($auth)
        ->test(Chat::class, ['conversation' => $conversation->id])
        ->assertSeeHtml('@keydown.enter="sendOnEnter($event)"')
        ->assertSeeHtml('event.isComposing || event.keyCode === 229')
        ->assertSeeHtml('this.$wire.files.length > 0')
        ->assertDontSeeHtml('@keyup.enter');

    expect(substr_count(file_get_contents(__DIR__.'/../../resources/views/livewire/chat/partials/footer.blade.php'), "addEventListener('emoji-click'"))->toBe(1);
});

it('subscribes to notifications once, also when the page was already loaded', function () {
    testPanelProvider()->webPushNotifications();
    $this->actingAs(User::factory()->create());

    $assets = Blade::render('@wirechatAssets(panel: "test")');

    expect($assets)
        ->toContain('window.wirechatNotificationListeners[listenerKey]')
        ->toContain("document.readyState === 'loading'");
});

it('translates the error for group info on a private chat', function () {
    $auth = User::factory()->create();
    $conversation = $auth->createConversationWith(User::factory()->create());

    Livewire::actingAs($auth)
        ->test(GroupInfo::class, ['conversation' => $conversation, 'panel' => testPanelProvider()->getId()])
        ->assertStatus(403);

    expect(__('wirechat::chat.group.info.messages.invalid_conversation_type_error'))->toBe('Only group conversations allowed');
    expect(file_get_contents(__DIR__.'/../../src/Livewire/Chat/Group/Info.php'))->not->toContain('chat.info.group.messages');
});
