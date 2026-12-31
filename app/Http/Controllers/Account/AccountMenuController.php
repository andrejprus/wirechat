<?php

declare(strict_types=1);

namespace App\Http\Controllers\Account;

use App\Livewire\Account\Concerns\ResolvesAccount;
use App\Services\Account\AccountMenu;
use Wirechat\Wirechat\Facades\Wirechat;
use Wirechat\Wirechat\Ui\UiResponse;

/**
 * The account menu for its Vue screen. The routes run the panel's guards and middleware,
 * compare the viewer and gate the screen before this.
 */
class AccountMenuController
{
    use ResolvesAccount;

    public function show(AccountMenu $menu): UiResponse
    {
        return UiResponse::make($menu->reply(Wirechat::currentPanel() ?? abort(404), $this->account()));
    }
}
