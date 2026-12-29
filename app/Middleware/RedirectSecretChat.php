<?php

namespace Wirechat\Wirechat\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Wirechat\Wirechat\PanelRegistry;
use Wirechat\Wirechat\Services\SecretChats;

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
        $conversationId = $request->route('conversation');

        if (app(PanelRegistry::class)->get($panelId)?->hasSecretChats() && app(SecretChats::class)->isSecret($conversationId)) {
            return redirect()->route("wirechat.secret.{$panelId}.show", ['conversation' => $conversationId]);
        }

        return $next($request);
    }
}
