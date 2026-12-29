<?php

namespace Wirechat\Wirechat\Livewire\Concerns;

use Illuminate\Contracts\Cache\LockProvider;
use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Renderless;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use RuntimeException;
use Wirechat\Wirechat\Enums\MessageType;
use Wirechat\Wirechat\Exceptions\AlreadySent;
use Wirechat\Wirechat\Exceptions\MessageWriteCancelled;
use Wirechat\Wirechat\Facades\Wirechat;
use Wirechat\Wirechat\Jobs\OptimizeVideo;
use Wirechat\Wirechat\Livewire\Attributes\FlatInput;
use Wirechat\Wirechat\Models\Attachment;
use Wirechat\Wirechat\Models\Message;
use Wirechat\Wirechat\Models\MessageRequest;
use Wirechat\Wirechat\Support\Access;
use Wirechat\Wirechat\Support\AttachmentMeta;
use Wirechat\Wirechat\Support\Enums\ToastType;
use Wirechat\Wirechat\Support\MediaOptimizer;
use Wirechat\Wirechat\Support\MessageDelivery;
use Wirechat\Wirechat\Support\MessageSignatures;
use Wirechat\Wirechat\Support\SendTokens;
use Wirechat\Wirechat\Support\StorageRoom;
use Wirechat\Wirechat\Support\VideoMetadata;

/** Sending what is in the composer: text, attachments and the heart. */
trait SendsMessages
{
    use SplitsMessages;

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
        $token = SendTokens::clean($token);

        return $token !== null && is_string($text) && $this->authParticipant && $this->canStillRead()
            && SendTokens::delivered($this->authParticipant, $token, $text);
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

    /**
     * Notes that this member has unsent text here, never what it says: the text
     * stays in the browser. Such a chat is not archived for being inactive.
     */
    #[Renderless]
    public function markDraft(mixed $drafted): void
    {
        if (! is_bool($drafted) || ! $this->authParticipant || ! $this->panel()->hasChatArchive()) {
            return;
        }

        // Past the model: a draft is no change that others have to hear of.
        Wirechat::participantModelClass()::query()->whereKey($this->authParticipant->getKey())
            ->toBase()->update(['drafted_at' => $drafted ? now() : null]);
    }

    /**
     * Whether a text left behind while it was being sent did arrive, so that the
     * browser does not offer it again as a draft. Looks only at the viewer's own
     * messages in this chat since the send began.
     */
    #[Renderless]
    public function wasSent(mixed $text, mixed $seconds): bool
    {
        if (! is_string($text) || ! is_int($seconds) || $seconds < 0 || ! $this->authParticipant || ! $this->canStillRead()) {
            return false;
        }

        // Bodies may be encrypted, so they are compared after reading.
        return $this->conversation->messages()
            ->where('participant_id', $this->authParticipant->getKey())
            ->where('created_at', '>=', now()->subSeconds(min($seconds, 31_536_000) + 60))
            ->latest('id')->limit(20)->get()
            ->contains(fn (Message $message): bool => trim((string) $message->body) === trim($text) || $this->isFirstPartOf($message, $text));
    }

    /**
     * Whether sending the composer again cannot post it twice. Asked before a
     * send that got no answer is repeated. Every send is stored with a token, so
     * only one whose files already left with it has nothing left to repeat.
     */
    public function canSendAgain(mixed $text, mixed $seconds): bool
    {
        $allowed = is_string($text) && is_int($seconds) && $seconds >= 0 && $this->authParticipant && $this->canStillRead();

        // The one case that renders: the composer empties.
        if ($allowed && $this->deliveredSends !== [] && $this->finishStoredSend()) {
            return false;
        }

        $this->skipRender();

        return (bool) $allowed;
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
        abort_unless(auth()->check(), 401);
        abort_unless($this->authParticipant !== null, 403, __('wirechat::chat.message_request.messages.accept_required'));

        if ($this->conversation->isPrivate() && $this->receiver instanceof Model) {
            abort_unless($this->canSendMessage(), 403, __('wirechat::errors.cannot_message_user'));
        }

        // Membership, role and group settings may have changed since the chat was opened.
        $this->authParticipant = $this->resolvePostingParticipant();

        if ($this->replyMessage !== null) {
            abort_unless($this->panel()->hasMessageReplyAction()
                && Access::message($this->auth, 'reply', $this->replyMessage, $this->conversation, $this->authParticipant), 403);
        }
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

        $maxLength = $this->composedMaxLength();

        if ($attachments === []) {
            $this->validateOnly('body', ['body' => "required|string|max:$maxLength"], $this->splittingValidationMessages());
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

        $texts = filled($this->body) ? $this->textsToSend() : [];

        if ($texts === null) {
            $this->addError('body', $this->tooLongMessage());

            return $this->dispatch('wirechat-toast', type: ToastType::Warning->value, message: $this->tooLongMessage());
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
            ...$this->splittingValidationMessages(),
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
        $limit = $this->conversation->pendingMessageLimit($this->panel());

        if ($request->reservePendingMessages($count, $limit)) {
            return true;
        }

        $this->dispatch('wirechat-toast', type: ToastType::Warning->value, message: __('wirechat::chat.message_request.messages.pending_limit', [
            'limit' => $limit,
            'remaining' => max(0, $limit - $request->usedPendingMessages()),
        ]));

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
        $messageModel = Wirechat::messageModelClass();
        $connection = (new $messageModel)->getConnection();
        $diskName = Wirechat::storage()->messageDisk();
        $disk = null;
        $directory = Wirechat::storage()->attachmentsDirectory();
        $paths = [];
        $attachments = [];
        $tiles = [];
        // Indexes of the videos to be made smaller once they are stored.
        $videos = [];
        // Where the clean copies of videos and audio are made.
        $workspace = VideoMetadata::workspace();
        $incoming = (int) array_sum(array_map(static fn (TemporaryUploadedFile $upload): int => (int) $upload->getSize(), $uploads));

        try {
            // Stage uploads before opening the database transaction.
            foreach ($uploads as $upload) {
                $disk ??= Storage::disk($diskName);
                // Only what was sent as a photo or video: files stay as they are.
                $photo = $recorded === null && $this->panel()->hasPhotoCompression() && in_array($upload, $this->media, true);
                $image = null;
                $clean = null;
                $field = match (true) {
                    $recorded !== null => 'recording',
                    in_array($upload, $this->media, true) => 'media',
                    default => 'files',
                };
                $refused = static fn () => ValidationException::withMessages([$field => __('wirechat::chat.labels.upload_failed')]);

                $account = $this->auth;

                if ($attachments === [] && ! ($account instanceof Model && StorageRoom::allows($account, $incoming))) {
                    throw $refused();
                }

                // Nothing is stored with what it says about itself: place, time, device.
                if ($recorded === null && MediaOptimizer::isPicture($upload)) {
                    $image = MediaOptimizer::clean((string) $upload->get(), $photo ? $this->panel()->getPhotoMaxSide() : null)
                        ?? throw $refused();
                } else {
                    $clean = VideoMetadata::cleanedUpload($upload, $workspace);

                    if ($clean === false) {
                        throw $refused();
                    }
                }

                $extension = $image['extension'] ?? $recorded['extension'] ?? $upload->guessExtension();
                $fileName = Str::random(40).($extension ? '.'.$extension : '');
                $path = trim($directory.'/'.$fileName, '/');
                $paths[] = $path;

                if ($image !== null) {
                    if (! $disk->put($path, $image['bytes'])) {
                        throw new RuntimeException('Unable to store a chat attachment.');
                    }
                } else {
                    $stream = $clean === null ? $upload->readStream() : fopen($clean, 'rb');

                    if (! is_resource($stream)) {
                        throw new RuntimeException('Unable to read a chat attachment.');
                    }

                    try {
                        if (! $disk->put($path, $stream)) {
                            throw new RuntimeException('Unable to store a chat attachment.');
                        }
                    } finally {
                        // A storage adapter may close the stream after writing it.
                        if (get_resource_type($stream) === 'stream') {
                            fclose($stream);
                        }
                    }
                }

                $mimeType = $image['mime'] ?? $recorded['mime'] ?? Wirechat::attachmentModelClass()::resolveMimeType($upload, $path, $diskName);
                $originalName = $recorded['name'] ?? $upload->getClientOriginalName();

                if ($image !== null) {
                    $meta = AttachmentMeta::fromBytes($image['bytes'], $mimeType);
                    $originalName = pathinfo($originalName, PATHINFO_FILENAME).'.'.$extension;
                } elseif ($clean !== null) {
                    $meta = AttachmentMeta::fromLocalPath($clean, $mimeType, (int) filesize($clean));
                } else {
                    $meta = AttachmentMeta::fromUploadedFile($upload, $mimeType);
                }

                if (($photo || $recorded !== null) && str_starts_with((string) $mimeType, 'video/') && ($recorded['kind'] ?? null) !== 'voice') {
                    $videos[] = count($attachments);
                }

                if ($recorded !== null) {
                    $meta = $meta->withRecording($recorded['kind'], $recorded['duration']);
                }

                if ($recorded === null && in_array($upload, $this->media, true)
                    && (str_starts_with((string) $mimeType, 'image/') || str_starts_with((string) $mimeType, 'video/'))) {
                    $tiles[] = count($attachments);
                }

                // Read now, so that signing does not hash under the write lock.
                app(MessageSignatures::class)->hashFile($path);

                $attachments[] = [
                    'file_path' => $path,
                    'file_name' => $fileName,
                    'original_name' => $originalName,
                    'mime_type' => $mimeType,
                    'url' => $disk->url($path),
                    'meta' => $meta->toArray(),
                ];
            }

            // Photos and videos sent together are shown as one album.
            $album = count($tiles) > 1 ? ['album' => Str::random(16)] : [];

            $messages = $connection->transaction(function () use ($messageModel, $uploads, $attachments, $album, $tiles, $connection, $disk, $rememberSend, $recorded, $texts, $claim, &$paths) {
                // First, so that it takes the write lock and a repeat ends before it stores anything.
                if ($claim !== null) {
                    SendTokens::claim($this->authParticipant, ...$claim);
                }

                $connection->afterCommit(static function () use ($rememberSend, &$paths): void {
                    $paths = [];
                    $rememberSend?->__invoke();
                });

                $messages = [];
                // The text keeps the reply and its quote, else the first file does. In an
                // album every photo keeps them too, so that deleting one loses neither.
                $quote = $this->quoteForSend();
                $hasText = $texts !== [];
                $attributes = [
                    'conversation_id' => $this->conversation->id,
                    'participant_id' => $this->authParticipant->getKey(),
                ];

                foreach ($attachments as $index => $attachment) {
                    $tiled = $album !== [] && in_array($index, $tiles, true);
                    $replies = $album !== [] ? $tiled : $index === 0;
                    $meta = ($tiled || ($replies && ! $hasText) ? $quote : []) + ($tiled ? $album : [])
                        + ($recorded === null && in_array($uploads[$index], $this->media, true) ? $this->photoTagsForSend($uploads[$index]) : []);
                    $message = $messageModel::create($attributes + [
                        'reply_id' => $replies ? $this->replyMessage?->id : null,
                        'type' => MessageType::ATTACHMENT,
                    ] + ($meta === [] ? [] : ['meta' => $meta]));

                    if (! $message->exists || ! $message->attachment()->create($attachment)->exists) {
                        throw new MessageWriteCancelled;
                    }

                    $messages[] = $message;
                }

                // In order, each with the mentions it shows. The first one carries the
                // reply and the files' caption.
                $mentions = $hasText ? $this->mentionsForSend() : [];
                $files = array_map(fn ($file) => $file->getKey(), $messages);

                foreach ($texts as $index => $text) {
                    $first = $index === 0;
                    $meta = ($first ? $quote : [])
                        + $this->textMeta($texts, $index, $mentions)
                        + ($first && $files !== [] ? ['caption_of' => $files] : []);
                    $message = $messageModel::create($attributes + [
                        'reply_id' => $first ? $this->replyMessage?->id : null,
                        'body' => $text,
                        'type' => MessageType::TEXT,
                        // The media viewer shows this text under these files.
                    ] + ($meta === [] ? [] : ['meta' => $meta]));

                    if (! $message->exists) {
                        throw new MessageWriteCancelled;
                    }

                    $messages[] = $message;
                }

                $this->conversation->touch();

                if ($disk !== null && $connection->transactionLevel() > 1) {
                    $cleanup = function () use ($disk, &$paths): void {
                        $this->deleteFailedAttachments($disk, $paths);
                        $paths = [];
                    };

                    // Laravel drops rollback callbacks from committed savepoints.
                    foreach (app('db.transactions')->getPendingTransactions() as $transaction) {
                        if ($transaction->connection === $connection->getName()) {
                            $transaction->addCallbackForRollback($cleanup);
                        }
                    }
                }

                return $messages;
            });
        } catch (\Throwable $failure) {
            if ($disk !== null) {
                $this->deleteFailedAttachments($disk, $paths);
                $paths = [];
            }

            throw $failure;
        } finally {
            File::deleteDirectory($workspace);
        }

        $connection->afterCommit(static function () use ($messages, $videos, $uploads): void {
            foreach ($videos as $index) {
                OptimizeVideo::for($messages[$index]->attachment()->firstOrFail());
            }

            // The upload as it arrived is not kept.
            foreach ($uploads as $upload) {
                rescue(static fn () => $upload->delete(), report: false);
            }
        });

        $attachmentCount = count($attachments);
        $textMessages = array_slice($messages, $attachmentCount);

        // Attachment hooks run before anything from this send is added to the chat.
        foreach (array_slice($messages, 0, $attachmentCount) as $message) {
            MessageDelivery::afterCommit($message, fn () => $this->dispatchMessageCreatedEvent($message));
        }

        $this->pushMessages($messages);

        // One notification for the whole text: the further parts only reach the open chats.
        foreach ($textMessages as $index => $message) {
            MessageDelivery::afterCommit($message, fn () => $index === 0
                ? $this->dispatchMessageCreatedEvent($message)
                : $this->broadcastFurtherPart($message));
        }
    }

    /** @param list<string> $paths */
    private function deleteFailedAttachments(Filesystem $disk, array $paths): void
    {
        foreach ($paths as $path) {
            try {
                if (! $disk->delete($path)) {
                    throw new RuntimeException('The storage disk could not delete the file.');
                }
            } catch (\Throwable $failure) {
                Log::warning('Unable to clean up a failed Wirechat attachment.', [
                    'path' => $path,
                    'exception' => $failure,
                ]);
            }
        }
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
