<?php

namespace App\Http\Middleware;

use App\Models\User;
use App\Services\Account\DemoHistory;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Wirechat\Wirechat\Ui\UiRequest;

/** Recover verified imports when the browser already has a session. */
final readonly class WelcomeChatMember
{
    public function __construct(private DemoHistory $history) {}

    public function handle(Request $request, Closure $next): Response
    {
        // Livewire also replays page middleware using the original GET method. The reads of Vue
        // screens are no page visits either.
        if ($request->isMethod('GET') && ! $request->hasHeader('X-Livewire') && ! UiRequest::matches($request) && ($user = $request->user()) instanceof User) {
            $this->history->welcome($user);
        }

        return $next($request);
    }
}
