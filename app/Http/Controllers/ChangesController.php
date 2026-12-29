<?php

namespace Wirechat\Wirechat\Http\Controllers;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Wirechat\Wirechat\Facades\Wirechat;
use Wirechat\Wirechat\Models\Conversation;
use Wirechat\Wirechat\Panel;
use Wirechat\Wirechat\Queries\ChangeDigest;
use Wirechat\Wirechat\Services\ChatLocks;
use Wirechat\Wirechat\Support\Access;

/**
 * Tells a page of a panel without broadcasting whether the chat list, or one
 * chat, holds something new. Only a digest leaves the server.
 *
 * The routes run the panel's guards and middleware before this.
 */
class ChangesController
{
    public function __invoke(Request $request, ?string $conversation = null): JsonResponse
    {
        $panel = Wirechat::currentPanel();
        $user = $request->user();
        // With broadcasting the pages are told, and nobody asks.
        abort_unless($panel instanceof Panel && ! $panel->hasBroadcasting() && $user instanceof Model, 404);

        $changes = new ChangeDigest($panel, $user);

        if ($conversation === null) {
            $digest = $changes->ofList();
        } else {
            $chat = Wirechat::conversationModelClass()::find($conversation);
            // The same answer for a chat that is not there and one that is not theirs.
            abort_unless($chat instanceof Conversation && Access::viewChat($user, $chat), 404);
            // Asking never keeps a chat with a PIN open.
            abort_if(app(ChatLocks::class)->isClosed($chat->getKey(), $user), 423);
            $digest = $changes->ofChat($chat);
        }

        return response()->json(['digest' => $digest])->header('Cache-Control', 'no-store, private');
    }
}
