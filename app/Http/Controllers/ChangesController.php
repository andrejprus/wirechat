<?php

namespace Wirechat\Wirechat\Http\Controllers;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Wirechat\Wirechat\Facades\Wirechat;
use Wirechat\Wirechat\Models\Conversation;
use Wirechat\Wirechat\Panel;
use Wirechat\Wirechat\Queries\ChangeDigest;
use Wirechat\Wirechat\Services\ChatActivity;
use Wirechat\Wirechat\Services\ChatLocks;
use Wirechat\Wirechat\Support\Access;

/**
 * Tells an open page whether the chat list, or one chat, holds something new, and
 * with `typing` what the others are doing in the chats it names. Of what is in a
 * chat only digests leave the server, and asking writes nothing. With `list` one
 * request serves a chat and the list beside it; with `digest=0` it serves only
 * `typing`, which is asked for more often.
 *
 * The routes run the panel's guards and middleware before this.
 */
class ChangesController
{
    /** The chats of one page that are asked about at once. */
    private const int HINTED = 60;

    public function __invoke(Request $request, ChatActivity $activity, ?string $conversation = null): JsonResponse
    {
        $panel = Wirechat::currentPanel();
        $user = $request->user();
        abort_unless($panel instanceof Panel && $user instanceof Model, 404);

        $typing = $this->typing($request, $activity, $panel, $user);

        if ($conversation === null && $request->query('digest') === '0') {
            return $this->answer($typing);
        }

        $changes = new ChangeDigest($panel, $user);

        if ($conversation === null) {
            return $this->answer(['digest' => $changes->ofList()] + $typing);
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

            return $this->answer(['digest' => $changes->ofChat($chat)] + $typing);
        }

        // A chat that is refused does not blind the list beside it.
        return $this->answer(($refused === null ? ['digest' => $changes->ofChat($chat)] : ['refused' => $refused])
            + ['list' => $changes->ofList()] + $typing);
    }

    /** @return array{typing?: object} nothing where the page did not ask */
    private function typing(Request $request, ChatActivity $activity, Panel $panel, Model $user): array
    {
        $asked = $request->validate(['typing' => ['sometimes', 'string', 'max:2400']])['typing'] ?? null;

        if ($asked === null || ! $panel->hasPresence()) {
            return [];
        }

        $ids = array_filter(explode(',', $asked), static fn (string $id): bool => preg_match('/^[A-Za-z0-9-]{1,64}$/D', $id) === 1);

        return ['typing' => (object) $activity->current($panel, $user, array_slice(array_values(array_unique($ids)), 0, self::HINTED))];
    }

    /** @param  array<string, int|string|object>  $answer */
    private function answer(array $answer): JsonResponse
    {
        return response()->json($answer)->header('Cache-Control', 'no-store, private');
    }
}
