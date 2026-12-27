<?php

namespace Wirechat\Wirechat\Middleware;

use Closure;
use Illuminate\Contracts\Auth\Middleware\AuthenticatesRequests;
use Illuminate\Http\Request;
use Wirechat\Wirechat\PanelRegistry;
use Wirechat\Wirechat\Support\PanelContext;

class SetCurrentPanel implements AuthenticatesRequests
{
    public function handle(Request $request, Closure $next, ?string $panelId = null)
    {
        $context = new PanelContext;
        try {
            // Pages and invites select the guard before auth. Attachment routes
            // defer selection to ShowAttachmentRequest, inside the same scope.
            if ($panelId !== null) {
                $context->activate(app(PanelRegistry::class)->all()[$panelId] ?? abort(404));
            }

            return $next($request);
        } finally {
            $context->restore();
        }
    }
}
