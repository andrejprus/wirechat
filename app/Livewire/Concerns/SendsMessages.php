<?php

namespace Wirechat\Wirechat\Livewire\Concerns;

use Illuminate\Contracts\Cache\LockProvider;
use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Renderless;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Wirechat\Wirechat\Actions\Chats\MarkDraft;
use Wirechat\Wirechat\Actions\Messages\Composition;
use Wirechat\Wirechat\Actions\Messages\SplitMessage;
use Wirechat\Wirechat\Actions\Messages\StoreSend;
use Wirechat\Wirechat\Enums\MessageType;
use Wirechat\Wirechat\Exceptions\AlreadySent;
use Wirechat\Wirechat\Exceptions\MessageWriteCancelled;
use Wirechat\Wirechat\Facades\Wirechat;
use Wirechat\Wirechat\Livewire\Attributes\FlatInput;
use Wirechat\Wirechat\Models\Message;
use Wirechat\Wirechat\Models\MessageRequest;
use Wirechat\Wirechat\Models\Participant;
use Wirechat\Wirechat\Queries\SentDraft;
use Wirechat\Wirechat\Services\Posting;
use Wirechat\Wirechat\Support\Enums\ToastType;
use Wirechat\Wirechat\Support\MessageDelivery;
use Wirechat\Wirechat\Support\SendTokens;

/** Sending what is in the composer: text, attachments and the heart. */
trait SendsMessages
{
    /**
     * The browser's token for the send of the composer, kept with its draft. It
     * is stored with the message, so that a repeat stores nothing twice.
     */
    #[FlatInput]
    public $sendToken = null;

    /** The same for the heart, which is sent apart from the composer. */
    #[FlatInput]
    public $likeToken = null;

    /**
     * Stored sends whose files this request found gone from the composer.
     *
     * @var list<object>
     */
    protected array $deliveredSends = [];

    /**
     * Whether the send with this token stored this text, so that the browser does
     * not offer it again as a draft.
     */
    #[Renderless]
    public function wasDelivered(mixed $token, mixed $text): bool
    {
        return app(SentDraft::class)->delivered($this->authParticipant, $token, $text, fn (): bool => $this->canStillRead());
    }

    private function finishStoredSend(): bool
    {
        if (! $this->authParticipant || ! $this->canStillRead()) {
            return false;
        }

        if (! $this->leftWithSend() && ! $this->composerSend(array_merge($this->media, $this->files))[1]) {
            return false;
        }

        $this->showStoredSend();

        return true;
    }

    private function showStoredSend(): void
    {
        $this->reloadLoadedWindow();
        $this->finishSend();
    }

    /**
     * The token this send of the composer is stored under, and whether what the
     * composer holds is stored already. Without a token from the browser the
     * attempt and its content name the send.
     *
     * @param  array<mixed>  $uploads
     * @return array{0: string, 1: bool}
     */
    private function composerSend(array $uploads): array
    {
        return SendTokens::resolve(
            $this->authParticipant,
            SendTokens::clean($this->sendToken) ?? hash('sha256', $this->sendRetryKey($uploads)),
            $this->composerText(),
            $this->temporaryNames($uploads),
            $this->replyMessage?->getKey(),
            $this->quoteKey(),
        );
    }

    private function composerText(): string
    {
        return is_string($this->body) ? $this->body : '';
    }

    /**
     * @param  array<mixed>  $uploads
     * @return list<string>
     */
    private function temporaryNames(array $uploads): array
    {
        return array_values(array_map(
            static fn (TemporaryUploadedFile $upload): string => $upload->getFilename(),
            array_filter($uploads, static fn ($upload): bool => $upload instanceof TemporaryUploadedFile),
        ));
    }

    /** Whether files that are gone left with a send that held all the composer still holds. */
    private function leftWithSend(): bool
    {
        foreach ($this->deliveredSends as $send) {
            if (SendTokens::covers($send, $this->composerText(), $this->temporaryNames(array_merge($this->media, $this->files)), $this->replyMessage?->getKey(), $this->quoteKey())) {
                return true;
            }
        }

        return false;
    }

    /** Before a render: a composer whose files were sent does not keep their caption. */
    protected function settleDeliveredSend(): void
    {
        if ($this->leftWithSend()) {
            $this->resetSentDraft();
        }

        $this->deliveredSends = [];
    }

    /** Whether the composer of this chat holds unsent text. */
    #[Renderless]
    public function markDraft(mixed $drafted): void
    {
        app(MarkDraft::class)->handle($this->panel(), $this->authParticipant, $drafted);
    }

    /**
     * Whether a text left behind while it was being sent did arrive, so that the
     * browser does not offer it again as a draft. Looks only at the viewer's own
     * messages in this chat since the send began.
     */
    #[Renderless]
    public function wasSent(mixed $text, mixed $seconds): bool
    {
        return app(SentDraft::class)->sent($this->conversation, $this->authParticipant, $text, $seconds, fn (): bool => $this->canStillRead());
    }

    /**
     * Whether sending the composer again cannot post it twice. Asked before a
     * send that got no answer is repeated. Every send is stored with a token, so
     * only one whose files already left with it has nothing left to repeat.
     */
    public function canSendAgain(mixed $text, mixed $seconds): bool
    {
        $allowed = app(SentDraft::class)->mayRepeat($this->authParticipant, $text, $seconds, fn (): bool => $this->canStillRead());

        // The one case that renders: the composer empties.
        if ($allowed && $this->deliveredSends !== [] && $this->finishStoredSend()) {
            return false;
        }

        $this->skipRender();

        return $allowed;
    }

    /**
     * Send a message  */
    public function sendMessage()
    {
        // Before anything could refuse it: what is stored already was accepted.
        if ($this->finishStoredSend()) {
            return;
        }

        $this->authorizeSend();

        if ($this->uploadFailed) {
            return;
        }

        // The upload buttons are only hidden in the browser, so check the panel here too.
        abort_if($this->media !== [] && ! $this->panel()->hasMediaUploads(), 403);
        abort_if($this->files !== [] && ! $this->panel()->hasFileAttachments(), 403);

        $attachments = array_merge($this->media, $this->files);

        return $this->sendWithRetryProtection(
            $this->sendRetryKey($attachments),
            fn (?\Closure $remember = null) => $this->sendNewMessage($attachments, $remember),
            fn () => $this->showStoredSend(),
        );
    }

    private function authorizeSend(): void
    {
        $this->authParticipant = app(Posting::class)->authorizeSend(
            $this->panel(), $this->auth, $this->conversation, $this->authParticipant, $this->receiver, $this->replyMessage,
            fn (): bool => $this->canSendMessage(),
            fn (Participant $participant): bool => $this->canPostMessages($participant),
        );
    }

    /**
     * @param  \Closure(?\Closure=): mixed  $send  stores and delivers, calling its argument once committed
     * @param  \Closure(): mixed  $alreadySent
     */
    private function sendWithRetryProtection(string $key, \Closure $send, \Closure $alreadySent): mixed
    {
        // A caller-owned transaction can outlive this request's cache lock.
        if (Wirechat::messageModel()->getConnection()->transactionLevel() > 0) {
            return $send();
        }

        $cache = rescue(static fn () => Cache::store(), report: false);
        $store = $cache?->getStore();

        if (! $store instanceof LockProvider) {
            return $send();
        }

        try {
            $lock = $store->lock($key.':lock', 120);
            $lock->block(10);
        } catch (LockTimeoutException) {
            abort(429, __('wirechat::chat.messages.rate_limit'));
        } catch (\Throwable) {
            return $send();
        }

        try {
            if (rescue(static fn () => $cache->get($key) === true, false, report: false)) {
                return $alreadySent();
            }

            return $send(static fn () => rescue(
                static fn () => $cache->put($key, true, 600),
                report: false
            ));
        } finally {
            rescue(static fn () => $lock->release(), report: false);
        }
    }

    private function sendNewMessage(array $attachments, ?\Closure $rememberSend = null)
    {
        $this->rateLimit();

        $splitting = app(SplitMessage::class);
        $maxLength = $splitting->maxLength($this->panel());

        if ($attachments === []) {
            $this->validateOnly('body', ['body' => "required|string|max:$maxLength"], $splitting->validationMessages($this->panel()));
        } else {
            $panel = $this->panel();
            $maxUploads = $panel->getMaxUploads();

            try {
                if ($maxUploads !== null && count($attachments) > $maxUploads) {
                    $field = $this->files === [] ? 'media' : 'files';
                    throw ValidationException::withMessages([$field => __('wirechat::validation.max.array', [
                        'attribute' => __("wirechat::chat.inputs.{$field}.label"),
                        'max' => $maxUploads,
                    ])]);
                }

                $editErrors = $this->getErrorBag()->get('editBody');
                $this->validate([
                    'body' => "nullable|string|max:$maxLength",
                    'files.*' => ['file', 'max:'.$panel->getFileMaxUploadSize(), 'mimes:'.implode(',', $panel->getFileMimes())],
                    'media.*' => ['file', 'max:'.$panel->getMediaUploadMaxSize(), 'mimes:'.implode(',', $panel->getMediaUploadMimes())],
                ], $this->attachmentValidationMessages($maxLength));
                foreach ($editErrors as $error) {
                    $this->addError('editBody', $error);
                }
            } catch (ValidationException $exception) {
                // Ignored by Laravel unless the application stops ignoring ValidationException.
                report($exception);

                foreach ($exception->errors() as $field => $messages) {
                    $this->addError($field, $messages[0]);
                }

                // Not the exception's message: that appends an English count of the other errors.
                return $this->dispatch('wirechat-toast', type: ToastType::Warning->value, message: $exception->validator->errors()->first());
            }
        }

        $texts = filled($this->body) ? $splitting->handle($this->panel(), $this->conversation, (string) $this->body, $this->mentionIds) : [];

        if ($texts === null) {
            $this->addError('body', $splitting->tooLong($this->panel()));

            return $this->dispatch('wirechat-toast', type: ToastType::Warning->value, message: $splitting->tooLong($this->panel()));
        }

        // Each further message of a long text counts against the rate limit too.
        for ($part = 1; $part < count($texts); $part++) {
            $this->rateLimit();
        }

        // Claimed before any file is stored. A multi-file send creates several messages.
        $count = count($attachments) + count($texts);
        $request = $this->conversation->pendingRequestLimiting($this->auth, $this->panel());

        if ($request && ! $this->reservePendingSlots($request, $count)) {
            return;
        }

        try {
            $this->persistSend($attachments, $rememberSend, texts: $texts, claim: [
                'token' => $this->composerSend($attachments)[0],
                'text' => $this->composerText(),
                'uploads' => $this->temporaryNames($attachments),
                'reply' => $this->replyMessage?->getKey(),
                'quote' => $this->quoteKey(),
            ]);
        } catch (AlreadySent) {
            // Stored meanwhile by the request that this one repeats.
            $request?->releasePendingMessages($count);
            $this->showStoredSend();

            return;
        } catch (\Throwable $failure) {
            $this->handleSendFailure($failure, $request, $count);

            return;
        }

        $this->finishSend();
    }

    private function handleSendFailure(\Throwable $failure, ?MessageRequest $request, int $count): void
    {
        $request?->releasePendingMessages($count);

        if (! $failure instanceof MessageWriteCancelled) {
            throw $failure;
        }

        $this->notifyIncompleteAction();
    }

    /**
     * The package's own translations: the application need not have any for these rules.
     *
     * @return array<string, string>
     */
    private function attachmentValidationMessages(int $maxLength): array
    {
        $messages = [
            'body.max' => __('wirechat::validation.max.string', ['attribute' => __('wirechat::chat.accessibility.message'), 'max' => $maxLength]),
            ...app(SplitMessage::class)->validationMessages($this->panel()),
        ];

        foreach (['files' => 'upload_file', 'media' => 'upload_media'] as $field => $label) {
            $attribute = ['attribute' => __("wirechat::chat.actions.$label.label")];

            $messages["$field.max"] = __('wirechat::validation.max.array', $attribute);
            $messages["$field.*.max"] = __('wirechat::validation.max.file', $attribute);
            $messages["$field.*.mimes"] = __('wirechat::validation.mimes', $attribute);
        }

        return $messages;
    }

    private function reservePendingSlots(MessageRequest $request, int $count): bool
    {
        $refusal = app(Posting::class)->reservePending($this->panel(), $this->conversation, $request, $count);

        if ($refusal === null) {
            return true;
        }

        $this->dispatch('wirechat-toast', type: ToastType::Warning->value, message: $refusal);

        return false;
    }

    private function finishSend(): void
    {
        $this->resetSentDraft();
        $this->unreadBelow = 0;
        $this->refreshConversationList(rowsOnly: true);
        $this->dispatch('scroll-bottom');
    }

    /** @param array<mixed> $keep Selections made after restoring an in-flight send. */
    private function resetSentDraft(array $keep = []): void
    {
        $this->sendAttempt = (string) Str::uuid();
        $this->sendToken = null;
        $this->reset('body', 'mentionIds');
        $this->resetErrorBag('body');
        foreach (['media', 'files'] as $field) {
            $this->{$field} = array_values(array_filter(
                $this->{$field},
                static fn ($index) => ($keep[$field][$index] ?? null) === true,
                ARRAY_FILTER_USE_KEY
            ));
            if ($this->{$field} === []) {
                $this->resetErrorBag([$field, $field.'.*']);
            }
        }
        $this->prunePhotoTags();
        if (($keep['reply'] ?? null) !== true) {
            $this->removeReply();
        }
    }

    /** @param array<mixed> $uploads */
    private function sendRetryKey(array $uploads): string
    {
        $uploadNames = array_map(
            fn ($upload) => $upload instanceof TemporaryUploadedFile ? $upload->getFilename() : null,
            $uploads
        );
        // The same files in another order are still the same send.
        sort($uploadNames);
        $held = [
            $this->sendAttempt ?? $this->getId(),
            $this->conversation->getKey(),
            $this->authParticipant->getKey(),
            $this->replyMessage?->getKey(),
            $this->quoteKey(),
            $this->body,
            $uploadNames,
        ];

        // Under another name the same content is another send. Without one the
        // key stays as it is: composerSend() makes the token of it.
        $token = SendTokens::clean($this->sendToken);

        if ($token !== null) {
            $held[] = $token;
        }

        return 'wirechat:send-retry:'.hash('sha256', serialize($held));
    }

    /**
     * @param  array<TemporaryUploadedFile>  $uploads
     * @param  array{kind: string, duration: ?int, mime: string, extension: string, name: string}|null  $recorded  for a recording, which is sent without the draft
     * @param  list<string>  $texts  the messages the draft makes, none for a recording
     * @param  array{token: string, text?: string, uploads?: list<string>, reply?: mixed, quote?: ?string}|null  $claim  stored with them; throws AlreadySent
     */
    private function persistSend(array $uploads, ?\Closure $rememberSend, ?array $recorded = null, array $texts = [], ?array $claim = null): void
    {
        app(StoreSend::class)->handle(
            $this->panel(), $this->auth, $this->conversation, $this->authParticipant, $this->composition(), $uploads, $texts, $claim, $recorded, $rememberSend,
            announce: fn (Message $message) => $this->dispatchMessageCreatedEvent($message),
            stored: fn (array $messages) => $this->pushMessages($messages),
        );
    }

    private function composition(): Composition
    {
        return new Composition(
            body: $this->body,
            media: $this->media,
            files: $this->files,
            reply: $this->replyMessage,
            quote: $this->activeQuote(),
            mentionIds: $this->mentionIds,
            photoTags: $this->photoTags,
        );
    }

    /** Send Like as  message */
    public function sendLike()
    {
        abort_unless($this->panel()->hasHeart(), 403);
        abort_unless($this->authParticipant !== null, 403, __('wirechat::chat.message_request.messages.accept_required'));

        $token = SendTokens::clean($this->likeToken);
        $this->likeToken = null;

        if ($token !== null && $this->canStillRead() && SendTokens::has($this->authParticipant, $token)) {
            $this->showStoredLike();

            return;
        }

        if ($this->conversation->isPrivate() && $this->receiver instanceof Model) {
            abort_unless($this->canSendMessage(), 403, __('wirechat::errors.cannot_message_user'));
        }

        $this->authParticipant = $this->resolvePostingParticipant();

        // rate limit
        $this->rateLimit();

        $request = $this->conversation->pendingRequestLimiting($this->auth, $this->panel());

        if ($request && ! $this->reservePendingSlots($request, 1)) {
            return;
        }

        $messageModel = Wirechat::messageModelClass();
        $connection = (new $messageModel)->getConnection();

        try {
            $message = $connection->transaction(function () use ($messageModel, $token) {
                if ($token !== null) {
                    SendTokens::claim($this->authParticipant, $token);
                }

                $message = $messageModel::create([
                    'conversation_id' => $this->conversation->id,
                    'participant_id' => $this->authParticipant->getKey(),
                    'body' => '❤️',
                    'type' => MessageType::TEXT,
                ]);

                if (! $message->exists) {
                    throw new MessageWriteCancelled;
                }

                // update the conversation model - for sorting in chatlist
                $this->conversation->updated_at = now();
                $this->conversation->save();

                return $message;
            });
        } catch (AlreadySent) {
            $request?->releasePendingMessages(1);
            $this->showStoredLike();

            return;
        } catch (\Throwable $failure) {
            $this->handleSendFailure($failure, $request, 1);

            return;
        }

        // push the message
        $this->pushMessages([$message]);

        // dispatch event 'refresh ' to chatlist
        $this->refreshConversationList(rowsOnly: true);

        // scroll to bottom
        $this->dispatch('scroll-bottom');

        MessageDelivery::afterCommit($message, fn () => $this->dispatchMessageCreatedEvent($message));
    }

    private function showStoredLike(): void
    {
        $this->reloadLoadedWindow();
        $this->refreshConversationList(rowsOnly: true);
        $this->dispatch('scroll-bottom');
    }
}
