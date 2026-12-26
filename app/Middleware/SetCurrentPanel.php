<?php

namespace Wirechat\Wirechat\Middleware;

use Closure;
use Illuminate\Contracts\Auth\Middleware\AuthenticatesRequests;
use Illuminate\Http\Request;
use Wirechat\Wirechat\PanelRegistry;

class SetCurrentPanel implements AuthenticatesRequests
{
    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next, string $panelId)
    {
        $registry = app(PanelRegistry::class);
        $panel = $registry->all()[$panelId] ?? abort(404);
        $registry->setCurrent($panelId);

        // The panel's bare "auth" middleware and the optional guest invite
        // preview must both resolve the actor that the components will use.
        $guard = $panel->authenticatedGuard() ?? array_first($panel->getGuards());
        $previous = auth()->getDefaultDriver();
        if ($guard === null || $guard === $previous) {
            return $next($request);
        }

        auth()->shouldUse($guard);
        try {
            return $next($request);
        } finally {
            auth()->shouldUse($previous);
        }
    }
}
