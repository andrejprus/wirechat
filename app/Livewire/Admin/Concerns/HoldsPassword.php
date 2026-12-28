<?php

namespace App\Livewire\Admin\Concerns;

use Wirechat\Wirechat\Livewire\Attributes\FlatInput;

/** The password typed to confirm an action. It never goes back to the browser. */
trait HoldsPassword
{
    #[FlatInput]
    public string $password = '';

    public function dehydrateHoldsPassword(): void
    {
        $this->password = '';
    }
}
