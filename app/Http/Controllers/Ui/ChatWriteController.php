<?php

namespace Wirechat\Wirechat\Http\Controllers\Ui;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Wirechat\Wirechat\Actions\Chats\AnswerMessageRequest;
use Wirechat\Wirechat\Actions\Chats\LockChat;
use Wirechat\Wirechat\Actions\Chats\MarkChatOpened;
use Wirechat\Wirechat\Actions\Chats\MarkChatRead;
use Wirechat\Wirechat\Actions\Chats\MarkDraft;
use Wirechat\Wirechat\Actions\Chats\MuteChat;
use Wirechat\Wirechat\Actions\Chats\RemoveChat;
use Wirechat\Wirechat\Actions\Groups\LeaveGroup;
use Wirechat\Wirechat\Http\Controllers\Ui\Concerns\ReadsWriteInput;
use Wirechat\Wirechat\Http\Controllers\Ui\Concerns\WritesToOpenChat;
use Wirechat\Wirechat\Models\Conversation;
use Wirechat\Wirechat\Ui\Presenters\ChatFooterPresenter;
use Wirechat\Wirechat\Ui\State\OpenChatWrite;
use Wirechat\Wirechat\Ui\UiResponse;

/**
 * What the Vue chat writes about the chat itself: that it was opened and read, a
 * draft, its mute, PIN and request, and clearing, deleting and leaving it.
 */
class ChatWriteController
{
    use ReadsWriteInput;
    use WritesToOpenChat;

    public function opened(string $conversation): UiResponse|JsonResponse
    {
        return $this->inChat($conversation, function (OpenChatWrite $chat): UiResponse {
            $answer = UiResponse::make();
            app(MarkChatOpened::class)->handle(
                $chat->conversation, $chat->participant,
                static function () use ($answer): void {
                    $answer->event('refresh-chats');
                },
            );

            return $answer;
        });
    }

    /**
     * The newest message that the reader has seen on screen. The page sends this by
     * itself, so it does not count as use of the session.
     */
    public function read(Request $request, string $conversation): UiResponse|JsonResponse
    {
        return $this->inChat($conversation, function (OpenChatWrite $chat) use ($request): UiResponse {
            $id = $request->input('message');
            abort_unless(is_int($id), 422);
            $seen = app(MarkChatRead::class)->seen($chat->conversation, $chat->participant, $id);
            $answer = UiResponse::make($seen);

            return $seen['marked'] ? $answer->event('refresh-chats') : $answer;
        });
    }

    public function draft(Request $request, string $conversation): UiResponse|JsonResponse
    {
        return $this->inChat($conversation, function (OpenChatWrite $chat) use ($request): UiResponse {
            app(MarkDraft::class)->handle($chat->panel, $chat->participant, $this->wanted($request, 'drafted'));

            return UiResponse::make();
        });
    }

    public function mute(Request $request, string $conversation): UiResponse|JsonResponse
    {
        return $this->inChat($conversation, function (OpenChatWrite $chat) use ($request): UiResponse {
            app(MuteChat::class)->mute(
                $chat->viewer, $chat->participant, $request->input('duration'), static fn (): Conversation => $chat->conversation,
            );

            return UiResponse::make()->event('refresh-chats')
                ->toast((string) __('wirechat::toasts.chat_muted'), key: 'chat-mute');
        });
    }

    public function unmute(string $conversation): UiResponse|JsonResponse
    {
        return $this->inChat($conversation, function (OpenChatWrite $chat): UiResponse {
            app(MuteChat::class)->unmute($chat->viewer, $chat->participant, static fn (): Conversation => $chat->conversation);

            return UiResponse::make()->event('refresh-chats')
                ->toast((string) __('wirechat::toasts.chat_unmuted'), key: 'chat-mute');
        });
    }

    public function clear(string $conversation): UiResponse|JsonResponse
    {
        return $this->inChat($conversation, function (OpenChatWrite $chat): UiResponse {
            app(RemoveChat::class)->clear($chat->panel, $chat->viewer, $chat->conversation, $chat->participant);

            return $this->closed($chat)->toast((string) __('wirechat::toasts.chat_cleared'));
        });
    }

    public function delete(string $conversation): UiResponse|JsonResponse
    {
        return $this->inChat($conversation, function (OpenChatWrite $chat): UiResponse {
            app(RemoveChat::class)->delete($chat->panel, $chat->viewer, $chat->conversation, $chat->participant);

            return $this->closed($chat)
                ->event('chat-deleted', ['conversationId' => $chat->conversation->getKey()])
                ->toast((string) __('wirechat::toasts.chat_deleted'));
        });
    }

    public function leave(string $conversation): UiResponse|JsonResponse
    {
        return $this->inChat($conversation, function (OpenChatWrite $chat): UiResponse {
            app(LeaveGroup::class)->handle($chat->viewer, $chat->conversation);

            return $this->closed($chat)->toast((string) __('wirechat::toasts.chat_left'));
        });
    }

    /** Closes the chat behind its PIN again. One without a PIN stays as it is. */
    public function lock(string $conversation): UiResponse|JsonResponse
    {
        return $this->inChat($conversation, function (OpenChatWrite $chat): UiResponse {
            $locked = app(LockChat::class)->handle($chat->viewer, $chat->conversation->getKey());

            return $locked ? $this->closed($chat, ['locked' => true]) : UiResponse::make(['locked' => false]);
        });
    }

    public function acceptRequest(string $conversation): UiResponse|JsonResponse
    {
        return $this->inChat($conversation, function (OpenChatWrite $chat): UiResponse {
            app(AnswerMessageRequest::class)->accept($chat->panel, $chat->viewer, $chat->conversation, $this->awaited($chat));

            return UiResponse::make()->event('refresh-chats')
                ->toast((string) __('wirechat::chat.message_request.messages.accepted'));
        });
    }

    public function dismissRequest(string $conversation): UiResponse|JsonResponse
    {
        return $this->inChat($conversation, function (OpenChatWrite $chat): UiResponse {
            app(AnswerMessageRequest::class)->dismiss($chat->panel, $chat->viewer, $chat->conversation, $this->awaited($chat));

            return $this->closed($chat)->toast((string) __('wirechat::chat.message_request.messages.dismissed'));
        });
    }

    /** @return \Closure(): bool whether the chat waits for the viewer's answer */
    private function awaited(OpenChatWrite $chat): \Closure
    {
        // A request that waits for this viewer is one with no participant of theirs.
        return static fn (): bool => app(ChatFooterPresenter::class)
            ->requestState($chat->panel, $chat->viewer, $chat->conversation, $chat->participant, null)['respond'];
    }

    /**
     * The chat cannot stay on screen. The screen decides where to go: a page to the
     * list at `url`, a widget back to its own.
     *
     * @param  array<string, mixed>  $data
     */
    private function closed(OpenChatWrite $chat, array $data = []): UiResponse
    {
        return UiResponse::make($data + ['url' => $chat->panel->chatsUrl()])
            ->event('close-chat', ['conversation' => $chat->conversation->getKey()])
            ->event('refresh-chats');
    }
}
