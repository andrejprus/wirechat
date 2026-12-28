<?php

namespace Wirechat\Wirechat\Panel\Concerns;

use Closure;
use Illuminate\Database\Eloquent\Model;
use Wirechat\Wirechat\Settings\UserSettings;

/** Notifications of the host's own in the feed of a signed-in device. None by default. */
trait HasDeviceNotifications
{
    protected ?Closure $deviceNotifications = null;

    /**
     * Each entry has the shape of a chat in the feed, with an id of its own that
     * no conversation can have. They are not counted as unread messages.
     *
     * @param  ?Closure(Model, UserSettings, bool): list<array<string, mixed>>  $callback
     *                                                                                     receives the account, its settings and whether the device keeps a secret entry off the lock screen
     */
    public function deviceNotifications(?Closure $callback): static
    {
        $this->deviceNotifications = $callback;

        return $this;
    }

    /** @return list<array<string, mixed>> */
    public function getDeviceNotifications(Model $user, UserSettings $settings, bool $keepsOffLockScreen): array
    {
        return $this->deviceNotifications === null ? [] : ($this->deviceNotifications)($user, $settings, $keepsOffLockScreen);
    }
}
