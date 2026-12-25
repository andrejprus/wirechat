<?php

namespace Workbench\App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Testbench ships /_workbench routes that sign anyone in without a password,
 * and sends guests on "/" there. The demo must offer neither.
 */
class BlockPasswordlessSignIn
{
    public function handle(Request $request, Closure $next): Response
    {
        abort_if($request->is('_workbench', '_workbench/*'), 404);

        if ($request->decodedPath() === '/') {
            return redirect('/test');
        }

        return $next($request);
    }
}
