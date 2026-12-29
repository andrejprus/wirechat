<?php

namespace Wirechat\Wirechat\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Wirechat\Wirechat\PanelRegistry;
use Wirechat\Wirechat\Services\OpenChat;

/**
 * A secret chat is read and written on its own page, so the panel's chat route
 * leads there. It runs after the chat middleware, which refuses outsiders first.
 */
class RedirectSecretChat
{
    /**
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next, string $panelId): Response
    {
        $page = app(OpenChat::class)->secretPage(app(PanelRegistry::class)->get($panelId), $request->route('conversation'));

        return $page === null ? $next($request) : redirect($page);
    }
}
