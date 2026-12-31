<?php

declare(strict_types=1);

namespace App\View\Composers;

use App\Services\Account\AccountMenu;
use Illuminate\View\View;

/** app::account-menu: the account the viewer is signed in with. */
class AuthIdentity
{
    public function __construct(private readonly AccountMenu $menu) {}

    public function compose(View $view): void
    {
        $view->with('viewerIdentity', $this->menu->identity(auth()->user()));
    }
}
