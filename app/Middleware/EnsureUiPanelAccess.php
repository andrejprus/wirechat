<?php

namespace Wirechat\Wirechat\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Wirechat\Wirechat\PanelRegistry;
use Wirechat\Wirechat\Support\Access;
use Wirechat\Wirechat\Ui\UiErrors;

/**
 * wirechat.panelAccess for the endpoints of Vue screens. A page answers 404, which a
 * screen would read as "this is gone" and keep what it holds: here the answer says
 * that the panel is closed to the account.
 */
class EnsureUiPanelAccess
{
    public function __construct(private readonly PanelRegistry $panels) {}

    /**
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next, string $panelId): Response
    {
        $panel = $this->panels->all()[$panelId] ?? abort(404);
        $user = $panel->auth();

        if ($user === null || ! Access::panel($user, $panel)) {
            return UiErrors::response(403, 'panel_denied');
        }

        return $next($request);
    }
}
