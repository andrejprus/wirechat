<?php

namespace Wirechat\Wirechat\Http\Controllers\Ui;

use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Wirechat\Wirechat\Http\Controllers\Ui\Concerns\WritesToOpenChat;
use Wirechat\Wirechat\Models\Message;
use Wirechat\Wirechat\Queries\NextUnreadChat;
use Wirechat\Wirechat\Queries\ReactionDetails;
use Wirechat\Wirechat\Services\MemberSuggestions;
use Wirechat\Wirechat\Services\MessageReceipts;
use Wirechat\Wirechat\Services\OpenChat;
use Wirechat\Wirechat\Support\Enums\ToastType;
use Wirechat\Wirechat\Ui\State\OpenChatWrite;
use Wirechat\Wirechat\Ui\UiResponse;

/**
 * What the Vue chat asks while it is open: who reacted and who read, whom to offer
 * while somebody writes or names people on a photo, and the next unread chat. Each
 * runs the guards of the chat's window and then those of the method that the
 * Livewire chat calls. None of them writes.
 */
class ChatLookupController
{
    use WritesToOpenChat;

    public function reactions(Request $request, string $conversation): UiResponse|JsonResponse
    {
        return $this->inChat($conversation, function (OpenChatWrite $chat) use ($request): UiResponse {
            abort_unless($chat->panel->hasMessageReactions(), 403);

            return UiResponse::make(['reactors' => app(ReactionDetails::class)->of($this->message($chat, $request))]);
        });
    }

    public function readInfo(Request $request, string $conversation): UiResponse|JsonResponse
    {
        return $this->inChat($conversation, function (OpenChatWrite $chat) use ($request): UiResponse {
            abort_unless($chat->panel->hasMessageReadTimes(), 403);

            return UiResponse::make(app(MessageReceipts::class)->seenBy($chat->conversation, $chat->viewer, $this->message($chat, $request)));
        });
    }

    public function mentionCandidates(Request $request, string $conversation): UiResponse|JsonResponse
    {
        return $this->inChat($conversation, function (OpenChatWrite $chat) use ($request): UiResponse {
            $warning = null;
            $members = app(MemberSuggestions::class)->mentions(
                $chat->panel, $chat->conversation, $chat->participant, $request->query('search'),
                fn (): bool => $chat->mayPost($chat->participant),
                $this->within('mentions', $chat->viewer, $warning),
            );

            return $this->warned(UiResponse::make(['members' => $members]), $warning);
        });
    }

    public function photoTagCandidates(Request $request, string $conversation): UiResponse|JsonResponse
    {
        return $this->inChat($conversation, function (OpenChatWrite $chat) use ($request): UiResponse {
            $warning = null;
            $members = app(MemberSuggestions::class)->photoTags(
                $chat->panel, $chat->conversation, $chat->participant, $request->query('search'),
                fn (): bool => $chat->mayPost($chat->participant),
                $this->within('mentions', $chat->viewer, $warning),
            );

            return $this->warned(UiResponse::make(['members' => $members]), $warning);
        });
    }

    public function nextUnread(string $conversation): UiResponse|JsonResponse
    {
        return $this->inChat($conversation, static function (OpenChatWrite $chat): UiResponse {
            $next = app(NextUnreadChat::class)->after($chat->panel, $chat->viewer, $chat->conversation);
            $answer = UiResponse::make([
                'conversation' => $next?->getKey(),
                'url' => $next === null ? null : $chat->panel->chatRouteIfRegistered($next->getKey()),
            ]);

            return $next === null
                ? $answer->toast((string) __('wirechat::chat.next_unread.none'), type: ToastType::Info)
                : $answer;
        });
    }

    /**
     * The message that the query names by the token of its row. One that was deleted
     * since is a conflict: "gone" would say that the chat was lost.
     */
    private function message(OpenChatWrite $chat, Request $request): Message
    {
        $token = $request->query('message');
        abort_unless(is_string($token) && strlen($token) <= 4000, 422);

        try {
            return app(OpenChat::class)->message($chat->panel, $chat->viewer, $chat->conversation, $token);
        } catch (ModelNotFoundException) {
            abort(409);
        }
    }
}
