<?php

namespace App\Http\Controllers\Auth;

use App\Auth\SignInAlerts;
use App\Auth\TrustedDevices;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/** The owner's answer to a sign-in from a new device. */
class SignInAlertController
{
    public function __construct(private readonly SignInAlerts $alerts, private readonly TrustedDevices $devices) {}

    public function confirm(Request $request, int $alert): RedirectResponse
    {
        $user = $this->user($request);
        $this->alerts->confirm($user, $alert, $this->devices->current($request, $user));

        return back();
    }

    public function reject(Request $request, int $alert): RedirectResponse
    {
        $user = $this->user($request);
        $this->alerts->reject($user, $alert, $this->devices->current($request, $user));

        return back();
    }

    /** Closes the reminder to change the password. */
    public function close(Request $request): RedirectResponse
    {
        $this->alerts->closeRejected($this->user($request));

        return back();
    }

    private function user(Request $request): User
    {
        $user = $request->user();
        abort_unless($user instanceof User && $this->alerts->available(), 404);

        return $user;
    }
}
