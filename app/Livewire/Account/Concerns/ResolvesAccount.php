<?php

declare(strict_types=1);

namespace App\Livewire\Account\Concerns;

use App\Models\User;

/** The signed-in account of this application; anybody else is refused. */
trait ResolvesAccount
{
    private function account(): User
    {
        $account = auth()->user();
        abort_unless($account instanceof User, 401);

        return $account;
    }
}
