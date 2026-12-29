<?php

namespace Wirechat\Wirechat\Http\Controllers;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Wirechat\Wirechat\Enums\NotificationContent;
use Wirechat\Wirechat\Facades\Wirechat;
use Wirechat\Wirechat\Panel;
use Wirechat\Wirechat\Queries\AudibleMessage;
use Wirechat\Wirechat\Support\ParticipantChannel;

/**
 * Tells an open page which message of which chat to sound for, and nothing of what is in it.
 * Asking writes nothing.
 *
 * The routes run the panel's guards and middleware before this.
 */
class AlertsController
{
    public function __invoke(Request $request): JsonResponse
    {
        $panel = Wirechat::currentPanel();
        $user = $request->user();
        abort_unless($panel instanceof Panel && $user instanceof Model, 404);

        $settings = Wirechat::settings($user);
        $message = (new AudibleMessage($panel, $user, $settings))->newest();

        return response()->json([
            // A page opened by another account, before this one signed in, stops at this.
            'channel' => ParticipantChannel::for($panel->getId(), $user),
            'message' => $message === null ? null : [
                'id' => $message->getKey(),
                // A page that shows this chat to its reader does not sound.
                'conversation' => $message->conversation_id,
                // By the server's clock, so that a device with a wrong one decides the same.
                'age' => max(0, (int) $message->created_at?->diffInMilliseconds(now())),
                'hidden' => $settings->notificationContent() === NotificationContent::HIDDEN,
            ],
        ])->header('Cache-Control', 'no-store, private');
    }
}
