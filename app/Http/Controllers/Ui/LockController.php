<?php

namespace Wirechat\Wirechat\Http\Controllers\Ui;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Wirechat\Wirechat\Actions\Chats\UnlockChat;
use Wirechat\Wirechat\Facades\Wirechat;
use Wirechat\Wirechat\Http\Controllers\Ui\Concerns\WritesToOpenChat;
use Wirechat\Wirechat\Models\Conversation;
use Wirechat\Wirechat\Services\ChatLocks;
use Wirechat\Wirechat\Services\OpenChat;
use Wirechat\Wirechat\Ui\State\OpenChatWrite;
use Wirechat\Wirechat\Ui\UiErrors;
use Wirechat\Wirechat\Ui\UiResponse;

/**
 * The PIN of a chat: entering it, or the account password where it was forgotten,
 * and keeping the chat open while it is used. Nothing of the chat is read here.
 * The PIN and the password are counted by their own limits.
 */
class LockController
{
    use WritesToOpenChat;

    public function unlock(Request $request, string $conversation): UiResponse|JsonResponse
    {
        $chat = $this->closedChat($conversation);
        $refusal = app(UnlockChat::class)->withPin(auth()->user(), $chat, $request->input('pin'));

        return $this->entered($chat, 'pin', $refusal);
    }

    public function unlockWithPassword(Request $request, string $conversation): UiResponse|JsonResponse
    {
        $chat = $this->closedChat($conversation);
        $refusal = app(UnlockChat::class)->withPassword(auth()->user(), $chat, $request->input('password'));

        return $this->entered($chat, 'password', $refusal);
    }

    /**
     * Says that the member is still using an open chat that has a PIN. One that
     * has closed meanwhile is refused with 423 and stays closed.
     */
    public function keep(string $conversation): UiResponse|JsonResponse
    {
        return $this->inChat($conversation, function (OpenChatWrite $chat): UiResponse {
            app(ChatLocks::class)->touch($chat->conversation->getKey(), $chat->viewer);

            return UiResponse::make();
        });
    }

    /** The chat of the address, for its member. The PIN closes it, so nothing more is asked of it. */
    private function closedChat(string $conversation): Conversation
    {
        $chat = Wirechat::conversationModelClass()::find($conversation);
        abort_if($chat === null, 404);

        $viewer = app(UnlockChat::class)->member(auth()->user(), $chat);
        app(OpenChat::class)->mustBeListed($this->panel(), $viewer, $chat);

        return $chat;
    }

    private function entered(Conversation $chat, string $field, ?string $refusal): UiResponse|JsonResponse
    {
        if ($refusal !== null) {
            return UiErrors::response(422, 'invalid', errors: [$field => [$refusal]], message: $refusal);
        }

        return UiResponse::make(['url' => app(OpenChat::class)->page($this->panel(), $chat->getKey())])
            ->event('wc-chat-unlocked');
    }
}
