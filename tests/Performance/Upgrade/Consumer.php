<?php

namespace Wirechat\Wirechat\Tests\Performance\Upgrade;

use Illuminate\Foundation\Auth\User;
use Wirechat\Wirechat\Contracts\WirechatUser;
use Wirechat\Wirechat\Panel;
use Wirechat\Wirechat\Traits\InteractsWithWirechat;

final class Consumer extends User implements WirechatUser
{
    use InteractsWithWirechat;

    public function canCreateGroups(): bool
    {
        return true;
    }

    public function canCreateChats(): bool
    {
        return true;
    }

    public function canAccessWirechatPanel(Panel $panel): bool
    {
        return true;
    }
}
