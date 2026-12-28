<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Wirechat\Wirechat\Facades\Wirechat;

/**
 * The application must never offer a passwordless sign-in (Testbench ships one under
 * /_workbench), and its home page is the chat list.
 */
class BlockPasswordlessSignIn
{
    public function handle(Request $request, Closure $next): Response
    {
        abort_if($request->is('_workbench', '_workbench/*'), 404);

        if ($request->decodedPath() === '/') {
            return redirect(Wirechat::getDefaultPanel()->chatsRoute(false));
        }

        return $next($request);
    }
}
