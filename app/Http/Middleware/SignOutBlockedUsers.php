<?php

namespace App\Http\Middleware;

use App\Http\Controllers\Auth\RestrictionController;
use App\Models\User;
use App\Moderation\Restriction;
use Closure;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;
use Wirechat\Wirechat\Facades\Wirechat;

/**
 * Ends the sessions of a blocked account, remembered ones too, and shows a new case. In the web group,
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
            RestrictionController::remember($request, $user);

            throw new AuthenticationException('Unauthenticated.', ['web'], route('account.restriction'));
        }

        // A warning or a limit is shown before the chats, until it was read.
        if ($user instanceof User && $request->isMethod('GET') && ! $request->expectsJson() && ! $request->hasHeader('X-Livewire')
            && $request->routeIs('wirechat.'.Wirechat::getDefaultPanel()->getPath().'.chat*') && Restriction::available()
            && $user->liveRestrictions->contains(static fn (Restriction $case): bool => $case->type !== 'email' && $case->acknowledged_at === null)) {
            return redirect()->route('account.restriction');
        }

        return $next($request);
    }
}
