<?php

namespace Wirechat\Wirechat\Http\Controllers\Ui;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Wirechat\Wirechat\Actions\Messages\ChooseReply;
use Wirechat\Wirechat\Actions\Messages\Composition;
use Wirechat\Wirechat\Actions\Messages\SendLike;
use Wirechat\Wirechat\Actions\Messages\SendMessage;
use Wirechat\Wirechat\Actions\Messages\SendRecording;
use Wirechat\Wirechat\Actions\Messages\Written;
use Wirechat\Wirechat\Http\Controllers\Ui\Concerns\ReadsWriteInput;
use Wirechat\Wirechat\Http\Controllers\Ui\Concerns\WritesToOpenChat;
use Wirechat\Wirechat\Models\Message;
use Wirechat\Wirechat\Models\Participant;
use Wirechat\Wirechat\Queries\SentDraft;
use Wirechat\Wirechat\Services\Posting;
use Wirechat\Wirechat\Support\SendTokens;
use Wirechat\Wirechat\Support\TemporaryUploads;
use Wirechat\Wirechat\Ui\State\OpenChatWrite;
use Wirechat\Wirechat\Ui\UiErrors;
use Wirechat\Wirechat\Ui\UiResponse;
use Wirechat\Wirechat\Ui\UploadReference;

/**
 * What the Vue composer sends: its text and files, the heart and a recording.
 * Each carries a token made in the browser, kept until the answer arrives, so
 * that a repeat stores nothing twice.
 */
class SendController
{
    use ReadsWriteInput;
    use WritesToOpenChat;

    public function store(Request $request, string $conversation): UiResponse|JsonResponse
    {
        return $this->inChat($conversation, function (OpenChatWrite $chat) use ($request): UiResponse|JsonResponse {
            $action = app(SendMessage::class);
            $token = $this->sendToken($request);
            $body = $request->input('body');
            abort_unless($body === null || is_string($body), 422);
            $mentions = $request->input('mentions', []);
            abort_unless(is_array($mentions), 422);

            [$reply, $replyToken, $quote, $quoted] = $this->reply($chat, $request);
            $picked = ['media' => $this->picked($chat, $request, 'media'), 'files' => $this->picked($chat, $request, 'files')];
            $tags = $this->photoTags($request, $picked['media']);
            $held = [];
            $gone = [];

            foreach ($picked as $field => $uploads) {
                $held[$field] = [];
                $there = TemporaryUploads::available(array_map(
                    static fn (array $upload): ?TemporaryUploadedFile => $upload['expired'] ? null : $upload['file'],
                    $uploads,
                ));

                foreach ($uploads as $index => $upload) {
                    $held[$field][] = $upload['file'];

                    if (! isset($there[$index])) {
                        $gone[$upload['file']->getFilename()] = $field;
                    }
                }
            }

            $composition = static fn (array $media, array $files): Composition => new Composition(
                body: $body,
                media: $media,
                files: $files,
                reply: $reply,
                quote: $quote,
                mentionIds: $mentions,
                photoTags: $tags,
                token: $token,
                attempt: SendTokens::clean($request->input('attempt')) ?? $token,
            );
            $lost = $gone;

            // As the Livewire composer: a file that left with a stored send counts as sent, not lost.
            if ($gone !== [] && $chat->participant !== null) {
                $names = array_keys($gone);
                ['uploads' => $sent, 'sends' => $sends] = SendTokens::withUploads($chat->participant, $names);
                $lost = array_diff_key($gone, array_flip($sent));
                $held = array_map(static fn (array $files): array => array_values(array_filter(
                    $files,
                    static fn (TemporaryUploadedFile $file): bool => ! isset($gone[$file->getFilename()]),
                )), $held);

                foreach ($sends as $send) {
                    if ($action->holds($send, $composition($held['media'], $held['files']))) {
                        return $this->written(Written::repeated());
                    }
                }
            }

            $composed = $composition($held['media'], $held['files']);

            // Before anything could refuse it: what is stored already was accepted.
            if ($chat->participant !== null && $action->isStored($composed, $chat->conversation, $chat->participant)) {
                return $this->written(Written::repeated());
            }

            $participant = $this->authorize($chat, $reply, $replyToken, $quoted);

            if ($lost !== []) {
                $message = (string) __('wirechat::chat.labels.upload_failed');

                return UiErrors::response(422, 'invalid', errors: array_fill_keys(array_values($lost), [$message]), message: $message);
            }

            $stored = [];
            $written = $action->handle(
                $chat->panel, $chat->viewer, $chat->conversation, $participant, $composed,
                limit: $chat->limit(...),
                validate: static function (?string $field, array $rules, array $messages) use ($action, $composed): void {
                    Validator::make(
                        ['body' => $composed->body, 'media' => $composed->media, 'files' => $composed->files],
                        $field === null ? $rules : [$field => $rules[$field]],
                        [...$action->textValidationMessages(), ...$messages],
                    )->validate();
                },
                announce: $chat->announcer($participant),
                stored: static function (array $messages) use (&$stored): void {
                    $stored = array_map(static fn (Message $message): mixed => $message->getKey(), $messages);
                },
            );

            return $this->shown($this->written($written, ['messages' => $stored]));
        });
    }

    public function heart(Request $request, string $conversation): UiResponse|JsonResponse
    {
        return $this->inChat($conversation, function (OpenChatWrite $chat) use ($request): UiResponse|JsonResponse {
            $like = app(SendLike::class);
            $like->mustBeOffered($chat->panel, $chat->participant);
            $token = $this->sendToken($request);

            if ($chat->participant !== null && $like->isStored($chat->participant, $token, static fn (): bool => true)) {
                return $this->written(Written::repeated());
            }

            $participant = $like->authorize($chat->viewer, $chat->conversation, $chat->receiver, $chat->peerAccepts(...), $chat->mayPost(...));
            $stored = [];
            $written = $like->handle(
                $chat->panel, $chat->viewer, $chat->conversation, $participant, $token,
                limit: $chat->limit(...),
                announce: $chat->announcer($participant),
                stored: static function (Message $message) use (&$stored): void {
                    $stored = [$message->getKey()];
                },
            );

            return $this->shown($this->written($written, ['messages' => $stored]));
        });
    }

    public function recording(Request $request, string $conversation): UiResponse|JsonResponse
    {
        return $this->inChat($conversation, function (OpenChatWrite $chat) use ($request): UiResponse|JsonResponse {
            $action = app(SendRecording::class);
            $kind = $request->input('kind');
            abort_unless($kind === 'voice' || $kind === 'video_message', 422);
            $token = $this->sendToken($request);

            // Before anything could refuse it: what is stored already was accepted.
            if ($action->isStored($chat->participant, $token, static fn (): bool => true)) {
                return $this->written(Written::repeated());
            }

            [$reply, $replyToken, $quote, $quoted] = $this->reply($chat, $request);
            $participant = $this->authorize($chat, $reply, $replyToken, $quoted);
            $upload = $request->input('upload') === null ? null
                : UploadReference::open($request->input('upload'), 'recording', $chat->panel, $chat->viewer);
            $stored = [];
            $written = $action->handle(
                $chat->panel, $chat->viewer, $chat->conversation, $chat->receiver, $participant,
                $kind, $request->input('duration'), $token,
                $upload === null || $upload['expired'] ? null : $upload['file'],
                new Composition(reply: $reply, quote: $quote),
                limit: $chat->limit(...),
                announce: $chat->announcer($participant),
                stored: static function (array $messages) use (&$stored): void {
                    $stored = array_map(static fn (Message $message): mixed => $message->getKey(), $messages);
                },
            );

            return $this->shown($this->written($written, ['messages' => $stored]));
        });
    }

    /**
     * Whether a text that was left behind while being sent arrived, so that it is not
     * offered again as a draft: by its token, or without one by when it was sent.
     * It writes nothing. A send that got no answer needs no question: repeat it.
     */
    public function delivered(Request $request, string $conversation): UiResponse|JsonResponse
    {
        return $this->inChat($conversation, function (OpenChatWrite $chat) use ($request): UiResponse {
            $drafts = app(SentDraft::class);
            $mayRead = static fn (): bool => true;
            $token = $request->input('token');
            $text = $request->input('text');

            return UiResponse::make(['delivered' => $token !== null
                ? $drafts->delivered($chat->participant, $token, $text, $mayRead)
                : $drafts->sent($chat->conversation, $chat->participant, $text, $request->input('seconds'), $mayRead)]);
        });
    }

    /**
     * The message the composer answers, as the browser names it: nothing is judged
     * yet, and one that was deleted since is answered by nothing, as in the Livewire chat.
     *
     * @return array{?Message, ?string, array{id: int, text: string, offset: int}|null, bool}
     *                                                                                        the message, its token, the quoted part and whether one was asked for
     */
    private function reply(OpenChatWrite $chat, Request $request): array
    {
        $token = $this->optionalText($request, 'reply');
        $quote = $request->input('quote');
        $reply = $token === null ? null : app(ChooseReply::class)->find($chat->conversation, $token);

        return [
            $reply,
            $token,
            $reply === null ? null : app(ChooseReply::class)->quote($reply, $quote, $request->input('offset')),
            $reply !== null && $quote !== null,
        ];
    }

    /** The guards of a send, then those of choosing the reply and its quote. */
    private function authorize(OpenChatWrite $chat, ?Message $reply, ?string $replyToken, bool $quoted): Participant
    {
        $participant = app(Posting::class)->authorizeSend(
            $chat->panel, $chat->viewer, $chat->conversation, $chat->participant, $chat->receiver, $reply,
            $chat->peerAccepts(...), $chat->mayPost(...),
        );

        if ($reply !== null) {
            app(ChooseReply::class)->handle($chat->panel, $chat->viewer, $chat->conversation, $participant, (string) $replyToken);
        }

        if ($quoted) {
            app(ChooseReply::class)->mustOfferQuotes($chat->panel);
        }

        return $participant;
    }

    /**
     * The files of one field, each as the reference of its upload names it.
     *
     * @return list<array{file: TemporaryUploadedFile, expired: bool}>
     */
    private function picked(OpenChatWrite $chat, Request $request, string $field): array
    {
        $references = $request->input($field, []);
        abort_unless(is_array($references) && array_is_list($references) && count($references) <= 100, 422);

        $picked = array_map(
            static fn (mixed $reference): array => UploadReference::open($reference, $field, $chat->panel, $chat->viewer),
            $references,
        );
        // The same file twice would be stored twice.
        abort_unless(count(array_unique(array_map(static fn (array $upload): string => $upload['file']->getFilename(), $picked))) === count($picked), 422);

        return $picked;
    }

    /**
     * Who is named on which photo: `tags` holds participant ids under the place of
     * the photo among `media`. The send checks each against the chat.
     *
     * @param  list<array{file: TemporaryUploadedFile, expired: bool}>  $media
     * @return array<string, list<int>>
     */
    private function photoTags(Request $request, array $media): array
    {
        $tags = $request->input('tags', []);
        abort_unless(is_array($tags), 422);
        $named = [];

        foreach ($tags as $place => $ids) {
            abort_unless(isset($media[$place]) && is_array($ids), 422);
            $named[$media[$place]['file']->getFilename()] = array_values(array_filter($ids, is_int(...)));
        }

        return $named;
    }

    /** The chat list shows the new message, also the one that is a component. */
    private function shown(UiResponse|JsonResponse $answer): UiResponse|JsonResponse
    {
        return $answer instanceof UiResponse ? $answer->event('refresh-chats') : $answer;
    }
}
