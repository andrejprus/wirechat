<?php

namespace Wirechat\Wirechat\Actions\Messages;

use Closure;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use RuntimeException;
use Wirechat\Wirechat\Enums\MessageType;
use Wirechat\Wirechat\Exceptions\AlreadySent;
use Wirechat\Wirechat\Exceptions\MessageWriteCancelled;
use Wirechat\Wirechat\Facades\Wirechat;
use Wirechat\Wirechat\Jobs\OptimizeVideo;
use Wirechat\Wirechat\Models\Conversation;
use Wirechat\Wirechat\Models\Message;
use Wirechat\Wirechat\Panel;
use Wirechat\Wirechat\Support\AttachmentMeta;
use Wirechat\Wirechat\Support\MediaOptimizer;
use Wirechat\Wirechat\Support\Mentions;
use Wirechat\Wirechat\Support\MessageDelivery;
use Wirechat\Wirechat\Support\MessageSignatures;
use Wirechat\Wirechat\Support\SendTokens;
use Wirechat\Wirechat\Support\StorageRoom;
use Wirechat\Wirechat\Support\VideoMetadata;

/**
 * Stores what one send holds, in one transaction, and tells the others once it is
 * stored: each file as a message, then the text in as many messages as it makes. A
 * recording is stored the same way, without a text. Nothing here asks who may send
 * or what: the caller has done that.
 */
class StoreSend
{
    /**
     * @param  Model  $participant  the sender's, read fresh by the guards
     * @param  array<array-key, TemporaryUploadedFile>  $uploads  the files of this send
     * @param  list<string>  $texts  the messages the draft makes, none for a recording
     * @param  array{token: string, text?: string, uploads?: list<string>, reply?: mixed, quote?: ?string}|null  $claim  stored with them; throws AlreadySent
     * @param  array{kind: string, duration: ?int, mime: string, extension: string, name: string}|null  $recorded  for a recording, which is sent without the draft
     * @param  ?Closure(): mixed  $remember  called once the send is committed
     * @param  Closure(Message): void  $announce  tells the others of a new message
     * @param  Closure(list<Message>): void  $stored  shows the messages to their sender, between the files' announcements and the text's
     */
    public function handle(
        Panel $panel,
        Model|Authenticatable|null $account,
        Conversation $conversation,
        Model $participant,
        Composition $composition,
        array $uploads,
        array $texts,
        ?array $claim,
        ?array $recorded,
        ?Closure $remember,
        Closure $announce,
        Closure $stored,
    ): void {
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
                $photo = $recorded === null && $panel->hasPhotoCompression() && in_array($upload, $composition->media, true);
                $image = null;
                $clean = null;
                $field = match (true) {
                    $recorded !== null => 'recording',
                    in_array($upload, $composition->media, true) => 'media',
                    default => 'files',
                };
                $refused = static fn () => ValidationException::withMessages([$field => __('wirechat::chat.labels.upload_failed')]);

                if ($attachments === [] && ! ($account instanceof Model && StorageRoom::allows($account, $incoming))) {
                    throw $refused();
                }

                // Nothing is stored with what it says about itself: place, time, device.
                if ($recorded === null && MediaOptimizer::isPicture($upload)) {
                    $image = MediaOptimizer::clean((string) $upload->get(), $photo ? $panel->getPhotoMaxSide() : null)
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

                if ($recorded === null && in_array($upload, $composition->media, true)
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

            $messages = $connection->transaction(function () use ($panel, $conversation, $participant, $composition, $messageModel, $uploads, $attachments, $album, $tiles, $connection, $disk, $remember, $recorded, $texts, $claim, &$paths) {
                // First, so that it takes the write lock and a repeat ends before it stores anything.
                if ($claim !== null) {
                    SendTokens::claim($participant, ...$claim);
                }

                $connection->afterCommit(static function () use ($remember, &$paths): void {
                    $paths = [];
                    $remember?->__invoke();
                });

                $messages = [];
                // The text keeps the reply and its quote, else the first file does. In an
                // album every photo keeps them too, so that deleting one loses neither.
                $quote = app(ChooseReply::class)->meta($panel, $conversation, $composition->quote);
                $hasText = $texts !== [];
                $attributes = [
                    'conversation_id' => $conversation->id,
                    'participant_id' => $participant->getKey(),
                ];

                foreach ($attachments as $index => $attachment) {
                    $tiled = $album !== [] && in_array($index, $tiles, true);
                    $replies = $album !== [] ? $tiled : $index === 0;
                    $meta = ($tiled || ($replies && ! $hasText) ? $quote : []) + ($tiled ? $album : [])
                        + ($recorded === null && in_array($uploads[$index], $composition->media, true)
                            ? $this->photoTags($conversation, $composition, $uploads[$index]) : []);
                    $message = $messageModel::create($attributes + [
                        'reply_id' => $replies ? $composition->reply?->id : null,
                        'type' => MessageType::ATTACHMENT,
                    ] + ($meta === [] ? [] : ['meta' => $meta]));

                    if (! $message->exists || ! $message->attachment()->create($attachment)->exists) {
                        throw new MessageWriteCancelled;
                    }

                    $messages[] = $message;
                }

                // In order, each with the mentions it shows. The first one carries the
                // reply and the files' caption.
                $found = $hasText ? Mentions::resolve($conversation, $composition->mentionIds, (string) $composition->body) : [];
                $mentions = $found === [] ? [] : ['mentions' => $found];
                $files = array_map(fn ($file) => $file->getKey(), $messages);

                foreach ($texts as $index => $text) {
                    $first = $index === 0;
                    $meta = ($first ? $quote : [])
                        + app(SplitMessage::class)->meta($texts, $index, $mentions, (string) $composition->body)
                        + ($first && $files !== [] ? ['caption_of' => $files] : []);
                    $message = $messageModel::create($attributes + [
                        'reply_id' => $first ? $composition->reply?->id : null,
                        'body' => $text,
                        'type' => MessageType::TEXT,
                        // The media viewer shows this text under these files.
                    ] + ($meta === [] ? [] : ['meta' => $meta]));

                    if (! $message->exists) {
                        throw new MessageWriteCancelled;
                    }

                    $messages[] = $message;
                }

                $conversation->touch();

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
            MessageDelivery::afterCommit($message, fn () => $announce($message));
        }

        $stored($messages);

        // One notification for the whole text: the further parts only reach the open chats.
        foreach ($textMessages as $index => $message) {
            MessageDelivery::afterCommit($message, fn () => $index === 0
                ? $announce($message)
                : app(AnnounceMessage::class)->furtherPart($conversation, $message, $panel->getId()));
        }
    }

    /** @return array<string, mixed> the `meta` entry that names the people tagged on a photo */
    private function photoTags(Conversation $conversation, Composition $composition, TemporaryUploadedFile $upload): array
    {
        $ids = $composition->photoTags[$upload->getFilename()] ?? [];
        $mentions = $ids !== [] && Mentions::canTag($conversation) ? Mentions::tagged($conversation, $ids) : [];

        return $mentions === [] ? [] : ['mentions' => $mentions];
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
}
