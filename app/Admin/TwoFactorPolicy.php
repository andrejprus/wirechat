<?php

declare(strict_types=1);

namespace App\Admin;

use App\Services\Admin\Settings;

/** Who two-factor sign-in is for: the choices of the "security.two_factor" setting. */
enum TwoFactorPolicy: string
{
    case Off = 'off';
    case Optional = 'optional';
    case Staff = 'staff';

    /**
     * The policy in force. Nothing stored is Off; a stored value that is none of the choices
     * offers it like Optional, and requires it of nobody.
     */
    public static function current(Settings $settings): self
    {
        $value = $settings->get('security.two_factor', self::Off->value);

        return is_string($value) ? self::tryFrom($value) ?? self::Optional : self::Optional;
    }
}
