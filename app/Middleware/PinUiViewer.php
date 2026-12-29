<?php

namespace Wirechat\Wirechat\Middleware;

use Closure;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Wirechat\Wirechat\PanelRegistry;
use Wirechat\Wirechat\Ui\UiErrors;
use Wirechat\Wirechat\Ui\UiRequest;

/**
 * A page belongs to the account it was drawn for. Once another one is signed in,
 * its requests are refused before anything is looked up for the new account.
 */
class PinUiViewer
{
    public function __construct(private readonly PanelRegistry $panels) {}

    /**
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next, string $panelId): Response
    {
        $viewer = ($this->panels->all()[$panelId] ?? abort(404))->authenticatedViewerKey();

        if ($viewer === null) {
            throw new AuthenticationException;
        }

        // A missing value is refused like another account's.
        if (! hash_equals($viewer, UiRequest::viewer($request))) {
            return UiErrors::response(403, 'viewer_changed');
        }

        return $next($request);
    }
}
