<?php

namespace App\Http\Middleware;

use App\Admin\AdminAddresses;
use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** The administration pages do not exist for anyone else. */
class EnsureAdministrator
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        abort_unless($user instanceof User && $user->mayAdminister() && AdminAddresses::allows($user, $request->ip()), 404);

        return $next($request);
    }
}
