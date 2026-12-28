<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Vite;
use Laravel\Pulse\Facades\Pulse;
use Symfony\Component\HttpFoundation\Response;

/**
 * Fits the Pulse dashboard into the Content-Security-Policy (SecurityHeaders):
 * its two inline scripts get the request's nonce and its web font, which would
 * come from another server, is left out. Only those exact parts are changed.
 */
class PulsePage
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);
        $content = $response->getContent();
        $nonce = Vite::cspNonce();

        if ($content === false || $nonce === null || ! $request->isMethod('GET')) {
            return $response;
        }

        $tag = '<script nonce="'.$nonce.'">';
        $scripts = Pulse::js();

        $content = str_replace(
            [$scripts, "<script>\nsetDarkClass"],
            [(string) preg_replace('~(\A|</script>\R)<script>~', '${1}'.$tag, $scripts), $tag."\nsetDarkClass"],
            $content,
        );

        return $response->setContent((string) preg_replace('~<link[^>]+fonts\.bunny\.net[^>]*>~', '', $content));
    }
}
