<?php

namespace Wirechat\Wirechat\Livewire\Concerns;

use Illuminate\Database\Eloquent\ModelNotFoundException;
use Livewire\Attributes\Locked;
use Wirechat\Wirechat\Support\Enums\ToastType;

trait RestoresSelectedMembers
{
    #[Locked]
    public $selectedMembers;

    protected int $missingSelectedMembers = 0;

    /** Read lazy keys before using the selection, after the dialog has been authorized. */
    protected function restoreSelectedMembers(): void
    {
        foreach ($this->selectedMembers as $position => $member) {
            try {
                $member->getKey();
            } catch (ModelNotFoundException $e) {
                throw_unless($e->getModel() === $member::class, $e);
                $this->selectedMembers->forget($position);
                $this->missingSelectedMembers++;
            }
        }

        if ($this->missingSelectedMembers > 0) {
            $this->selectedMembers = $this->selectedMembers->values();
        }
    }

    /** Invite sharing can include missing accounts in its own partial-send feedback. */
    public function renderingRestoresSelectedMembers(): void
    {
        if ($this->missingSelectedMembers > 0) {
            $this->dispatch('wirechat-toast', type: ToastType::Warning->value, message: __('wirechat::errors.selection_changed'));
        }
    }
}
