<?php

use App\Models\User;
use App\Providers\Wirechat\TestPanelProvider;
use Livewire\Livewire;
use Wirechat\Wirechat\Livewire\Chat\Drawer;
use Wirechat\Wirechat\Livewire\Chats\ChatsDrawer;
use Wirechat\Wirechat\Panel;
use Wirechat\Wirechat\PanelProvider;
use Wirechat\Wirechat\PanelRegistry;

beforeEach(function () {
    // The dialogs answer 403 while the panel has their action off.
    testPanelProvider()->createChatAction()->createGroupAction();
});

/* Both drawers take their arguments, the panel among them, from the browser. */

class DrawerUnregisteredPanelProvider extends PanelProvider
{
    #[Override]
    public function panel(Panel $panel): Panel
    {
        return $panel->id('drawer-unregistered');
    }
}

function drawerArguments(string $drawer, string $event, string $panel): array
{
    $component = Livewire::actingAs(User::factory()->create())->test($drawer)
        ->call($event, 'wirechat.new.chat', ['panel' => $panel])
        ->assertOk();

    return array_first($component->get('drawerComponents'))['arguments'];
}

dataset('drawers', [
    'chat drawer' => [Drawer::class, 'openChatDrawer'],
    'chat list drawer' => [ChatsDrawer::class, 'openChatListDrawer'],
]);

it('drops a panel argument that names no registered panel', function (string $drawer, string $event, string $panel) {
    expect(drawerArguments($drawer, $event, $panel))->not->toHaveKey('panel')
        ->and(app(PanelRegistry::class)->all())->not->toHaveKey('drawer-unregistered');
})->with('drawers')->with([
    'unknown id' => 'no-such-panel',
    'unregistered provider class' => DrawerUnregisteredPanelProvider::class,
]);

it('keeps a registered panel argument', function (string $drawer, string $event, string $panel) {
    expect(drawerArguments($drawer, $event, $panel)['panel'])->toBe($panel);
})->with('drawers')->with(['id' => 'test', 'provider class' => TestPanelProvider::class]);
