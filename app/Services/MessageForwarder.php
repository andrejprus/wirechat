<?php

namespace Wirechat\Wirechat\Services;

use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Wirechat\Wirechat\Actions\Messages\AnnounceMessage;
use Wirechat\Wirechat\Enums\MessageType;
use Wirechat\Wirechat\Enums\PrivacySetting;
use Wirechat\Wirechat\Events\NotifyParticipant;
use Wirechat\Wirechat\Exceptions\AlreadySent;
use Wirechat\Wirechat\Facades\Wirechat;
use Wirechat\Wirechat\Jobs\OptimizeVideo;
use Wirechat\Wirechat\Models\Attachment;
use Wirechat\Wirechat\Models\Conversation;
use Wirechat\Wirechat\Models\Message;
use Wirechat\Wirechat\Panel;
use Wirechat\Wirechat\Queries\ConversationMedia;
use Wirechat\Wirechat\Support\Access;
use Wirechat\Wirechat\Support\AttachmentMeta;
use Wirechat\Wirechat\Support\MediaOptimizer;
use Wirechat\Wirechat\Support\MessageDelivery;
use Wirechat\Wirechat\Support\MessageSignatures;
use Wirechat\Wirechat\Support\SendTokens;
use Wirechat\Wirechat\Support\StorageRoom;
use Wirechat\Wirechat\Support\VideoMetadata;

/**
 * Sends copies of messages a person can see to chats that person may write to.
 *
 * A copy is built from the text and the file, never from the source's `meta`,
 * and never names the source message.
 */
class MessageForwarder
{
    /** Messages of one forward. */
    public const int LIMIT = 100;

    /** Chats one forward goes to. */
    public const int TARGETS = 20;

    /** Sends per minute, shared with the composer. */
    private const int PER_MINUTE = 60;

    /** What is copied of a file's description. */
    private const array FILE_META = ['size', 'image', 'video', 'recording', 'duration'];

    /** See once(). */
    private ?string $token = null;

    /**
     * A forwarder whose send() stores once in each chat: repeated with the same
     * token it stores nothing and returns an empty list.
     */
    public function once(string $token): static
    {
        $forwarder = clone $this;
        $forwarder->token = $token;

        return $forwarder;
    }

    /**
     * The chosen messages with their captions, oldest first. Aborts unless the
     * user can see every one of them, files included.
     *
     * @param  array<int|string>  $ids
     * @return array{0: EloquentCollection<int, Message>, 1: array<int|string, list<int|string>>} the messages, and the files each caption stands under
     */
    public function sources(Model $user, Conversation $conversation, array $ids, bool $hideCaptions, Panel $panel): array
    {
        $ids = array_values(array_unique($ids));
        abort_if($ids === [] || count($ids) > self::LIMIT, 422);
        // Whoever may not open the chat takes nothing out of it, member or not.
        abort_unless(Access::conversation($user, 'viewChat', $conversation), 403);

        // Nothing leaves a secret chat through the server.
        abort_if(app(SecretChats::class)->isSecret($conversation->getKey()), 403);
        abort_if(app(ChatLocks::class)->isClosed($conversation->getKey(), $user), 403, __('wirechat::chat_lock.is_locked'));

        /** @var EloquentCollection<int, Message> $messages */
        $messages = $conversation->messages()->with(['attachment', 'participant.participantable'])->whereKey($ids)->get();
        abort_unless($messages->count() === count($ids), 404);
        abort_if($messages->contains(fn (Message $message): bool => isset($message->meta['service'])), 403);
        // A copy would be signed anew, so nothing that fails its check is passed on.
        abort_if($messages->contains(fn (Message $message): bool => $message->isTampered()
            || ($message->attachment !== null && ! app(MessageSignatures::class)->fileIntact($message->attachment, $message))), 403);

        $files = $messages->filter(fn (Message $message): bool => $message->isAttachment())->values()->all();
        abort_if($files !== [] && $conversation->hidesAttachmentsFrom($user, $panel), 403);

        $captions = [];
        foreach ((new ConversationMedia($conversation))->captions($files) as $file => $caption) {
            // Only text that names its file goes along unasked: a guess by time
            // could send a message nobody chose.
            if (! in_array($file, (array) ($caption->meta['caption_of'] ?? []), false)) {
                continue;
            }

            $captions[$caption->getKey()][] = $file;
            if (! $messages->contains($caption)) {
                $messages->push($caption->load(['attachment', 'participant.participantable']));
            }
        }

        if ($hideCaptions) {
            $messages = $messages->reject(fn (Message $message): bool => isset($captions[$message->getKey()]));
            $captions = [];
        }

        return [new EloquentCollection($messages->sortBy([['created_at', 'asc'], ['id', 'asc']])->values()->all()), $captions];
    }

    /**
     * Whether the user may put these messages into the chat now: the same rules
     * as for writing and uploading there.
     *
     * @param  EloquentCollection<int, Message>  $sources
     */
    public function allows(Model $user, Conversation $conversation, Panel $panel, EloquentCollection $sources): bool
    {
        $participant = $conversation->participant($user);
        if ($participant === null || app(SecretChats::class)->isSecret($conversation->getKey())
            || app(ChatLocks::class)->isClosed($conversation->getKey(), $user)) {
            return false;
        }

        $peer = null;
        if ($conversation->isPrivate()) {
            $peer = $conversation->peerParticipant($user)->participantable
                ?? $conversation->pendingMessageRequests()->with('recipient')->first()?->recipient;
            if (! $peer instanceof Model) {
                return false;
            }
        }

        return Access::post($user, $conversation, $participant, $peer)
            && Access::conversation($user, 'forwardMessages', $conversation, $participant)
            && $this->accepts($user, $peer, $panel, $sources);
    }

    /**
     * The panel's upload rules, and whether the other person of a private chat
     * takes recordings from this user.
     *
     * @param  EloquentCollection<int, Message>  $sources
     */
    public function accepts(Model $user, ?Model $peer, Panel $panel, EloquentCollection $sources): bool
    {
        foreach ($sources as $source) {
            if ($source->isTampered()) {
                return false;
            }

            if (! $source->isAttachment()) {
                continue;
            }

            $file = $source->attachment;
            if (! $file) {
                return false;
            }

            $recording = $file->typed_meta->recording();
            $allowed = match (true) {
                $recording === 'voice' => $panel->hasVoiceMessages(),
                $recording === 'video_message' => $panel->hasVideoMessages(),
                Str::startsWith((string) $file->mime_type, ['image/', 'video/']) => $panel->hasMediaAttachments() || $panel->hasFileAttachments(),
                default => $panel->hasFileAttachments(),
            };

            if (! $allowed || ($recording !== null && $peer !== null && ! $peer->is($user)
                && ! app(Privacy::class)->allows($peer, $user, PrivacySetting::VOICE_MESSAGES))) {
                return false;
            }
        }

        return true;
    }

    /**
     * Who a copy says it is from: the first author, kept through later forwards.
     * The account is stored only while the author lets the forwarder link to it.
     *
     * @return array{name: ?string, type?: string, id?: int|string}
     */
    public function origin(Model $user, Message $source): array
    {
        $earlier = data_get($source->meta, 'forwarded');

        if (is_array($earlier)) {
            $name = is_string($earlier['name'] ?? null) ? $earlier['name'] : null;
            $author = $this->author($earlier);
        } else {
            $author = $source->sendable;
            $name = $author?->wirechat_name;
        }

        $link = $author instanceof Model
            && ($author->is($user) || app(Privacy::class)->allows($author, $user, PrivacySetting::FORWARDS));

        return ['name' => $name] + ($link ? ['type' => $author->getMorphClass(), 'id' => $author->getKey()] : []);
    }

    /** @param  array<array-key, mixed>  $origin */
    public function author(array $origin): ?Model
    {
        $type = $origin['type'] ?? null;
        $id = $origin['id'] ?? null;
        if (! is_string($type) || (! is_int($id) && ! is_string($id))) {
            return null;
        }

        $class = Model::getActualClassNameForMorph($type);

        return is_a($class, Model::class, true) ? $class::query()->find($id) : null;
    }

    /**
     * Put the comment and then the copies into one chat. Null when the chat
     * takes no more from this user: its rules, the rate limit or a pending request.
     *
     * @param  EloquentCollection<int, Message>  $sources
     * @param  array<int|string, list<int|string>>  $captions
     * @return list<Message>|null
     */
    public function send(Model $user, Conversation $conversation, Panel $panel, EloquentCollection $sources, array $captions, bool $hideName, string $comment = ''): ?array
    {
        $token = $this->token;

        if ($token !== null && SendTokens::storedIn($conversation, $user, $token)) {
            return [];
        }

        if (! $this->allows($user, $conversation, $panel, $sources)) {
            return null;
        }

        $comment = trim($comment);
        $count = $sources->count() + ($comment === '' ? 0 : 1);
        $limiter = 'send-message:'.$user->getMorphClass().':'.$user->getKey();
        if ($count === 0 || RateLimiter::attempts($limiter) + $count > self::PER_MINUTE) {
            return null;
        }

        // A forwarded file is stored once more, and counts for who sends it on.
        $bytes = (int) $sources->sum(static fn (Message $source): int => $source->isAttachment() ? (int) $source->attachment?->typed_meta->size() : 0);
        if ($bytes > 0 && ! StorageRoom::allows($user, $bytes)) {
            return null;
        }

        $request = $conversation->pendingRequestLimiting($user, $panel);
        if ($request && ! $request->reservePendingMessages($count, $conversation->pendingMessageLimit($panel))) {
            return null;
        }

        $disk = Storage::disk(Wirechat::storage()->messageDisk());
        $paths = [];

        try {
            // Copied before the transaction: a large file must not hold the database's write lock.
            $files = [];
            foreach ($sources as $source) {
                if ($source->isAttachment()) {
                    $files[$source->getKey()] = $this->copyFile($disk, $source, $paths);
                }
            }

            $albums = $this->albums($sources);
            $sender = $token === null ? null : $conversation->participant($user);

            $messages = $conversation->getConnection()->transaction(function () use ($user, $conversation, $sources, $captions, $hideName, $comment, $files, $albums, $token, $sender): array {
                // First, so that a repeat ends before it stores anything.
                if ($token !== null && $sender !== null) {
                    SendTokens::claim($sender, $token);
                }

                $participant = $conversation->participant($user);
                $attributes = ['conversation_id' => $conversation->getKey(), 'participant_id' => $participant->getKey()];
                $class = Wirechat::messageModelClass();
                $messages = [];
                $copies = [];

                if ($comment !== '') {
                    $messages[] = $class::create($attributes + ['body' => $comment, 'type' => MessageType::TEXT]);
                }

                foreach ($sources as $source) {
                    $meta = $hideName ? [] : ['forwarded' => $this->origin($user, $source)];
                    if (isset($albums[$source->getKey()])) {
                        $meta['album'] = $albums[$source->getKey()];
                    }

                    $covered = array_values(array_intersect_key($copies, array_flip($captions[$source->getKey()] ?? [])));
                    // Among files, a text that is no caption says so, or the gallery would guess it is one.
                    if ($covered !== [] || ($files !== [] && ! $source->isAttachment())) {
                        $meta['caption_of'] = $covered;
                    }

                    $copy = $class::create($attributes + ($source->isAttachment()
                        ? ['type' => MessageType::ATTACHMENT]
                        : ['type' => MessageType::TEXT, 'body' => $source->body]) + ($meta === [] ? [] : ['meta' => $meta]));

                    if (! $copy->exists || ($source->isAttachment() && ! $copy->attachment()->create($files[$source->getKey()])->exists)) {
                        throw new RuntimeException('The copy could not be stored.');
                    }

                    $copies[$source->getKey()] = $copy->getKey();
                    $messages[] = $copy;
                }

                $participant->update(['last_active_at' => now()]);
                $conversation->touch();

                return $messages;
            });
        } catch (\Throwable $failure) {
            foreach ($paths as $path) {
                if (! $disk->delete($path)) {
                    Log::warning('Unable to clean up a failed Wirechat attachment.', ['path' => $path]);
                }
            }
            $request?->releasePendingMessages($count);

            if ($failure instanceof AlreadySent) {
                return [];
            }

            throw $failure;
        }

        RateLimiter::increment($limiter, amount: $count);

        // A video sent on before it was made smaller has a copy still to do.
        foreach ($messages as $message) {
            $copy = $message->isAttachment() ? $message->attachment : null;

            if ($copy !== null && str_starts_with((string) $copy->mime_type, 'video/')
                && ! in_array($copy->extension, $panel->getFileMimes(), true)) {
                $conversation->getConnection()->afterCommit(static fn () => OptimizeVideo::for($copy));
            }
        }

        foreach ($messages as $message) {
            MessageDelivery::afterCommit($message, fn () => $this->announce($conversation, $message, $panel));
        }

        return $messages;
    }

    /**
     * Photos and videos of one album that are sent on together arrive as an album
     * of their own. One on its own stays a single photo.
     *
     * @param  EloquentCollection<int, Message>  $sources
     * @return array<int|string, string> the new album of each source that is in one
     */
    private function albums(EloquentCollection $sources): array
    {
        $albums = [];

        foreach ($sources->filter(fn (Message $source): bool => is_string($source->meta['album'] ?? null))
            ->groupBy(fn (Message $source): string => $source->meta['album']) as $together) {
            if ($together->count() < 2) {
                continue;
            }

            $album = Str::random(16);
            foreach ($together as $source) {
                $albums[$source->getKey()] = $album;
            }
        }

        return $albums;
    }

    /**
     * A file of the copy's own: deleting either message leaves the other whole.
     *
     * @param  list<string>  $paths
     * @return array<string, mixed>
     */
    private function copyFile(Filesystem $disk, Message $message, array &$paths): array
    {
        $source = $message->attachment;
        $extension = pathinfo((string) $source->file_name, PATHINFO_EXTENSION);
        $name = Str::random(40).($extension === '' ? '' : '.'.$extension);
        $path = trim(Wirechat::storage()->attachmentsDirectory().'/'.$name, '/');
        $paths[] = $path;

        $signatures = app(MessageSignatures::class);
        if (! $signatures->fileIntact($source, $message)) {
            throw new RuntimeException('The file failed its signature check.');
        }

        // What was kept before metadata was removed must not travel on with it.
        if (str_starts_with((string) $source->mime_type, 'image/')) {
            return $this->copyPicture($disk, $source, $paths);
        }

        if (Str::startsWith((string) $source->mime_type, ['video/', 'audio/', 'application/ogg'])) {
            $cleaned = $this->copyCleanedMedia($disk, $source, $name, $path);

            if ($cleaned !== null) {
                return $cleaned;
            }
        }

        $from = Wirechat::storage()->diskOf((string) $source->file_path);
        $copied = $from === Wirechat::storage()->messageDisk()
            ? $disk->copy($source->file_path, $path)
            : $disk->writeStream($path, Storage::disk($from)->readStream($source->file_path));

        if (! $copied) {
            throw new RuntimeException('The storage disk could not copy the file.');
        }

        // Hashed here, outside the transaction that stores the copy.
        $signatures->hashFile($path);

        return [
            'file_path' => $path,
            'file_name' => $name,
            'original_name' => $source->original_name,
            'mime_type' => $source->mime_type,
            'url' => $disk->url($path),
            'meta' => array_intersect_key((array) $source->meta, array_flip(self::FILE_META)),
        ];
    }

    /**
     * A clean copy of a video or audio file that still carries metadata; null
     * when it carries none or is no such container, so that it is copied as is.
     *
     * @return array<string, mixed>|null
     */
    private function copyCleanedMedia(Filesystem $disk, Attachment $source, string $name, string $path): ?array
    {
        $workspace = VideoMetadata::workspace();
        $local = $workspace.'/source';
        $target = $workspace.'/clean';

        try {
            File::ensureDirectoryExists($workspace);
            $stream = Storage::disk(Wirechat::storage()->diskOf((string) $source->file_path))->readStream($source->file_path);

            if (! is_resource($stream) || file_put_contents($local, $stream) === false) {
                throw new RuntimeException('The storage disk could not copy the file.');
            }

            if (VideoMetadata::isClean($local)) {
                return null;
            }

            if (! VideoMetadata::clean($local, $target)) {
                throw ValidationException::withMessages(['forward' => __('wirechat::chat.actions.forward.file_failed')]);
            }

            $copy = fopen($target, 'rb');

            if ($copy === false || ! $disk->put($path, $copy)) {
                throw new RuntimeException('The storage disk could not copy the file.');
            }

            app(MessageSignatures::class)->hashFile($path);

            return [
                'file_path' => $path,
                'file_name' => $name,
                'original_name' => $source->original_name,
                'mime_type' => $source->mime_type,
                'url' => $disk->url($path),
                'meta' => ['size' => (int) filesize($target)] + array_intersect_key((array) $source->meta, array_flip(self::FILE_META)),
            ];
        } finally {
            File::deleteDirectory($workspace);
        }
    }

    /**
     * @param  list<string>  $paths
     * @return array<string, mixed>
     */
    private function copyPicture(Filesystem $disk, Attachment $source, array &$paths): array
    {
        $bytes = (string) Storage::disk(Wirechat::storage()->diskOf((string) $source->file_path))->get($source->file_path);
        // Cut out what the file says without encoding it again, where it can be read through.
        $stripped = MediaOptimizer::stripped($bytes);
        $image = $stripped !== null
            ? ['bytes' => $stripped, 'mime' => (string) $source->mime_type, 'extension' => pathinfo((string) $source->file_name, PATHINFO_EXTENSION)]
            : MediaOptimizer::clean($bytes)
                ?? throw ValidationException::withMessages(['forward' => __('wirechat::chat.actions.forward.file_failed')]);

        $name = Str::random(40).'.'.$image['extension'];
        $path = trim(Wirechat::storage()->attachmentsDirectory().'/'.$name, '/');
        $paths[] = $path;

        if (! $disk->put($path, $image['bytes'])) {
            throw new RuntimeException('The storage disk could not copy the file.');
        }

        app(MessageSignatures::class)->hashFile($path);

        return [
            'file_path' => $path,
            'file_name' => $name,
            'original_name' => pathinfo((string) $source->original_name, PATHINFO_FILENAME).'.'.$image['extension'],
            'mime_type' => $image['mime'],
            'url' => $disk->url($path),
            'meta' => AttachmentMeta::fromBytes($image['bytes'], $image['mime'])->toArray()
                + array_intersect_key((array) $source->meta, array_flip(self::FILE_META)),
        ];
    }

    private function announce(Conversation $conversation, Message $message, Panel $panel): void
    {
        if ($conversation->isSelf()) {
            app(AnnounceMessage::class)->toOwnDevices($message);

            return;
        }

        $panelId = $panel->getId();

        app(AnnounceMessage::class)->handle($conversation, $message, $panelId, pending: static function () use ($conversation, $message, $panelId): bool {
            $request = $conversation->isPrivate()
                ? $conversation->pendingMessageRequests()->with('recipient')->first()
                : null;

            // A pending recipient is not a participant yet, so the job would find nobody.
            if (! $request?->recipient) {
                return false;
            }

            broadcast(new NotifyParticipant($request->recipient, $message, $panelId));

            return true;
        });
    }
}
