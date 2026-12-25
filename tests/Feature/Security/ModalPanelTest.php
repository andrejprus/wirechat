<?php

use App\Models\User;
use App\Providers\Wirechat\TestPanelProvider;
use Livewire\Livewire;
use Wirechat\Wirechat\Livewire\Modals\Modal;
use Wirechat\Wirechat\Panel;
use Wirechat\Wirechat\PanelProvider;
use Wirechat\Wirechat\PanelRegistry;

beforeEach(function () {
    // The dialogs answer 403 while the panel has their action off.
    testPanelProvider()->createChatAction()->createGroupAction();
});

/* openWirechatModal takes its arguments, the panel among them, from the browser. */

class ModalUnregisteredPanelProvider extends PanelProvider
{
    #[Override]
    public function panel(Panel $panel): Panel
    {
        return $panel->id('modal-unregistered');
    }
}

function openNewChatModal(string $panel)
{
    return Livewire::actingAs(User::factory()->create())->test(Modal::class)
        ->call('openWirechatModal', 'wirechat.new.chat', ['panel' => $panel]);
}

it('does not let a modal argument load a panel provider', function () {
    openNewChatModal(ModalUnregisteredPanelProvider::class)->assertOk();

    expect(app(PanelRegistry::class)->all())->not->toHaveKey('modal-unregistered');
});

it('refuses a modal for a panel the user may not use', function () {
    app(PanelRegistry::class)->register(Panel::make()->id('closed')->path('closed'));
    $user = User::factory()->unverified()->create();

    Livewire::actingAs($user)->test(Modal::class)
        ->call('openWirechatModal', 'wirechat.new.chat', ['panel' => 'closed'])
        ->assertStatus(403);
});

it('keeps a registered panel argument', function (string $panel) {
    $modal = openNewChatModal($panel);

    expect(array_first($modal->get('components'))['arguments']['panel'])->toBe($panel);
})->with(['id' => 'test', 'provider class' => TestPanelProvider::class]);
