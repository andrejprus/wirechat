<?php

declare(strict_types=1);

namespace App\Auth;

use App\Models\User;
use Illuminate\Auth\EloquentUserProvider;
use Illuminate\Contracts\Auth\Authenticatable;

/** The Eloquent provider, with a remember credential of its own for each device of a user. */
final class DeviceUserProvider extends EloquentUserProvider
{
    #[\Override]
    public function retrieveByToken($identifier, #[\SensitiveParameter] $token)
    {
        $devices = app(TrustedDevices::class);

        if (! TrustedDevices::isDeviceCredential((string) $token) || ! $devices->available()) {
            return parent::retrieveByToken($identifier, $token);
        }

        $user = $this->retrieveById($identifier);
        $device = $user instanceof User ? $devices->byCredential($user, (string) $token) : null;

        if ($device === null) {
            return null;
        }

        request()->attributes->set('trusted_device', $device);

        return $user;
    }

    /**
     * The guard replaces the account-wide token on every sign-out, which would forget every other
     * device. A device's own credential is cleared instead (TrustedDevices::signedOut()).
     */
    #[\Override]
    public function updateRememberToken(Authenticatable $user, #[\SensitiveParameter] $token)
    {
        if ($user instanceof User && (string) $user->getOriginal($user->getRememberTokenName()) !== ''
            && app(TrustedDevices::class)->available()) {
            $user->setRememberToken($user->getOriginal($user->getRememberTokenName()));

            return;
        }

        parent::updateRememberToken($user, $token);
    }
}
