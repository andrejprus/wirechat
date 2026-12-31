<?php

namespace Wirechat\Wirechat\Actions\Messages;

use Closure;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\ValidationException;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Wirechat\Wirechat\Exceptions\AlreadySent;
use Wirechat\Wirechat\Exceptions\MessageWriteCancelled;
use Wirechat\Wirechat\Models\Conversation;
use Wirechat\Wirechat\Models\Message;
use Wirechat\Wirechat\Panel;
use Wirechat\Wirechat\Services\Posting;
use Wirechat\Wirechat\Support\SendRetry;
use Wirechat\Wirechat\Support\SendTokens;

/**
 * Sends what the composer holds: the text, cut into several messages when it is
 * long, and the files. Posting::authorizeSend() comes before handle(), and before
 * that the caller's checks that the viewer may view the chat and that no PIN
 * closes it.
 */
class SendMessage
{
    /** Whether exactly this is stored already: it was accepted, whatever would refuse it now. */
    public function isStored(Composition $composition, Conversation $conversation, Model $participant): bool
    {
        return $this->token($composition, $conversation, $participant)[1];
    }

    /**
     * Whether a stored send, as SendTokens reads it, holds everything the composer holds now.
     */
    public function holds(object $send, Composition $composition): bool
    {
        return SendTokens::covers(
            $send, $composition->text(), $composition->uploadNames(), $composition->reply?->getKey(),
            app(ChooseReply::class)->key($composition->quote),
        );
    }

    /**
     * What a refused text says where the send itself passes no words for it.
     *
     * @return array<string, string>
     */
    public function textValidationMessages(): array
    {
        $attribute = ['attribute' => __('wirechat::chat.inputs.message.label')];

        return [
            'body.required' => __('wirechat::validation.required', $attribute),
            'body.max' => __('wirechat::validation.max.string', $attribute),
        ];
    }

    /**
     * @param  Model|Authenticatable  $account  the sender
     * @param  Model  $participant  theirs, as authorizeSend() read it
     * @param  Closure(): void  $limit  counts one message against the account's minute
     * @param  Closure(?string, array<string, mixed>, array<string, string>): mixed  $validate  checks the composer by these rules and messages, the named field alone when one is named
     * @param  Closure(Message): void  $announce  tells the others of a new message
     * @param  Closure(list<Message>): void  $stored  shows the messages to their sender
     */
    public function handle(
        Panel $panel,
        Model|Authenticatable $account,
        Conversation $conversation,
        Model $participant,
        Composition $composition,
        Closure $limit,
        Closure $validate,
        Closure $announce,
        Closure $stored,
    ): Written {
        // The upload buttons are only hidden in the browser, so check the panel here too.
        abort_if($composition->media !== [] && ! $panel->hasMediaUploads(), 403);
        abort_if($composition->files !== [] && ! $panel->hasFileAttachments(), 403);

        return app(SendRetry::class)->protect(
            $this->retryKey($composition, $conversation, $participant),
            fn (?Closure $remember = null): Written => $this->send(
                $panel, $account, $conversation, $participant, $composition, $limit, $validate, $announce, $stored, $remember,
            ),
            static fn (): Written => Written::repeated(),
        );
    }

    private function send(
        Panel $panel,
        Model|Authenticatable $account,
        Conversation $conversation,
        Model $participant,
        Composition $composition,
        Closure $limit,
        Closure $validate,
        Closure $announce,
        Closure $stored,
        ?Closure $remember,
    ): Written {
        $limit();

        $splitting = app(SplitMessage::class);
        $maxLength = $splitting->maxLength($panel);
        $attachments = $composition->attachments();

        if ($attachments === []) {
            $validate('body', ['body' => "required|string|max:$maxLength"], $splitting->validationMessages($panel));
        } else {
            $maxUploads = $panel->getMaxUploads();

            try {
                if ($maxUploads !== null && count($attachments) > $maxUploads) {
                    $field = $composition->files === [] ? 'media' : 'files';
                    throw ValidationException::withMessages([$field => __('wirechat::validation.max.array', [
                        'attribute' => __("wirechat::chat.inputs.{$field}.label"),
                        'max' => $maxUploads,
                    ])]);
                }

                $validate(null, [
                    'body' => "nullable|string|max:$maxLength",
                    'files.*' => ['file', 'max:'.$panel->getFileMaxUploadSize(), 'mimes:'.implode(',', $panel->getFileMimes())],
                    'media.*' => ['file', 'max:'.$panel->getMediaUploadMaxSize(), 'mimes:'.implode(',', $panel->getMediaUploadMimes())],
                ], $this->attachmentValidationMessages($panel, $maxLength));
            } catch (ValidationException $exception) {
                // Ignored by Laravel unless the application stops ignoring ValidationException.
                report($exception);

                return Written::invalid($exception);
            }
        }

        $texts = filled($composition->body)
            ? $splitting->handle($panel, $conversation, (string) $composition->body, $composition->mentionIds)
            : [];

        if ($texts === null) {
            return Written::invalid(ValidationException::withMessages(['body' => $splitting->tooLong($panel)]));
        }

        // Each further message of a long text counts against the rate limit too.
        for ($part = 1; $part < count($texts); $part++) {
            $limit();
        }

        // Claimed before any file is stored. A multi-file send creates several messages.
        $count = count($attachments) + count($texts);
        $request = $conversation->pendingRequestLimiting($account, $panel);

        if ($request && ($refusal = app(Posting::class)->reservePending($panel, $conversation, $request, $count)) !== null) {
            return Written::full($refusal);
        }

        try {
            app(StoreSend::class)->handle(
                $panel, $account, $conversation, $participant, $composition, $attachments, $texts,
                claim: [
                    'token' => $this->token($composition, $conversation, $participant)[0],
                    'text' => $composition->text(),
                    'uploads' => $composition->uploadNames(),
                    'reply' => $composition->reply?->getKey(),
                    'quote' => app(ChooseReply::class)->key($composition->quote),
                ],
                recorded: null,
                remember: $remember,
                announce: $announce,
                stored: $stored,
            );
        } catch (AlreadySent) {
            // Stored meanwhile by the request that this one repeats.
            $request?->releasePendingMessages($count);

            return Written::repeated();
        } catch (MessageWriteCancelled) {
            $request?->releasePendingMessages($count);

            return Written::incomplete();
        } catch (\Throwable $failure) {
            $request?->releasePendingMessages($count);

            throw $failure;
        }

        return Written::done();
    }

    /**
     * The token this send is stored under, and whether what the composer holds is
     * stored already. Without a token from the browser the attempt and its content
     * name the send.
     *
     * @return array{0: string, 1: bool}
     */
    private function token(Composition $composition, Conversation $conversation, Model $participant): array
    {
        return SendTokens::resolve(
            $participant,
            SendTokens::clean($composition->token) ?? hash('sha256', $this->retryKey($composition, $conversation, $participant)),
            $composition->text(),
            $composition->uploadNames(),
            $composition->reply?->getKey(),
            app(ChooseReply::class)->key($composition->quote),
        );
    }

    private function retryKey(Composition $composition, Conversation $conversation, Model $participant): string
    {
        $uploadNames = array_map(
            static fn ($upload) => $upload instanceof TemporaryUploadedFile ? $upload->getFilename() : null,
            $composition->attachments()
        );
        // The same files in another order are still the same send.
        sort($uploadNames);
        $held = [
            $composition->attempt,
            $conversation->getKey(),
            $participant->getKey(),
            $composition->reply?->getKey(),
            app(ChooseReply::class)->key($composition->quote),
            $composition->body,
            $uploadNames,
        ];

        // Under another name the same content is another send. Without one the
        // key stays as it is: token() makes the token of it.
        $token = SendTokens::clean($composition->token);

        if ($token !== null) {
            $held[] = $token;
        }

        return 'wirechat:send-retry:'.hash('sha256', serialize($held));
    }

    /**
     * The package's own translations: the application need not have any for these rules.
     *
     * @return array<string, string>
     */
    private function attachmentValidationMessages(Panel $panel, int $maxLength): array
    {
        $messages = [
            'body.max' => __('wirechat::validation.max.string', ['attribute' => __('wirechat::chat.accessibility.message'), 'max' => $maxLength]),
            ...app(SplitMessage::class)->validationMessages($panel),
        ];

        foreach (['files' => 'upload_file', 'media' => 'upload_media'] as $field => $label) {
            $attribute = ['attribute' => __("wirechat::chat.actions.$label.label")];

            $messages["$field.max"] = __('wirechat::validation.max.array', $attribute);
            $messages["$field.*.max"] = __('wirechat::validation.max.file', $attribute);
            $messages["$field.*.mimes"] = __('wirechat::validation.mimes', $attribute);
        }

        return $messages;
    }
}
