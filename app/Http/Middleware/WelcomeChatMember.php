<?php

namespace App\Http\Middleware;

use App\Models\User;
use App\Services\Account\DemoHistory;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Recover verified imports when the browser already has a session. */
final readonly class WelcomeChatMember
{
    public function __construct(private DemoHistory $history) {}

    public function handle(Request $request, Closure $next): Response
    {
        // Livewire also replays page middleware using the original GET method.
        if ($request->isMethod('GET') && ! $request->hasHeader('X-Livewire') && ($user = $request->user()) instanceof User) {
            $this->history->welcome($user);
        }

        return $next($request);
    }
}
