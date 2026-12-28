<?php

namespace App\Http\Middleware;

use App\Http\Controllers\Auth\BlockedController;
use App\Models\User;
use Closure;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Ends the sessions of a blocked account, remembered ones too. In the web group,
 * so pages, Livewire updates and broadcasting authorization all pass through it.
 */
class SignOutBlockedUsers
{
    public function handle(Request $request, Closure $next): Response
    {
        $guard = Auth::guard('web');
        $user = $guard->user();

        if ($user instanceof User && $user->isBlocked()) {
            $guard->logoutCurrentDevice();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
            BlockedController::remember($request, $user);

            throw new AuthenticationException('Unauthenticated.', ['web'], route('account.blocked'));
        }

        return $next($request);
    }
}
