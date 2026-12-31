<?php

namespace Wirechat\Wirechat\Http\Controllers\Ui;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Validator;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Wirechat\Wirechat\Actions\Chats\OpenChatFromMessage;
use Wirechat\Wirechat\Actions\Invites\OpenInviteLink;
use Wirechat\Wirechat\Actions\Messages\DeleteMessages;
use Wirechat\Wirechat\Actions\Messages\EditMessage;
use Wirechat\Wirechat\Actions\Messages\MarkImportant;
use Wirechat\Wirechat\Actions\Messages\MarkNeedsReply;
use Wirechat\Wirechat\Actions\Messages\PinMessages;
use Wirechat\Wirechat\Actions\Messages\SaveQuickReaction;
use Wirechat\Wirechat\Actions\Messages\ToggleReaction;
use Wirechat\Wirechat\Actions\Messages\Written;
use Wirechat\Wirechat\Enums\WriteState;
use Wirechat\Wirechat\Http\Controllers\Ui\Concerns\ReadsWriteInput;
use Wirechat\Wirechat\Http\Controllers\Ui\Concerns\WritesToOpenChat;
use Wirechat\Wirechat\Models\Conversation;
use Wirechat\Wirechat\Models\Message;
use Wirechat\Wirechat\Support\Enums\ToastType;
use Wirechat\Wirechat\Ui\State\OpenChatWrite;
use Wirechat\Wirechat\Ui\UiErrors;
use Wirechat\Wirechat\Ui\UiResponse;

/**
 * What the Vue chat does with a message that is stored. Each names it by the token
 * its row carries, and the Action that the Livewire chat calls checks it again.
 */
class MessageController
{
    use ReadsWriteInput;
    use WritesToOpenChat;

    public function react(Request $request, string $conversation): UiResponse|JsonResponse
    {
        return $this->inChat($conversation, function (OpenChatWrite $chat) use ($request): UiResponse|JsonResponse {
            $added = false;
            $written = app(ToggleReaction::class)->react(
                $chat->panel, $chat->viewer, $chat->conversation, $chat->receiver,
                $this->text($request, 'message'), $this->text($request, 'emoji', 64),
                $chat->mayPost(...),
                $chat->limit(...),
                static function (Message $message, bool $first) use (&$added): void {
                    $added = $first;
                },
                $this->wanted($request, 'on'),
            );

            return $this->written($written, ['added' => $added]);
        });
    }

    public function quickReaction(Request $request, string $conversation): UiResponse|JsonResponse
    {
        return $this->inChat($conversation, function (OpenChatWrite $chat) use ($request): UiResponse {
            app(SaveQuickReaction::class)->handle($chat->panel, $chat->viewer, $this->text($request, 'emoji', 64), $chat->limit(...));

            return UiResponse::make()->toast((string) __('wirechat::toasts.reaction_saved'));
        });
    }

    public function pin(Request $request, string $conversation): UiResponse|JsonResponse
    {
        return $this->inChat($conversation, function (OpenChatWrite $chat) use ($request): UiResponse|JsonResponse {
            $written = app(PinMessages::class)->pin(
                $chat->panel, $chat->viewer, $chat->conversation, $this->text($request, 'message'), $this->wanted($request, 'everyone'),
                $chat->mayPost(...), $chat->limit(...), static fn () => null, static fn (Message $line) => null,
            );

            return $this->pinned($written, 'wirechat::toasts.message_pinned');
        });
    }

    public function unpin(Request $request, string $conversation): UiResponse|JsonResponse
    {
        return $this->inChat($conversation, function (OpenChatWrite $chat) use ($request): UiResponse|JsonResponse {
            $written = app(PinMessages::class)->unpin(
                $chat->panel, $chat->viewer, $chat->conversation, $this->text($request, 'message'), $chat->limit(...), static fn () => null,
            );

            return $this->pinned($written, 'wirechat::toasts.message_unpinned');
        });
    }

    public function unpinAll(string $conversation): UiResponse|JsonResponse
    {
        return $this->inChat($conversation, function (OpenChatWrite $chat): UiResponse|JsonResponse {
            $written = app(PinMessages::class)->unpinAll(
                $chat->panel, $chat->viewer, $chat->conversation, $chat->limit(...), static fn () => null,
            );

            return $this->pinned($written, 'wirechat::toasts.messages_unpinned');
        });
    }

    public function important(Request $request, string $conversation): UiResponse|JsonResponse
    {
        return $this->inChat($conversation, function (OpenChatWrite $chat) use ($request): UiResponse {
            $important = $this->wanted($request, 'on');
            app(MarkImportant::class)->handle(
                $chat->panel, $chat->viewer, $chat->conversation, $this->text($request, 'message'), $important, $chat->limit(...),
            );

            return UiResponse::make()->toast(
                (string) __($important ? 'wirechat::toasts.marked_important' : 'wirechat::toasts.unmarked_important'),
                key: 'important',
            );
        });
    }

    public function needsReply(Request $request, string $conversation): UiResponse|JsonResponse
    {
        return $this->inChat($conversation, function (OpenChatWrite $chat) use ($request): UiResponse {
            $marks = app(MarkNeedsReply::class);
            $token = $this->text($request, 'message');

            // The author may take the mark back also after others can no longer write.
            if (! $this->wanted($request, 'on')) {
                $marks->unmark($chat->panel, $chat->viewer, $chat->conversation, $token, $chat->limit(...));

                return UiResponse::make()->event('refresh-chats');
            }

            $marks->mark(
                $chat->panel, $chat->viewer, $chat->conversation, $token,
                fn (): bool => $chat->mayPost($chat->participant), $chat->limit(...),
            );

            return UiResponse::make()->event('refresh-chats')->toast((string) __('wirechat::toasts.marked_reply'));
        });
    }

    public function delete(Request $request, string $conversation): UiResponse|JsonResponse
    {
        return $this->inChat($conversation, function (OpenChatWrite $chat) use ($request): UiResponse {
            $everyone = $this->wanted($request, 'everyone');
            $message = app(DeleteMessages::class)->message(
                $chat->panel, $chat->viewer, $chat->conversation, $this->text($request, 'message'), $everyone, $chat->participant,
            );

            return $this->withdrawn($chat, collect([$message]), $everyone);
        });
    }

    public function deleteMany(Request $request, string $conversation): UiResponse|JsonResponse
    {
        return $this->inChat($conversation, function (OpenChatWrite $chat) use ($request): UiResponse {
            $everyone = $this->wanted($request, 'everyone');
            $messages = app(DeleteMessages::class)->chosen(
                $chat->panel, $chat->viewer, $chat->conversation, $request->input('messages'), $everyone, $chat->participant,
            );

            return $this->withdrawn($chat, $messages, $everyone);
        });
    }

    /**
     * The message that the composer opens for editing: the named one, or with none
     * named the viewer's newest that can still be changed, if there is one. It
     * writes nothing.
     */
    public function editable(Request $request, string $conversation): UiResponse|JsonResponse
    {
        return $this->inChat($conversation, function (OpenChatWrite $chat) use ($request): UiResponse {
            $edits = app(EditMessage::class);
            $edits->mustBeOffered($chat->panel, $chat->viewer);
            $token = $this->optionalText($request, 'message');

            if ($token === null) {
                $latest = $chat->participant !== null && $chat->mayPost($chat->participant)
                    ? $edits->latest($chat->conversation, $chat->participant)
                    : null;

                if ($latest === null) {
                    return UiResponse::make(['message' => null]);
                }

                $token = encrypt($latest->getKey());
            }

            $message = $edits->message($chat->panel, $chat->viewer, $chat->conversation, $chat->receiver, $token, $chat->mayPost(...));

            return UiResponse::make(['message' => ['id' => $message->getKey(), 'token' => $token, 'body' => (string) $message->body]]);
        });
    }

    public function edit(Request $request, string $conversation): UiResponse|JsonResponse
    {
        return $this->inChat($conversation, function (OpenChatWrite $chat) use ($request): UiResponse|JsonResponse {
            $edits = app(EditMessage::class);
            $body = $this->text($request, 'body', 1_000_000);
            $written = $edits->handle(
                $chat->panel, $chat->viewer, $chat->conversation, $chat->receiver,
                $this->text($request, 'message'), $body, $request->input('mentions', []),
                mayPost: $chat->mayPost(...),
                validate: static function (array $rules) use ($edits, $body): void {
                    Validator::make(['editBody' => $body], $rules, $edits->validationMessages())->validate();
                },
                limit: $chat->limit(...),
                saved: static fn (Message $message) => null,
            );
            $answer = $this->written($written);

            return $answer instanceof UiResponse && $written->state === WriteState::Done
                ? $answer->event('refresh-chats')->toast((string) __('wirechat::toasts.message_updated'))
                : $answer;
        });
    }

    /** The chat with the person that a forwarded message came from, while they let it be linked. */
    public function openAuthor(Request $request, string $conversation): UiResponse|JsonResponse
    {
        return $this->inChat($conversation, function (OpenChatWrite $chat) use ($request): UiResponse {
            $viewer = $request->user();
            $warning = null;
            $found = app(OpenChatFromMessage::class)->forwardAuthor(
                $chat->panel, $viewer, $chat->conversation, $this->text($request, 'message'),
                $this->within('chats', $viewer, $warning),
                static function (string $why) use (&$warning): void {
                    $warning = $why;
                },
            );

            return $this->opened($chat, $found, $warning);
        });
    }

    /** The chat with a person named on a sent photo. Who that is comes from the stored message. */
    public function openTagged(Request $request, string $conversation): UiResponse|JsonResponse
    {
        return $this->inChat($conversation, function (OpenChatWrite $chat) use ($request): UiResponse {
            $viewer = $request->user();
            $index = $request->input('index');
            abort_unless(is_int($index) && $index >= 0, 422);
            $warning = null;
            $found = app(OpenChatFromMessage::class)->taggedPerson(
                $chat->panel, $viewer, $chat->conversation, $this->text($request, 'message'), $index,
                $this->within('chats', $viewer, $warning),
                static function (string $why) use (&$warning): void {
                    $warning = $why;
                },
            );

            return $this->opened($chat, $found, $warning);
        });
    }

    /**
     * A click on a group invite in a message. A member of the group is given the chat,
     * anybody else the token that the join window takes. An invite that leads nowhere is
     * refused as such: "gone" would say that the open chat was lost.
     */
    public function openInvite(Request $request, string $conversation): UiResponse|JsonResponse
    {
        return $this->inChat($conversation, function (OpenChatWrite $chat) use ($request): UiResponse|JsonResponse {
            $viewer = $request->user();
            $invites = app(OpenInviteLink::class);

            try {
                ['token' => $token, 'conversation' => $group, 'member' => $member] = $invites->handle(
                    $chat->panel, $viewer, $this->text($request, 'link'),
                    static fn () => $invites->countAttempt($viewer),
                    $invites->token(...),
                );
            } catch (HttpExceptionInterface $e) {
                if (! $chat->panel->hasGroupInvitations() || ! in_array($e->getStatusCode(), [404, 410], true)) {
                    throw $e;
                }

                return UiErrors::response(422, 'refused', message: (string) __($e->getStatusCode() === 410
                    ? 'wirechat::errors.invite_no_longer_active'
                    : 'wirechat::errors.action_unavailable'));
            }

            return UiResponse::make([
                'conversation' => $member ? $group->getKey() : null,
                'url' => $member ? $chat->panel->chatRouteIfRegistered($group->getKey()) : null,
                'inviteToken' => $member ? null : $token,
            ]);
        });
    }

    private function opened(OpenChatWrite $chat, ?Conversation $found, ?string $warning): UiResponse
    {
        $answer = UiResponse::make([
            'conversation' => $found?->getKey(),
            'url' => $found === null ? null : $chat->panel->chatRouteIfRegistered($found->getKey()),
        ]);

        return $this->warned($answer, $warning);
    }

    private function pinned(Written $written, string $done): UiResponse|JsonResponse
    {
        $answer = $this->written($written);

        return $answer instanceof UiResponse && $written->state === WriteState::Done
            ? $answer->event('refresh-chats')->toast((string) __($done), key: 'pin')
            : $answer;
    }

    /** @param  Collection<int, Message>  $messages  authorized already */
    private function withdrawn(OpenChatWrite $chat, Collection $messages, bool $everyone): UiResponse
    {
        $gone = collect();
        app(DeleteMessages::class)->withdraw(
            $chat->panel, $chat->conversation, $messages, $chat->viewer, $everyone,
            static function (Collection $removed) use (&$gone): void {
                $gone = $removed;
            },
        );

        $answer = UiResponse::make(['removed' => $gone->map(static fn (Message $message): mixed => $message->getKey())->values()->all()]);

        if ($gone->isNotEmpty()) {
            $answer->event('refresh-chats');
        }

        if ($gone->count() < $messages->count()) {
            return $answer->toast((string) __('wirechat::errors.action_incomplete'), type: ToastType::Error);
        }

        return $answer->toast((string) __($gone->count() > 1 ? 'wirechat::toasts.messages_deleted' : 'wirechat::toasts.message_deleted'));
    }
}
