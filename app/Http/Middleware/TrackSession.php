<?php

namespace App\Http\Middleware;

use App\Admin\SessionRegistry;
use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/** Notes the session of a signed-in account (see SessionRegistry). */
class TrackSession
{
    public function __construct(private readonly SessionRegistry $sessions) {}

    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);
        $user = Auth::guard('web')->user();

        if ($user instanceof User && $request->hasSession()) {
            $this->sessions->seen($request, $user);
        }

        return $response;
    }
}
