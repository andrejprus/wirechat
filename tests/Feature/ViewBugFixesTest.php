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

it('lists the invite link slider options in preset order', function () {
    $owner = User::factory()->create();
    $conversation = $owner->createGroup('Test');

    $component = Livewire::actingAs($owner)
        ->test(Create::class, ['conversation' => $conversation, 'panel' => testPanelProvider()->getId()])
        ->instance();

    $data = (fn (): array => $this->wirechatViewData([]))->call($component);
    $option = 'wirechat::chat.group.invite_link.create.options.';

    expect($data['expirySliderOptions'])->toBe([
        '1_hour' => __($option.'expiry.1_hour'),
        '1_day' => __($option.'expiry.1_day'),
        '1_week' => __($option.'expiry.1_week'),
        'never' => __($option.'expiry.never'),
    ])
        ->and($data['usageSliderOptions'])->toBe([1 => '1', 10 => '10', 50 => '50', 100 => '100', 'unlimited' => __($option.'usage.unlimited')])
        ->and($data['usageSliderKeys'])->toBe(['1', '10', '50', '100', 'unlimited'])
        ->and($data['expirySliderIndex'])->toBe(3)
        ->and($data['usageSliderIndex'])->toBe(4);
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
        ->assertSeeHtml('$wire.dispatch(\'closeChatListDrawer\')')
        ->assertSeeHtml('$wire.dispatch(\'closeChatListDrawer\', { force: true })')
        ->assertDontSeeHtml('Livewire.dispatch(\'closeChatListDrawer\'')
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
    testPanelProvider()->emojiPicker();
    $auth = User::factory()->create();
    $conversation = $auth->createConversationWith(User::factory()->create());

    $chat = Livewire::actingAs($auth)
        ->test(Chat::class, ['conversation' => $conversation->id])
        ->assertSeeHtml('@keydown.enter="sendOnEnter($event)"')
        ->assertSeeHtml('$wire.$js.wirechatDraft')
        ->assertSeeHtml('@emoji-click="insertEmoji($event.detail.unicode)"')
        ->assertDontSeeHtml('@keyup.enter');

    expect(implode("\n", $chat->effects['scripts']))->toContain(
        'event.isComposing || event.keyCode === 229',
        'this.$wire.files.length > 0',
    )->and(substr_count($chat->html(), '@emoji-click='))->toBe(1)
        ->and(file_get_contents(__DIR__.'/../../resources/views/livewire/chat/partials/footer.blade.php'))
        ->not->toContain("addEventListener('emoji-click'");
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
    expect(file_get_contents(__DIR__.'/../../app/Livewire/Chat/Group/Info.php'))->not->toContain('chat.info.group.messages');
});
