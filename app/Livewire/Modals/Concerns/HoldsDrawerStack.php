<?php

namespace Wirechat\Wirechat\Livewire\Modals\Concerns;

use Livewire\Attributes\Locked;
use Wirechat\Wirechat\Livewire\Concerns\OpensAsDrawer;

/**
 * The stack of a drawer shell, used beside ManagesDialogStack. The shell names the
 * events that open, destroy and announce a dialog.
 */
trait HoldsDrawerStack
{
    use OpensAsDrawer;

    #[Locked]
    public ?string $panel = null;

    #[Locked]
    public bool $embedded = false;

    #[Locked]
    public ?string $activeDrawerComponent = null;

    /** Only the server may fill this: every entry is mounted as a component. */
    #[Locked]
    public array $drawerComponents = [];

    public function resetState(): void
    {
        $this->drawerComponents = [];
        $this->activeDrawerComponent = null;
    }

    public function returnToDialog($id, $previous, $destroySkipped = false): void
    {
        $this->restoreDialog($this->drawerComponents, $this->activeDrawerComponent, $id, $previous, $destroySkipped);
    }

    private function pushDrawer(string $id, array $entry): void
    {
        $entry['attributes'] = $entry['arguments']; // Published drawers may still read this key.

        // Bring a reused child to the top without changing its Livewire key.
        unset($this->drawerComponents[$id]);
        $this->drawerComponents[$id] = $entry;
        $this->activeDrawerComponent = $id;
    }
}
