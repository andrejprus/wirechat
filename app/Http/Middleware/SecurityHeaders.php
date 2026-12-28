<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Vite;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

/**
 * The browser-side rules of the application: where a page may load from, who may
 * frame it and which devices it may use. Files nginx serves itself do not pass here.
 */
class SecurityHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        // Set before the page renders: Vite and Livewire put it on their script tags.
        $nonce = Vite::useCspNonce();
        $response = $next($request);

        $response->headers->set('Content-Security-Policy', $this->policy($request, $response, $nonce));
        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('X-Frame-Options', 'SAMEORIGIN');
        // Invite and password reset addresses hold a secret.
        $response->headers->set('Referrer-Policy', 'same-origin');
        // The chat records voice and video and can share a place.
        $response->headers->set('Permissions-Policy', 'camera=(self), microphone=(self), geolocation=(self), display-capture=(), payment=(), usb=(), serial=(), bluetooth=(), midi=()');

        if ($request->isSecure()) {
            $response->headers->set('Strict-Transport-Security', 'max-age=31536000');
        }

        return $response;
    }

    private function policy(Request $request, Response $response, string $nonce): string
    {
        $type = Str::lower((string) $response->headers->get('Content-Type'));

        // The browser's own PDF viewer does not open under a restrictive policy.
        if (str_starts_with($type, 'application/pdf')) {
            return "frame-ancestors 'self'";
        }

        // An SVG opened by its address is a document that could run scripts.
        if (str_starts_with($type, 'image/svg')) {
            return "default-src 'none'; style-src 'unsafe-inline'; img-src data:; frame-ancestors 'self'; sandbox";
        }

        // Only the administration draws charts, with Google's library.
        $charts = $request->is('admin', 'admin/*') ? ' https://www.gstatic.com/charts/' : '';

        return implode('; ', [
            "default-src 'self'",
            "base-uri 'self'",
            "object-src 'none'",
            "frame-ancestors 'self'",
            "form-action 'self'",
            // Alpine evaluates the expressions of its attributes, which needs 'unsafe-eval'.
            // Text of users must therefore never become part of such an expression.
            "script-src 'self' 'nonce-{$nonce}' 'unsafe-eval'{$charts}",
            // No onclick and its like, whatever the line above allows.
            "script-src-attr 'none'",
            // Style attributes and the styles Livewire adds to the page.
            "style-src 'self' 'unsafe-inline'{$charts}",
            "img-src 'self' data: blob:",
            "media-src 'self' data: blob:",
            "font-src 'self' data:",
            // Reverb answers on the same host.
            "connect-src 'self' wss://{$request->getHttpHost()} data: blob:",
            "worker-src 'self'",
            "manifest-src 'self'",
            'report-uri '.route('csp.report', absolute: false),
        ]);
    }
}
