<?php

namespace Wirechat\Wirechat\Support;

use Closure;
use Illuminate\Broadcasting\BroadcastException;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Log;
use Psr\Http\Client\ClientExceptionInterface;
use Throwable;
use Wirechat\Wirechat\Enums\MessageRequestStatus;
use Wirechat\Wirechat\Events\MessageRequestUpdated;
use Wirechat\Wirechat\Models\Conversation;
use Wirechat\Wirechat\PanelRegistry;

final class MessageDelivery
{
    /** A host transaction can commit after Livewire has restored another panel. */
    public static function afterCommit(Model $source, Closure $publish): void
    {
        $connection = $source->getConnection();
        if ($connection->transactionLevel() === 0) {
            $publish();

            return;
        }

        $registry = app(PanelRegistry::class);
        $panel = $registry->getCurrent();
        $connection->afterCommit(static function () use ($registry, $panel, $publish): void {
            $previous = $registry->getCurrent();
            try {
                $registry->restoreCurrent($panel);
                $publish();
            } finally {
                $registry->restoreCurrent($previous);
            }
        });
    }

    /** Broadcast to everyone else once the change is committed; a failed delivery is only reported. */
    public static function toOthers(Model $source, object $event): void
    {
        self::afterCommit($source, static function () use ($event): void {
            try {
                broadcast($event)->toOthers();
            } catch (Throwable $failure) {
                self::reportFailure($event::class, $failure);
            }
        });
    }

    /** Request decisions use a synchronous broadcaster. Keep application listener errors visible. */
    public static function requestAfterCommit(Conversation $conversation, Closure $publish): void
    {
        self::afterCommit($conversation, static function () use ($publish): void {
            try {
                $publish();
            } catch (BroadcastException|ClientExceptionInterface $failure) {
                self::reportFailure(MessageRequestUpdated::class, $failure);
            }
        });
    }

    /**
     * Tells the sender of a request, and the other sessions of whoever decided it,
     * once the decision is committed. Without a sender there is nobody to tell.
     */
    public static function requestDecided(Conversation $conversation, ?Model $sender, int|string $conversationId, MessageRequestStatus $status, ?string $panelId, Model|Authenticatable $decidedBy): void
    {
        if ($sender === null) {
            return;
        }

        $event = new MessageRequestUpdated($sender, $conversationId, $status, $panelId, $decidedBy instanceof Model ? $decidedBy : null);
        // This tab updates itself; the user's other tabs and devices need the event.
        $event->dontBroadcastToCurrentUser();
        self::requestAfterCommit($conversation, static fn () => event($event));
    }

    /** A provider error can include the payload or a signed URL. */
    public static function reportFailure(string $event, Throwable $failure): void
    {
        rescue(fn () => Log::error('Wirechat message delivery failed.', [
            'event' => $event,
            'exception' => $failure::class,
            'code' => $failure->getCode(),
        ]), report: false);
    }
}
