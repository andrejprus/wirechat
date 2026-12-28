<?php

namespace App\Admin;

use App\Models\User;
use App\Services\Admin\Settings;
use Symfony\Component\HttpFoundation\IpUtils;

/** The addresses the administration may be used from, when a list is saved. */
class AdminAddresses
{
    public static function allows(User $user, ?string $address): bool
    {
        $allowed = (array) app(Settings::class)->get('security.admin_ips', []);

        // The administrator of the environment file is never shut out.
        return $allowed === [] || $user->isAdministrator() || IpUtils::checkIp((string) $address, $allowed);
    }
}
