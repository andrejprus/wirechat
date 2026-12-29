<?php

namespace Wirechat\Wirechat\Livewire\Concerns;

use Illuminate\Cache\ArrayStore;
use Illuminate\Cache\NullStore;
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
use Wirechat\Wirechat\Exceptions\MessageWriteCancelled;
use Wirechat\Wirechat\Facades\Wirechat;
use Wirechat\Wirechat\Jobs\OptimizeVideo;
use Wirechat\Wirechat\Models\Attachment;
use Wirechat\Wirechat\Models\Message;
use Wirechat\Wirechat\Models\MessageRequest;
use Wirechat\Wirechat\Support\Access;
use Wirechat\Wirechat\Support\AttachmentMeta;
use Wirechat\Wirechat\Support\Enums\ToastType;
use Wirechat\Wirechat\Support\MediaOptimizer;
use Wirechat\Wirechat\Support\MessageDelivery;
use Wirechat\Wirechat\Support\MessageSignatures;
use Wirechat\Wirechat\Support\StorageRoom;
use Wirechat\Wirechat\Support\VideoMetadata;

/** Sending what is in the composer: text, attachments and the heart. */
trait SendsMessages
{
    use SplitsMessages;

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
     * send that got no answer is repeated.
     */
    #[Renderless]
    public function canSendAgain(mixed $text, mixed $seconds): bool
    {
        if (! is_string($text) || ! is_int($seconds) || $seconds < 0 || ! $this->authParticipant || ! $this->canStillRead()) {
            return false;
        }

        // Else only a text can be looked for in the chat.
        return $this->remembersSendsFor($seconds) || (trim($text) !== '' && ! $this->wasSent($text, $seconds));
    }

    /** Whether a send made this long ago is still recognised by sendWithRetryProtection(). */
    private function remembersSendsFor(int $seconds): bool
    {
        $store = rescue(static fn () => Cache::store()->getStore(), report: false);

        // The array and null stores lock, yet keep nothing between requests. A minute is left of the 600 seconds.
        return $seconds < 540 && $store instanceof LockProvider
            && ! $store instanceof ArrayStore && ! $store instanceof NullStore
            && Wirechat::messageModel()->getConnection()->transactionLevel() === 0;
    }

    /**
     * Send a message  */
    public function sendMessage()
    {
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
            function (): void {
                $this->reloadLoadedWindow();
                $this->finishSend();
            },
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
            $this->persistSend($attachments, $rememberSend, texts: $texts);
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

        return 'wirechat:send-retry:'.hash('sha256', serialize([
            $this->sendAttempt ?? $this->getId(),
            $this->conversation->getKey(),
            $this->authParticipant->getKey(),
            $this->replyMessage?->getKey(),
            $this->activeQuote()['text'] ?? null,
            $this->body,
            $uploadNames,
        ]));
    }

    /**
     * @param  array<TemporaryUploadedFile>  $uploads
     * @param  array{kind: string, duration: ?int, mime: string, extension: string, name: string}|null  $recorded  for a recording, which is sent without the draft
     * @param  list<string>  $texts  the messages the draft makes, none for a recording
     */
    private function persistSend(array $uploads, ?\Closure $rememberSend, ?array $recorded = null, array $texts = []): void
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

            $messages = $connection->transaction(function () use ($messageModel, $uploads, $attachments, $album, $tiles, $connection, $disk, $rememberSend, $recorded, $texts, &$paths) {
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
            $message = $connection->transaction(function () use ($messageModel) {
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
}
