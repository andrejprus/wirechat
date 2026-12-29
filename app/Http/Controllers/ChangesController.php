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
 * Tells an open page whether the chat list, or one chat, holds something new.
 * Only digests leave the server, and asking writes nothing. With `list` one
 * request serves a chat and the list beside it.
 *
 * The routes run the panel's guards and middleware before this.
 */
class ChangesController
{
    public function __invoke(Request $request, ?string $conversation = null): JsonResponse
    {
        $panel = Wirechat::currentPanel();
        $user = $request->user();
        abort_unless($panel instanceof Panel && $user instanceof Model, 404);

        $changes = new ChangeDigest($panel, $user);

        if ($conversation === null) {
            return $this->answer(['digest' => $changes->ofList()]);
        }

        $chat = Wirechat::conversationModelClass()::find($conversation);
        // The same answer for a chat that is not there and one that is not theirs.
        $refused = match (true) {
            ! $chat instanceof Conversation || ! Access::viewChat($user, $chat) => 404,
            // Asking never keeps a chat with a PIN open.
            app(ChatLocks::class)->isClosed($chat->getKey(), $user) => 423,
            default => null,
        };

        if (! $request->boolean('list')) {
            abort_if($refused !== null, $refused);

            return $this->answer(['digest' => $changes->ofChat($chat)]);
        }

        // A chat that is refused does not blind the list beside it.
        return $this->answer(($refused === null ? ['digest' => $changes->ofChat($chat)] : ['refused' => $refused])
            + ['list' => $changes->ofList()]);
    }

    /** @param  array<string, int|string>  $answer */
    private function answer(array $answer): JsonResponse
    {
        return response()->json($answer)->header('Cache-Control', 'no-store, private');
    }
}
