<?php

namespace App\Http\Middleware;

use App\Auth\TrustedDevices;
use App\Models\User;
use Closure;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Symfony\Component\HttpFoundation\Response;

/** Keeps every signed-in session tied to a device, and refuses the sessions that were ended. */
class TrustDevice
{
    public function __construct(private readonly TrustedDevices $devices) {}

    public function handle(Request $request, Closure $next): Response
    {
        $guard = Auth::guard('web');
        $user = $guard->user();

        if (! $user instanceof User || ! $request->hasSession() || ! $this->devices->available()) {
            return $next($request);
        }

        $id = $this->devices->current($request, $user);

        if ($id !== null && $this->devices->hasExpired($user, $id)) {
            $this->devices->revoke($user, $id);
        }

        // Ending destroys a session, but a request that was running can write it back.
        if (($id !== null && ! $this->devices->exists($user, $id))
            || Cache::has('session-ended:'.hash('sha256', $request->session()->getId()))) {
            $guard->logoutCurrentDevice();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            throw new AuthenticationException('Unauthenticated.', ['web'], route('login'));
        }

        if ($id === null) {
            $this->devices->adopt($request, $user);
            $id = $this->devices->current($request, $user);
        }

        $this->devices->upgrade($request, $user, $id);
        $this->devices->touch($request, $user, $id);

        return $next($request);
    }
}
