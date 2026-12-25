<?php

namespace Wirechat\Wirechat\Jobs\Support;

use Carbon\CarbonInterface;
use Error;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Broadcasting\BroadcastException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Database\LostConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Queue\Jobs\SyncJob;
use Illuminate\Support\Facades\Log;
use JsonException;
use LogicException;
use Pusher\ApiErrorException;
use Pusher\PusherException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Throwable;
use Wirechat\Wirechat\Exceptions\NoPanelProvidedException;

/**
 * How the package's queued work treats an exception.
 */
final class QueueFailure
{
    /** Seconds after its message during which a realtime notification is still sent. */
    public const int WINDOW = 60;

    /** Seconds a retry needs, after its backoff, to be picked up and finished. */
    private const int MARGIN = 5;

    /**
     * An error that a retry cannot fix. Everything not listed here is retried.
     */
    public static function isPermanent(Throwable $exception): bool
    {
        // Extends LogicException, but the next attempt reconnects.
        if ($exception instanceof LostConnectionException) {
            return false;
        }

        if ($exception instanceof Error
            || $exception instanceof LogicException
            || $exception instanceof JsonException
            || $exception instanceof AuthorizationException
            || $exception instanceof ModelNotFoundException
            || $exception instanceof NoPanelProvidedException
            || ($exception instanceof PusherException && ! $exception instanceof ApiErrorException)) {
            return true;
        }

        // The Pusher and Ably broadcasters keep neither a status nor a previous exception.
        if ($exception instanceof BroadcastException) {
            $previous = $exception->getPrevious();

            return $previous !== null && self::isPermanent($previous);
        }

        $status = match (true) {
            $exception instanceof RequestException => $exception->response->status(),
            $exception instanceof HttpExceptionInterface => $exception->getStatusCode(),
            default => null,
        };

        return $status !== null && $status >= 400 && $status < 500 && ! in_array($status, [408, 425, 429], true);
    }

    /**
     * Whether a queued job about a recent message has to fail now: the error is
     * permanent, or its next attempt would start after the message became too old.
     */
    public static function failsNow(Throwable $exception, object $job, ?CarbonInterface $createdAt): bool
    {
        if (self::isPermanent($exception)) {
            return true;
        }

        $queued = $job->job ?? null;

        // "sync" has no retries and throws the exception to its caller anyway.
        if ($createdAt === null || $queued === null || $queued instanceof SyncJob) {
            return false;
        }

        $backoff = explode(',', (string) $queued->backoff());
        $delay = (int) ($backoff[$queued->attempts() - 1] ?? end($backoff));

        return $createdAt->diffInSeconds(now()) + $delay + self::MARGIN >= self::WINDOW;
    }

    /**
     * Log a failed job, event or notification.
     *
     * Only identifiers go in: exception messages can quote query bindings
     * (message bodies) or signed URLs.
     *
     * @param  array<string, mixed>  $context
     */
    public static function log(object $work, ?Throwable $exception, array $context = []): void
    {
        // A failing logger must not replace the exception that "sync" throws to the request.
        rescue(fn () => Log::error('Wirechat queued work failed.', [
            'work' => $work::class,
            ...$context,
            'exception' => $exception === null ? null : $exception::class,
            'code' => $exception?->getCode(),
        ]), report: false);
    }
}
