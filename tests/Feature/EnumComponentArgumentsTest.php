<?php

use Livewire\Livewire;
use Wirechat\Wirechat\Enums\NotificationSetting;
use Wirechat\Wirechat\Livewire\Chats\Requests;
use Wirechat\Wirechat\Livewire\Chats\Settings\Notifications;
use Wirechat\Wirechat\Support\Enums\MessageRequestTab;
use Workbench\App\Models\User;

it('switches the request tab by enum or string and ignores unknown values', function () {
    testPanelProvider()->messageRequests();

    $component = Livewire::actingAs(User::factory()->create())->test(Requests::class)->instance();

    $component->setActiveTab(MessageRequestTab::Outgoing);
    expect($component->activeTab)->toBe('outgoing');

    $component->setActiveTab('incoming');
    expect($component->activeTab)->toBe('incoming');

    $component->setActiveTab('nope');
    expect($component->activeTab)->toBe('incoming');
});

it('toggles a notification setting by enum or string', function () {
    testPanelProvider()->settings();

    $component = Livewire::actingAs(User::factory()->create())->test(Notifications::class)->instance();

    $component->toggleNotificationSetting(NotificationSetting::PREVIEWS);
    expect($component->previews)->toBeFalse();

    $component->toggleNotificationSetting('previews');
    expect($component->previews)->toBeTrue();
});

it('still accepts plain strings sent by the browser', function () {
    testPanelProvider()->messageRequests()->settings();

    $user = User::factory()->create();

    Livewire::actingAs($user)->test(Requests::class)
        ->call('setActiveTab', 'outgoing')
        ->assertSet('activeTab', 'outgoing');

    Livewire::actingAs($user)->test(Notifications::class)
        ->call('toggleNotificationSetting', 'previews')
        ->assertSet('previews', false);
});
