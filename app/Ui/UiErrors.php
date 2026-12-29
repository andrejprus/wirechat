<?php

namespace Wirechat\Wirechat\Ui;

use Illuminate\Auth\AuthenticationException;
use Illuminate\Auth\Middleware\EnsureEmailIsVerified;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\ConcurrencyErrorDetector;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Route as MatchedRoute;
use Illuminate\Routing\Router;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use PDOException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Throwable;

/**
 * A refused request of a Vue screen: a code that resources/js/ui/core/errors.ts
 * acts on, and words that are translated here. Never the text of an exception.
 */
final class UiErrors
{
    private const array CODES = [
        401 => 'signed_out',
        403 => 'forbidden',
        404 => 'gone',
        409 => 'conflict',
        419 => 'expired',
        422 => 'refused',
        423 => 'locked',
        426 => 'outdated',
        429 => 'throttled',
        503 => 'busy',
        507 => 'no_room',
    ];

    private const array MESSAGES = [
        'signed_out' => 'wirechat::errors.signed_in_required',
        'forbidden' => 'wirechat::errors.action_forbidden',
        'panel_denied' => 'wirechat::errors.resource_forbidden',
        'viewer_changed' => 'wirechat::errors.pages.419.text',
        'warning_unread' => 'wirechat::errors.action_unavailable',
        'two_factor' => 'wirechat::errors.action_forbidden',
        'unverified' => 'wirechat::errors.action_forbidden',
        'gone' => 'wirechat::errors.action_unavailable',
        'screen_off' => 'wirechat::errors.pages.419.text',
        'conflict' => 'wirechat::errors.action_incomplete',
        'expired' => 'wirechat::errors.pages.419.text',
        'invalid' => 'wirechat::errors.action_incomplete',
        'refused' => 'wirechat::errors.action_incomplete',
        'locked' => 'wirechat::chat_lock.is_locked',
        'outdated' => 'wirechat::errors.pages.419.text',
        'throttled' => 'wirechat::errors.pages.429.text',
        'busy' => 'wirechat::errors.busy',
        'maintenance' => 'wirechat::errors.pages.503.text',
        'no_room' => 'wirechat::errors.no_room',
        'failed' => 'wirechat::errors.unexpected',
    ];

    /**
     * @param  array<string, list<string>>  $errors  of the fields, under the keys the Livewire screen used
     * @param  array<string, mixed>  $headers
     * @param  string|null  $message  a translated text of the endpoint's own
     */
    public static function response(
        int $status,
        string $code,
        ?string $redirect = null,
        array $errors = [],
        array $headers = [],
        ?string $message = null,
    ): JsonResponse {
        return new JsonResponse([
            'code' => $code,
            'message' => $message ?? __(self::MESSAGES[$code] ?? self::MESSAGES['failed']),
            'errors' => (object) $errors,
            'effects' => ['redirect' => $redirect],
        ], $status, [...$headers, ...UiResponse::HEADERS]);
    }

    /**
     * The same refusal for the data that a page embeds: the code and the words, no reply.
     *
     * @return array{status: int, code: string, message: string}
     */
    public static function refusal(HttpExceptionInterface $e): array
    {
        $status = $e->getStatusCode();
        $code = self::CODES[$status] ?? 'failed';

        return ['status' => $status, 'code' => $code, 'message' => (string) __(self::MESSAGES[$code])];
    }

    /** For the exception handler. Null leaves an answer that was made already as it is. */
    public static function render(Throwable $e, Request $request): ?JsonResponse
    {
        if ($e instanceof HttpResponseException) {
            return null;
        }

        if ($e instanceof AuthenticationException) {
            return self::response(401, 'signed_out');
        }

        if ($e instanceof ValidationException) {
            return self::response($e->status, 'invalid', errors: $e->errors());
        }

        // Another writer held the database for longer than the busy timeout.
        if ($e instanceof PDOException && (new ConcurrencyErrorDetector)->causedByConcurrencyError($e)) {
            return self::response(503, 'busy', headers: ['Retry-After' => '2']);
        }

        if (! $e instanceof HttpExceptionInterface) {
            return self::response(500, 'failed');
        }

        $status = $e->getStatusCode();

        if ($status === 403 && self::unverified($request)) {
            return self::response(403, 'unverified', route('verification.notice'), headers: $e->getHeaders());
        }

        // No endpoint answers here: the page asks for what this release does not have, and is loaded
        // again. "gone" would say that a chat was lost.
        if ($status === 405 || ($status === 404 && self::unmatched($request))) {
            return self::response(404, 'screen_off');
        }

        $code = match (true) {
            $status === 503 && app()->isDownForMaintenance() => 'maintenance',
            default => self::CODES[$status] ?? 'failed',
        };

        // The headers hold Retry-After.
        return self::response($status, $code, headers: $e->getHeaders());
    }

    /** A path that no route takes reaches the host's fallback route, or none. */
    private static function unmatched(Request $request): bool
    {
        $route = $request->route();

        return ! $route instanceof MatchedRoute || $route->isFallback;
    }

    /** Laravel's "verified" refuses a script with a bare 403. */
    private static function unverified(Request $request): bool
    {
        $user = $request->user();
        $route = $request->route();

        return $user instanceof MustVerifyEmail && ! $user->hasVerifiedEmail() && $route instanceof MatchedRoute
            && Route::has('verification.notice')
            && array_any(
                app(Router::class)->gatherRouteMiddleware($route),
                static fn (mixed $middleware): bool => is_string($middleware)
                    && is_a(Str::before($middleware, ':'), EnsureEmailIsVerified::class, true),
            );
    }
}
