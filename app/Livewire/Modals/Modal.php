<?php

namespace Wirechat\Wirechat\Livewire\Modals;

use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Component;
use Wirechat\Wirechat\Livewire\Modals\Concerns\ManagesDialogStack;

class Modal extends Component
{
    use ManagesDialogStack;

    #[Locked]
    public ?string $activeComponent = null;

    /** Only the server may fill this: every entry is mounted as a component. */
    #[Locked]
    public array $components = [];

    public function resetState(): void
    {
        $this->components = [];
        $this->activeComponent = null;
    }

    #[On('openWirechatModal')]
    public function openWirechatModal($component, $arguments = [], $modalAttributes = []): void
    {
        $dialog = $this->dialogEntry($component, $arguments, $modalAttributes);
        if ($dialog === null) {
            return;
        }

        [$id, $entry] = $dialog;

        // Bring a reused child to the top without changing its Livewire key.
        unset($this->components[$id]);
        $this->components[$id] = $entry;
        $this->activeComponent = $id;

        $this->dispatch('activeWirechatModalComponentChanged', id: $id);
    }

    #[On('destroyWirechatModal')]
    public function destroyWirechatModal($id): void
    {
        $this->forgetDialog($this->components, $this->activeComponent, $id);
    }

    public function returnToDialog($id, $previous, $destroySkipped = false): void
    {
        $this->restoreDialog($this->components, $this->activeComponent, $id, $previous, $destroySkipped);
    }

    public function render()
    {
        return view('wirechat::livewire.modals.modal');
    }
}
