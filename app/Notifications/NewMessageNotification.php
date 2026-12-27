<?php

namespace Wirechat\Wirechat\Notifications;

use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Notifications\Messages\BroadcastMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Queue\Attributes\Backoff;
use Illuminate\Queue\Attributes\Tries;
use Illuminate\Queue\Middleware\FailOnException;
use Throwable;
use Wirechat\Wirechat\Jobs\Support\QueueFailure;
use Wirechat\Wirechat\Models\Message;

/**
 * Sent immediately unless a subclass implements ShouldQueue; the retry settings,
 * middleware and failed() below then apply to the queued notification.
 */
#[Tries(3)]
#[Backoff(10, 60)]
class NewMessageNotification extends Notification implements ShouldBroadcastNow
{
    /**
     * Create a new notification instance.
     */
    public $message;

    public function __construct(Message $message)
    {
        $this->message = $message;
    }

    /**
     * Get the notification's delivery channels.
     *
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['broadcast'];

    }

    // Broadcast data for real-time notifications
    public function toBroadcast($notifiable)
    {

        return new BroadcastMessage([
            'message_id' => $this->message->id,
            'conversation_id' => $this->message->conversation_id,
        ]);
    }

    /**
     * @return list<object>
     */
    public function middleware(object $notifiable, string $channel)
    {
        return [new FailOnException(static fn (Throwable $exception): bool => QueueFailure::isPermanent($exception))];
    }

    /**
     * @return void
     */
    public function failed(?Throwable $exception)
    {
        QueueFailure::log($this, $exception, [
            'message_id' => $this->message->getKey(),
            'conversation_id' => $this->message->conversation_id,
        ]);
    }
}
