<?php

namespace Wirechat\Wirechat\Livewire\Chat;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Contracts\Cache\LockProvider;
use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Attributes\Renderless;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;
use Livewire\WithPagination;
use RuntimeException;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Wirechat\Wirechat\Enums\ConversationType;
use Wirechat\Wirechat\Enums\MessageRequestStatus;
use Wirechat\Wirechat\Enums\MessageType;
use Wirechat\Wirechat\Events\MessageCreated;
use Wirechat\Wirechat\Events\MessageDeleted;
use Wirechat\Wirechat\Events\MessageReactionUpdated;
use Wirechat\Wirechat\Events\MessageRequestUpdated;
use Wirechat\Wirechat\Events\MessageUpdated;
use Wirechat\Wirechat\Events\NotifyParticipant;
use Wirechat\Wirechat\Facades\Wirechat;
use Wirechat\Wirechat\Helpers\Helper;
use Wirechat\Wirechat\Helpers\MorphClassResolver;
use Wirechat\Wirechat\Jobs\NotifyParticipants;
use Wirechat\Wirechat\Livewire\Chats\Chats;
use Wirechat\Wirechat\Livewire\Concerns\HandlesWirechatActionErrors;
use Wirechat\Wirechat\Livewire\Concerns\HasPanel;
use Wirechat\Wirechat\Livewire\Concerns\InteractsWithAttachmentDownloads;
use Wirechat\Wirechat\Livewire\Concerns\InteractsWithUI;
use Wirechat\Wirechat\Livewire\Concerns\ReceivesLiveUpdates;
use Wirechat\Wirechat\Livewire\Concerns\Widget;
use Wirechat\Wirechat\Models\Attachment;
use Wirechat\Wirechat\Models\Conversation;
use Wirechat\Wirechat\Models\Group;
use Wirechat\Wirechat\Models\Invite;
use Wirechat\Wirechat\Models\Message;
use Wirechat\Wirechat\Models\MessageRequest;
use Wirechat\Wirechat\Models\Participant;
use Wirechat\Wirechat\Support\Access;
use Wirechat\Wirechat\Support\AttachmentMeta;
use Wirechat\Wirechat\Support\Enums\ToastType;
use Wirechat\Wirechat\View\Composers\ComponentViewData;

/**
 * Chat Component
 *
 * Handles group, private and self conversations .
 *
 * @property Authenticatable|null $auth
 */
#[On('refresh')]
class Chat extends Component
{
    use HandlesWirechatActionErrors;
    use HasPanel;
    use InteractsWithAttachmentDownloads;
    use InteractsWithUI;
    use ReceivesLiveUpdates;
    use Widget;
    use WithFileUploads;
    use WithPagination;

    // public ?Conversation $conversation;
    #[Locked]
    public $conversation;

    #[Locked]
    public $conversationId;

    #[Locked]
    public $TYPE;

    #[Locked]
    public $receiver;

    public $body;

    #[Locked]
    public ?string $sendAttempt = null;

    #[Locked]
    public $loadedMessages;

    #[Locked]
    public int $chunk = 10;

    public int $paginate_var = 10;

    public bool $canLoadMore;

    public bool $canLoadOlder = false;

    public bool $canLoadNewer = false;

    public ?string $olderCreatedAt = null;

    public ?int $olderId = null;

    public ?string $newerCreatedAt = null;

    public ?int $newerId = null;

    public ?int $anchorId = null;

    #[Locked]
    public $totalMessageCount;

    public array $media = [];

    public array $files = [];

    /**
     * The native type keeps Model so subclasses can redeclare the property.
     *
     * @var Participant|null
     */
    #[Locked]
    public Participant|Model|null $authParticipant = null;

    #[Locked]
    public Participant|Model|null $receiverParticipant = null;

    // Theme
    #[Locked]
    public $replyMessage = null;

    /** What the last render showed of the group and this user's part in it. */
    #[Locked]
    public ?string $liveSignature = null;

    #[Locked]
    public bool $canRespondToMessageRequest = false;

    public bool $hasPendingOutgoingMessageRequest = false;

    #[Locked]
    public ?int $editingMessageId = null;

    public string $editBody = '';

    /**
     * The listeners that depend on the panel's settings. The others are
     * declared with #[On] on their methods.
     */
    #[\Override]
    public function getListeners()
    {
        $listeners = [];
        $panel = $this->panel();

        if (! $panel) {
            Log::warning('Wirechat:No panels registered in Chat Component');

            return $listeners;
        }

        $panelId = $panel->getId();
        $user = $this->auth;

        if ($user && $panel->hasMessageRequests()) {
            $encodedType = MorphClassResolver::encode($user->getMorphClass());
            $listeners["echo-private:{$panelId}.participant.{$encodedType}.{$user->getKey()},.Wirechat\\Wirechat\\Events\\MessageRequestUpdated"] = 'handleMessageRequestUpdated';
        }

        $channelName = "{$panelId}.conversation.{$this->conversationId}";

        if ($panel->hasEditMessageAction()) {
            $listeners["echo-private:{$channelName},.Wirechat\\Wirechat\\Events\\MessageUpdated"] = 'refreshChangedMessage';
        }

        if ($panel->hasMessageReactions()) {
            $listeners["echo-private:{$channelName},.Wirechat\\Wirechat\\Events\\MessageReactionUpdated"] = 'refreshChangedMessage';
        }

        return $listeners;
    }

    /**
     * Method to remove message from group key
     */
    #[On('echo-private:{panel}.conversation.{conversationId},.Wirechat\\Wirechat\\Events\\MessageDeleted')]
    public function removeDeletedMessage($event)
    {
        // before appending message make sure it belong to this conversation
        if ($event['message']['conversation_id'] == $this->conversation->id) {

            // Make sure message does not belong to auth

            $peerParticipant = Wirechat::participantModelClass()::find($event['message']['participant_id']);

            if ($peerParticipant?->isParticipantable(auth()->user())) {
                $this->skipRenderForIgnoredEvent();

                return null;
            }

            // The $messageId is the ID of the message you want to remove
            $messageId = $event['message']['id'];

            foreach ($this->loadedMessages as $groupKey => $messages) {
                // Remove the message from the specific group
                $remainingMessages = collect($messages)->reject(function ($loadedMessage) use ($messageId) {
                    return $loadedMessage->id == $messageId;
                })->values();

                // Optionally, remove the group if it's empty
                if ($remainingMessages->isEmpty()) {
                    $this->loadedMessages->forget($groupKey);
                } else {
                    $this->loadedMessages[$groupKey] = new EloquentCollection($remainingMessages->all());
                }
            }

            // Dispatch refresh event
            $this->dispatch('refresh')->to('wirechat.chats');
        }
    }

    #[On('echo-private:{panel}.conversation.{conversationId},.Wirechat\\Wirechat\\Events\\MessageCreated')]
    public function appendNewMessage($event)
    {
        if (($event['message']['conversation_id'] ?? null) != $this->conversation->id) {
            $this->skipRenderForIgnoredEvent();

            return;
        }

        if (! $this->restoreAccessibleConversation()) {
            return;
        }

        $messageId = $event['message']['id'] ?? null;

        if ((! is_int($messageId) && ! is_string($messageId))
            || $this->flattenLoadedMessages()->contains(fn (Message $message) => (string) $message->getKey() === (string) $messageId)) {
            $this->skipRenderForIgnoredEvent();

            return;
        }

        $newMessage = $this->conversation->messages()->find($messageId);

        if (! $newMessage instanceof Message || $newMessage->ownedBy($this->auth)) {
            $this->skipRenderForIgnoredEvent();

            return;
        }

        // While reading history the new message waits for loadNewer() and stays unread.
        if (! $this->canLoadNewer) {
            $this->pushMessage($newMessage);
            $this->dispatch('scroll-bottom');
            $this->conversation->markAsRead();
        } elseif ($this->anchorId === null) {
            $this->reloadLoadedWindow();
            $this->conversation->markAsRead();
        }

        $this->dispatch('refresh')->to('wirechat.chats');
    }

    /**
     * Set replyMessage as Message Model
     *
     *  */
    public function setReply(string $id): void
    {
        abort_unless($this->panel()->hasMessageReplyAction(), 403);

        $messageId = decrypt($id);

        $message = Wirechat::messageModelClass()::where('id', $messageId)
            ->where('conversation_id', $this->conversation->id)
            ->first();

        abort_if(is_null($message), 404);

        // check if user belongs to message
        abort_unless($this->auth->belongsToConversation($this->conversation), 403);

        abort_unless(Access::message($this->auth, 'reply', $message, $this->conversation, $this->authParticipant), 403);

        // Set owner as Id we are replying to
        $this->replyMessage = $message;

        // dispatch event to focus input field
        $this->dispatch('focus-input-field');
    }

    public function removeReply()
    {

        $this->replyMessage = null;
    }

    public function resetAttachmentErrors()
    {

        $this->resetErrorBag(['media', 'files']);
    }

    /**
     * Delete conversation  */
    public function deleteConversation()
    {
        abort_unless(auth()->check(), 401);
        abort_unless($this->panel()->hasDeleteChatAction(), 403);
        abort_unless($this->authParticipant !== null, 403, __('wirechat::chat.message_request.messages.accept_required'));
        abort_unless($this->conversation->isSelf() || $this->conversation->isPrivate(), 403, __('wirechat::errors.not_for_groups'));

        // delete conversation
        $this->conversation->deleteFor($this->auth);

        $this->handleComponentTermination(
            redirectRoute: $this->panel()->chatsUrl(),
            events: [
                'close-chat',
                Chats::class => ['chat-deleted',  [$this->conversation->id]],
            ]
        );
    }

    /**
     * Delete conversation  */
    public function clearConversation()
    {
        abort_unless(auth()->check(), 401);
        abort_unless($this->panel()->hasClearChatAction(), 403);
        abort_unless($this->authParticipant !== null, 403, __('wirechat::chat.message_request.messages.accept_required'));
        abort_unless($this->conversation->isSelf() || $this->conversation->isPrivate(), 403, __('wirechat::errors.not_for_groups'));

        // delete conversation
        $this->conversation->clearFor($this->auth);

        $this->reset('loadedMessages', 'media', 'files', 'body');

        // Dispatach event instead if isWidget

        $this->handleComponentTermination(
            redirectRoute: $this->panel()->chatsUrl(),
            events: [
                'close-chat',
                Chats::class => 'refresh',
            ]
        );
    }

    public function messages(): array
    {
        return [
            'editBody.required' => __('wirechat::validation.required', ['attribute' => __('wirechat::chat.inputs.message.label')]),
            'body.required' => __('wirechat::validation.required', ['attribute' => __('wirechat::chat.inputs.message.label')]),
            'body.max' => __('wirechat::validation.max.string', ['attribute' => __('wirechat::chat.inputs.message.label')]),
            'editBody.max' => __('wirechat::validation.max.string', ['attribute' => __('wirechat::chat.inputs.message.label')]),
            'media.max' => __('wirechat::validation.max.array', ['attribute' => __('wirechat::chat.inputs.media.label')]),
            'media.*.max' => __('wirechat::validation.max.file', ['attribute' => __('wirechat::chat.inputs.media.label')]),
            'media.*.mimes' => __('wirechat::validation.mimes', ['attribute' => __('wirechat::chat.inputs.media.label')]),
            'files.max' => __('wirechat::validation.max.array', ['attribute' => __('wirechat::chat.inputs.files.label')]),
            'files.*.max' => __('wirechat::validation.max.file', ['attribute' => __('wirechat::chat.inputs.files.label')]),
            'files.*.mimes' => __('wirechat::validation.mimes', ['attribute' => __('wirechat::chat.inputs.files.label')]),

        ];
    }

    public function exitConversation()
    {
        abort_unless(auth()->check(), 401);

        $auth = $this->auth;

        // make sure conversation is neigher self nor private

        abort_unless($this->conversation->isGroup(), 403, __('wirechat::chat.messages.cannot_exit_self_or_private_conversation'));

        // make sure owner if group cannot be removed from chat
        abort_if($auth->isOwnerOf($this->conversation), 403, __('wirechat::chat.messages.owner_cannot_exit_conversation'));

        // delete conversation
        $auth->exitConversation($this->conversation);

        return $this->handleComponentTermination(
            redirectRoute: $this->panel()->chatsUrl(),
            events: [
                'close-chat',
                Chats::class => 'refresh',
            ]
        );
    }

    protected function rateLimit()
    {
        $perMinute = 60;
        // Ids repeat across participant models, so the type is part of the key.
        $key = 'send-message:'.auth()->user()?->getMorphClass().':'.auth()->id();

        if (RateLimiter::tooManyAttempts($key, $perMinute)) {

            return abort(429, __('wirechat::chat.messages.rate_limit'));
        }

        RateLimiter::increment($key);
    }

    /**
     * Send a message  */
    public function sendMessage()
    {

        abort_unless(auth()->check(), 401);
        abort_unless($this->authParticipant !== null, 403, __('wirechat::chat.message_request.messages.accept_required'));

        if ($this->conversation->isPrivate() && $this->receiver instanceof Model) {
            abort_unless($this->canSendMessage(), 403, __('wirechat::errors.cannot_message_user'));
        }

        // Membership, role and group settings may have changed since the chat was opened.
        $this->authParticipant = $this->resolvePostingParticipant();

        // The upload buttons are only hidden in the browser, so check the panel here too.
        abort_if($this->media !== [] && ! $this->panel()->hasMediaAttachments(), 403);
        abort_if($this->files !== [] && ! $this->panel()->hasFileAttachments(), 403);

        return $this->sendWithRetryProtection(array_merge($this->media, $this->files));
    }

    private function sendWithRetryProtection(array $attachments)
    {
        // A caller-owned transaction can outlive this request's cache lock.
        if (Wirechat::messageModel()->getConnection()->transactionLevel() > 0) {
            return $this->sendNewMessage($attachments);
        }

        $cache = rescue(static fn () => Cache::store(), report: false);
        $store = $cache?->getStore();

        if (! $store instanceof LockProvider) {
            return $this->sendNewMessage($attachments);
        }

        $key = $this->sendRetryKey($attachments);

        try {
            $lock = $store->lock($key.':lock', 120);
            $lock->block(10);
        } catch (LockTimeoutException) {
            abort(429, __('wirechat::chat.messages.rate_limit'));
        } catch (\Throwable) {
            return $this->sendNewMessage($attachments);
        }

        try {
            if (rescue(static fn () => $cache->get($key) === true, false, report: false)) {
                $this->reloadLoadedWindow();
                $this->finishSend();

                return;
            }

            return $this->sendNewMessage($attachments, static fn () => rescue(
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

        $maxLength = $this->panel()->getMaxMessageLength();

        // If combined files array is empty, continue to validate body
        if (empty($attachments)) {
            $this->validate(['body' => "required|string|max:$maxLength"]);
        }

        if (count($attachments) != 0) {

            // Validation

            //  dd($attachments);
            // Retrieve maxUploads count
            $maxUploads = $this->panel()->getMaxUploads();

            // Files
            $fileMimes = implode(',', $this->panel()->getFileMimes());

            $fileMaxUploadSize = (int) $this->panel()->getFileMaxUploadSize();

            // media
            $mediaMimes = implode(',', $this->panel()->getMediaMimes());

            $mediaMaxUploadSize = (int) $this->panel()->getMediaMaxUploadSize();

            try {

                $this->validate([
                    'body' => "nullable|string|max:$maxLength",
                    'files' => "array|max:$maxUploads|nullable",
                    'files.*' => "max:$fileMaxUploadSize|mimes:$fileMimes",
                    'media' => "array|max:$maxUploads|nullable",
                    'media.*' => "max:$mediaMaxUploadSize|mimes:$mediaMimes",

                ]);

            } catch (ValidationException $th) {

                $errors = $th->errors();
                foreach ($errors as $field => $messages) {
                    $this->addError($field, $messages[0]);
                }

                return $this->dispatch('wirechat-toast', type: ToastType::Warning->value, message: $th->getMessage());
            }

        }

        // Claimed before any file is stored. A multi-file send creates several messages.
        $count = count($attachments) + (filled($this->body) ? 1 : 0);
        $request = $this->conversation->pendingRequestLimiting($this->auth, $this->panel());

        if ($request && ! $this->reservePendingSlots($request, $count)) {
            return;
        }

        try {
            $this->persistSend($attachments, $rememberSend);
        } catch (\Throwable $failure) {
            $request?->releasePendingMessages($count);

            throw $failure;
        }

        $this->finishSend();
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
        $this->sendAttempt = (string) Str::uuid();
        $this->dispatch('refresh')->to('wirechat.chats');

        $this->reset('media', 'files', 'body');
        $this->dispatch('scroll-bottom');
        $this->removeReply();
    }

    /** @param array<mixed> $uploads */
    private function sendRetryKey(array $uploads): string
    {
        $uploadNames = array_map(
            fn ($upload) => $upload instanceof TemporaryUploadedFile ? $upload->getFilename() : null,
            $uploads
        );

        return 'wirechat:send-retry:'.hash('sha256', serialize([
            $this->sendAttempt ?? $this->getId(),
            $this->conversation->getKey(),
            $this->authParticipant->getKey(),
            $this->replyMessage?->getKey(),
            $this->body,
            $uploadNames,
        ]));
    }

    /**
     * @param  array<TemporaryUploadedFile>  $uploads
     */
    private function persistSend(array $uploads, ?\Closure $rememberSend): void
    {
        $messageModel = Wirechat::messageModelClass();
        $connection = (new $messageModel)->getConnection();
        $diskName = Wirechat::storage()->disk();
        $disk = null;
        $directory = Wirechat::storage()->attachmentsDirectory();
        $paths = [];
        $attachments = [];

        try {
            // Stage uploads before opening the database transaction.
            foreach ($uploads as $upload) {
                $disk ??= Storage::disk($diskName);
                $extension = $upload->guessExtension();
                $fileName = Str::random(40).($extension ? '.'.$extension : '');
                $path = trim($directory.'/'.$fileName, '/');
                $stream = $upload->readStream();

                if (! is_resource($stream)) {
                    throw new RuntimeException('Unable to read a chat attachment.');
                }

                $paths[] = $path;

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

                $mimeType = Wirechat::attachmentModelClass()::resolveMimeType($upload, $path, $diskName);
                $attachments[] = [
                    'file_path' => $path,
                    'file_name' => $fileName,
                    'original_name' => $upload->getClientOriginalName(),
                    'mime_type' => $mimeType,
                    'url' => $disk->url($path),
                    'meta' => AttachmentMeta::fromUploadedFile($upload, $mimeType)->toArray(),
                ];
            }

            $messages = $connection->transaction(function () use ($messageModel, $attachments, $connection, $disk, $rememberSend, &$paths) {
                $connection->afterCommit(static function () use ($rememberSend, &$paths): void {
                    $paths = [];
                    $rememberSend?->__invoke();
                });

                $messages = [];
                $attributes = [
                    'conversation_id' => $this->conversation->id,
                    'participant_id' => $this->authParticipant->getKey(),
                ];

                foreach ($attachments as $index => $attachment) {
                    $message = $messageModel::create($attributes + [
                        'reply_id' => $index === 0 ? $this->replyMessage?->id : null,
                        'type' => MessageType::ATTACHMENT,
                    ]);

                    if (! $message->exists || ! $message->attachment()->create($attachment)->exists) {
                        throw new RuntimeException('Unable to persist a chat attachment.');
                    }

                    $messages[] = $message;
                }

                if (filled($this->body)) {
                    $message = $messageModel::create($attributes + [
                        'reply_id' => $this->replyMessage?->id,
                        'body' => $this->body,
                        'type' => MessageType::TEXT,
                    ]);

                    if (! $message->exists) {
                        throw new RuntimeException('Unable to persist a chat message.');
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
        }

        $broadcast = function (Message $message) use ($connection): void {
            if ($connection->transactionLevel() > 0) {
                $connection->afterCommit(fn () => $this->dispatchMessageCreatedEvent($message));
            } else {
                $this->dispatchMessageCreatedEvent($message);
            }
        };

        $attachmentCount = count($attachments);
        $textMessage = $messages[$attachmentCount] ?? null;

        // Attachment hooks run before anything from this send is added to the chat.
        foreach (array_slice($messages, 0, $attachmentCount) as $message) {
            $broadcast($message);
        }

        foreach ($messages as $message) {
            $this->pushMessage($message);
        }

        if ($textMessage !== null) {
            $broadcast($textMessage);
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

    /**
     * Delete for me means any participant of the conversation  can delete the message
     * and this will hide the message from them but other participants can still access/see it
     **/
    public function deleteForMe(string $id): void
    {
        abort_unless($this->panel()->hasDeleteMessageActions(), 403);

        $messageId = decrypt($id);

        $message = Wirechat::messageModelClass()::where('id', $messageId)->firstOrFail();

        // make sure user is authenticated
        abort_unless(auth()->check(), 401);

        // make sure user belongs to conversation from the message
        // We are checking the $message->conversation for extra security because the param might be tempered with
        abort_unless($this->auth->belongsToConversation($message->conversation), 403);
        abort_unless((string) $message->conversation_id === (string) $this->conversation->getKey(), 403);

        abort_unless(Access::message($this->auth, 'deleteForMe', $message, $this->conversation, $this->authParticipant), 403);

        // remove message from collection
        $this->removeMessage($message);

        // dispatch event 'refresh ' to chatlist
        $this->dispatch('refresh')->to('wirechat.chats');

        // delete For $user
        $message->deleteFor($this->auth);
    }

    /**
     * Delete for eveyone means only owner of messages &  participant of the conversation  can delete the message
     * and this will completely delete the message from the database
     * Unless it has a foreign key child or parent :then it i will be soft deleted
     **/
    public function deleteForEveryone(string $id): void
    {
        abort_unless($this->panel()->hasDeleteMessageActions(), 403);

        $messageId = decrypt($id);

        $message = Wirechat::messageModelClass()::where('id', $messageId)->firstOrFail();
        $authParticipant = $this->conversation->participant($this->auth);

        // make sure user is authenticated

        abort_unless(auth()->check(), 401);

        // Only messages of the open conversation: the events and the list below belong to it.
        abort_unless((string) $message->conversation_id === (string) $this->conversation->getKey(), 403);

        // make sure user owns message OR allow if is admin in group
        abort_unless(Access::message($this->auth, 'deleteForEveryone', $message, $this->conversation, $authParticipant), 403);

        // make sure user belongs to conversation from the message
        // We are checking the $message->conversation for extra security because the  might be tempered with
        abort_unless($this->auth->belongsToConversation($message->conversation), 403);

        // remove message from collection
        $this->removeMessage($message);

        // dispatch event 'refresh ' to chatlist
        $this->dispatch('refresh')->to('wirechat.chats');

        try {
            MessageDeleted::dispatch($message, $this->panel()->getId());

            if ($this->conversation->isPrivate() && $this->conversation->hasActiveMessageRequest()) {
                $messageRequest = $this->conversation->pendingMessageRequests()->first();
                $recipient = $messageRequest?->recipient;
                if ($recipient) {
                    broadcast(new NotifyParticipant($recipient, $message, $this->panel()->getId()));
                }
            }
        } catch (\Throwable $th) {
            Log::error($th->getMessage());
        }
        // event(new MessageDeleted($message,$this->conversation));
        // broadcast(new MessageDeleted($message,$this->conversation))->toOthers();
        // if message has reply then only soft delete it
        if ($message->hasReply()) {

            // delete message from database
            $message->delete();
        } else {

            // else Force delete message from database
            $message->forceDelete();
        }
    }

    /**
     * Download the attachment of a message from its actions menu.
     */
    #[Renderless]
    public function downloadMessageAttachment(string $id): StreamedResponse
    {
        abort_unless(auth()->check(), 401);
        abort_unless($this->panel()->hasDownloadAttachmentAction(), 403);

        $attachment = $this->resolveActionableMessage($id)->attachment;

        abort_if($attachment === null, 404);

        return $this->completeDownload((int) $attachment->getKey());
    }

    public function startEditingMessage(string $id): void
    {
        $message = $this->resolveEditableMessage($id);

        $this->resetErrorBag('editBody');
        $this->editingMessageId = (int) $message->getKey();
        $this->editBody = (string) $message->body;
    }

    public function cancelEditingMessage(): void
    {
        $this->resetErrorBag('editBody');
        $this->editingMessageId = null;
        $this->editBody = '';
    }

    /**
     * Save the message opened with startEditingMessage().
     */
    public function updateMessage(): void
    {
        abort_unless($this->editingMessageId !== null, 404);

        $message = $this->resolveEditableMessage(encrypt($this->editingMessageId));

        $this->validate(['editBody' => 'required|string|max:'.$this->panel()->getMaxMessageLength()]);

        if ($this->editBody === (string) $message->body) {
            $this->cancelEditingMessage();

            return;
        }

        $this->rateLimit();

        // While a request is pending, new text counts like a new message.
        $request = $this->conversation->pendingRequestLimiting($this->auth, $this->panel());

        if ($request && ! $this->reservePendingSlots($request, 1)) {
            return;
        }

        try {
            abort_unless($message->editBody($this->editBody), 500);
        } catch (\Throwable $failure) {
            $request?->releasePendingMessages(1);

            throw $failure;
        }

        $this->cancelEditingMessage();
        $this->syncLoadedMessage($message);
        $this->dispatch('refresh')->to('wirechat.chats');
        $this->broadcastMessageChange(new MessageUpdated($message, $this->panel()->getId()));
    }

    /**
     * Add, replace or (when the same emoji is chosen again) remove the user's reaction.
     */
    public function reactToMessage(string $id, string $emoji): void
    {
        abort_unless(auth()->check(), 401);
        abort_unless($this->panel()->hasMessageReactions(), 403);

        $message = $this->resolveActionableMessage($id);
        $participant = $this->resolvePostingParticipant();

        abort_unless(in_array($emoji, $this->panel()->getReactionEmojis(), true), 422);

        $this->rateLimit();

        $key = ['message_id' => $message->getKey(), 'participant_id' => $participant->getKey()];
        $reactionModel = Wirechat::messageReactionModelClass();
        $existing = $reactionModel::query()->where($key)->first();

        // Compared in PHP: some database collations treat different emojis as equal.
        if ($existing?->emoji === $emoji) {
            $existing->delete();
        } else {
            $reactionModel::query()->updateOrCreate($key, ['emoji' => $emoji]);
        }

        $this->syncLoadedMessage($message);
        $this->broadcastMessageChange(new MessageReactionUpdated($message, $this->panel()->getId()));
    }

    /**
     * Another participant edited or reacted to a message.
     */
    public function refreshChangedMessage($event): void
    {
        if (($event['message']['conversation_id'] ?? null) != $this->conversation->id || ! $this->restoreAccessibleConversation()) {
            return;
        }

        $message = $this->conversation->messages()->find($event['message']['id'] ?? null);

        if (! $message instanceof Message) {
            return;
        }

        $this->syncLoadedMessage($message);
        $this->dispatch('refresh')->to('wirechat.chats');
    }

    /**
     * Whether the user may currently write to this conversation.
     */
    public function canPostMessages(?Participant $participant = null): bool
    {
        $participant ??= $this->authParticipant;

        if (! $participant instanceof Participant) {
            return false;
        }

        // Browsers can call this with any participant id: only answer about the user here.
        if ((string) $participant->conversation_id !== (string) $this->conversation->getKey()
            || (string) $participant->participantable_id !== (string) $this->auth?->getKey()
            || $participant->participantable_type !== $this->auth->getMorphClass()) {
            return false;
        }

        if ($this->conversation->isPrivate()) {
            return $this->canSendMessage();
        }

        if ($this->conversation->isGroup()) {
            return (bool) $this->conversation->group?->allowsMembersToSendMessages() || $participant->isAdmin();
        }

        return true;
    }

    /**
     * A message of this conversation that the user can currently see.
     */
    private function resolveActionableMessage(string $id): Message
    {
        abort_unless(auth()->check(), 401);
        abort_unless($this->auth->canAccessWirechatPanel($this->panel()), 403);
        abort_unless($this->auth->belongsToConversation($this->conversation), 403);

        /** @var Message $message */
        $message = $this->conversation->messages()->whereKey(decrypt($id))->firstOrFail();

        return $message;
    }

    private function resolvePostingParticipant(): Participant
    {
        $participant = $this->conversation->participant($this->auth);

        abort_unless($participant !== null && $this->canPostMessages($participant), 403);

        // Honour a host policy that stops this user from writing here.
        abort_unless(Access::conversation($this->auth, 'sendMessage', $this->conversation, $participant, $this->receiver instanceof Model ? $this->receiver : null), 403);

        return $participant;
    }

    private function resolveEditableMessage(string $id): Message
    {
        abort_unless(auth()->check(), 401);
        abort_unless($this->panel()->hasEditMessageAction(), 403);

        $message = $this->resolveActionableMessage($id);
        $this->resolvePostingParticipant();

        abort_unless($message->ownedBy($this->auth), 403);
        abort_if($message->isAttachment() || blank($message->body), 403);

        return $message;
    }

    /**
     * Bring the rendered copies of a changed message up to date.
     */
    private function syncLoadedMessage(Message $message): void
    {
        $fresh = $this->conversation->messages()
            ->with($this->messageRelations())
            ->find($message->getKey());

        if (! $fresh instanceof Message) {
            return;
        }

        $this->loadedMessages = collect($this->loadedMessages)->map(
            fn ($group) => new EloquentCollection(collect($group)->map(function (Message $loaded) use ($fresh) {
                if ($loaded->is($fresh)) {
                    return $fresh;
                }

                if ((int) $loaded->reply_id === (int) $fresh->getKey()) {
                    $loaded->setRelation('parent', $fresh);
                }

                return $loaded;
            })->values()->all())
        );

        if ($this->replyMessage instanceof Message && $this->replyMessage->is($fresh)) {
            $this->replyMessage = $fresh->withoutRelations();
        }
    }

    private function broadcastMessageChange(object $event): void
    {
        if ($this->conversation->isSelf()) {
            return;
        }

        // Broadcasting services may be unreachable; the change itself is already saved.
        try {
            broadcast($event)->toOthers();
        } catch (\Throwable $th) {
            Log::error($th->getMessage());
        }
    }

    private function messageGroupKey(Message $message): string
    {
        return Helper::formatChatDate($message->created_at);
    }

    // helper to push message to loadedMessages
    private function pushMessage(Message $message)
    {
        if ($this->flattenLoadedMessages()->contains(fn (Message $loaded) => (string) $loaded->getKey() === (string) $message->getKey())) {
            return;
        }

        // After a jump into history the window does not reach the newest messages:
        // appending there would leave a gap that loading newer can no longer fill.
        if ($this->canLoadNewer) {
            $this->anchorId = null;
            $this->loadLatestWindow();
            // Whatever arrived while reading history is on screen now.
            $this->conversation->markAsRead();

            return;
        }

        $groupKey = $this->messageGroupKey($message);

        // Ensure loadedMessages is a Collection
        $this->loadedMessages = collect($this->loadedMessages);

        // Use tap to create a new group if it doesn’t exist, then push the message
        $group = $this->loadedMessages->get($groupKey, new EloquentCollection);
        $group->push($message);
        $this->loadedMessages->put($groupKey, new EloquentCollection($group->values()->all()));

        $flat = $this->flattenLoadedMessages();
        $this->syncCursorsFromFlat($flat);
        $this->syncCanLoadFlags();
    }

    private function reloadLoadedWindow(): void
    {
        $loaded = $this->flattenLoadedMessages();
        $oldest = $loaded->first();

        if (! $oldest instanceof Message) {
            $this->loadMessages();

            return;
        }

        // Keep the loaded history and catch up one page at a time.
        $messages = $this->conversation->messages()
            ->with($this->messageRelations())
            ->where(function (Builder $query) use ($oldest): void {
                $query->where('created_at', '>', $oldest->created_at)
                    ->orWhere(function (Builder $query) use ($oldest): void {
                        $query->where('created_at', $oldest->created_at)
                            ->where('id', '>=', $oldest->id);
                    });
            })
            ->orderBy('created_at')
            ->orderBy('id')
            ->take($loaded->count() + $this->chunk)
            ->get();

        $this->setLoadedMessagesFromFlat($messages);
        $this->syncCursorsFromFlat($messages);
        $this->syncCanLoadFlags();
    }

    private function setLoadedMessagesFromFlat($messages): void
    {
        $this->loadedMessages = collect($messages)
            ->groupBy(fn (Message $message) => $this->messageGroupKey($message))
            ->map(fn ($group) => new EloquentCollection(collect($group)->values()->all()));
    }

    private function flattenLoadedMessages()
    {
        return collect($this->loadedMessages)->flatten(1)->values();
    }

    private function prependLoadedMessages($messages): void
    {
        $olderGroups = $messages
            ->groupBy(fn ($m) => $this->messageGroupKey($m))
            ->map(fn ($group) => new EloquentCollection(collect($group)->values()->all()));

        $currentGroups = collect($this->loadedMessages);
        $merged = collect();

        foreach ($olderGroups as $groupKey => $olderGroup) {
            if ($currentGroups->has($groupKey)) {
                $currentGroup = collect($currentGroups->get($groupKey));

                $merged->put($groupKey, new EloquentCollection(
                    $olderGroup->concat($currentGroup)->values()->all()
                ));

                continue;
            }

            $merged->put($groupKey, $olderGroup);
        }

        foreach ($currentGroups as $groupKey => $currentGroup) {
            if ($merged->has($groupKey)) {
                continue;
            }

            $merged->put($groupKey, $currentGroup);
        }

        $this->loadedMessages = $merged;
    }

    private function appendLoadedMessages($messages): void
    {
        $newerGroups = $messages
            ->groupBy(fn ($m) => $this->messageGroupKey($m))
            ->map(fn ($group) => new EloquentCollection(collect($group)->values()->all()));

        $currentGroups = collect($this->loadedMessages);

        foreach ($newerGroups as $groupKey => $newerGroup) {
            if ($currentGroups->has($groupKey)) {
                $currentGroup = collect($currentGroups->get($groupKey));

                $currentGroups->put($groupKey, new EloquentCollection(
                    $currentGroup->concat($newerGroup)->values()->all()
                ));

                continue;
            }

            $currentGroups->put($groupKey, $newerGroup);
        }

        $this->loadedMessages = $currentGroups;
    }

    private function syncCursorsFromFlat($messages): void
    {
        $messages = collect($messages);
        $oldest = $messages->first();
        $newest = $messages->last();

        if (! $oldest || ! $newest) {
            $this->olderCreatedAt = null;
            $this->olderId = null;
            $this->newerCreatedAt = null;
            $this->newerId = null;

            return;
        }

        $this->olderCreatedAt = $oldest->created_at->toDateTimeString();
        $this->olderId = $oldest->id;
        $this->newerCreatedAt = $newest->created_at->toDateTimeString();
        $this->newerId = $newest->id;
    }

    private function syncCanLoadFlags(): void
    {
        $flat = $this->flattenLoadedMessages();
        $oldest = $flat->first();
        $newest = $flat->last();

        if (! $oldest || ! $newest) {
            $this->canLoadOlder = false;
            $this->canLoadNewer = false;
            $this->canLoadMore = false;

            return;
        }

        $this->canLoadOlder = $this->conversation->messages()
            ->where(function (Builder $query) use ($oldest): void {
                $query->where('created_at', '<', $oldest->created_at)
                    ->orWhere(function (Builder $query) use ($oldest): void {
                        $query->where('created_at', '=', $oldest->created_at)
                            ->where('id', '<', $oldest->id);
                    });
            })
            ->exists();

        $this->canLoadNewer = $this->conversation->messages()
            ->where(function (Builder $query) use ($newest): void {
                $query->where('created_at', '>', $newest->created_at)
                    ->orWhere(function (Builder $query) use ($newest): void {
                        $query->where('created_at', '=', $newest->created_at)
                            ->where('id', '>', $newest->id);
                    });
            })
            ->exists();

        $this->canLoadMore = $this->canLoadOlder;
    }

    public function loadLatestWindow(): void
    {
        if (! $this->canStillRead()) {
            return;
        }

        $messages = $this->conversation->messages()
            ->with($this->messageRelations())
            ->orderBy('created_at', 'desc')
            ->orderBy('id', 'desc')
            ->take($this->chunk)
            ->get()
            ->reverse();

        $this->setLoadedMessagesFromFlat($messages);
        $this->syncCursorsFromFlat($messages);
        $this->syncCanLoadFlags();
    }

    /**
     * Hydrate conversations in Livewire.
     *
     * This method is triggered during Livewire hydration to ensure that
     * loadedMessages relationships are eagerloaded during state change
     *
     * @return void
     */
    public function hydrateLoadedMessages()
    {
        $this->loadedMessages = collect($this->loadedMessages)
            ->map(fn ($group) => new EloquentCollection(collect($group)->filter()->values()->all()))
            ->filter(fn (EloquentCollection $group) => $group->isNotEmpty());

        // One load for all days, not one per day. The groups hold the same instances.
        (new EloquentCollection($this->flattenLoadedMessages()->all()))->loadMissing($this->messageRelations());
    }

    /**
     * Relations the message list renders. Reactions are only queried when the
     * panel enables them, so installs without that table keep working.
     *
     * @return array<int, string>
     */
    protected function messageRelations(): array
    {
        $relations = ['participant.participantable', 'parent.participant.participantable', 'parent.attachment', 'attachment'];

        if ($this->panel()?->hasMessageReactions()) {
            $relations[] = 'reactions.participant.participantable';
        }

        return $relations;
    }

    // Method to remove method from collection
    private function removeMessage(Message $message)
    {

        $groupKey = $this->messageGroupKey($message);

        // Remove the message from the correct group
        if ($this->loadedMessages->has($groupKey)) {
            $remainingMessages = collect($this->loadedMessages[$groupKey])->reject(function ($loadedMessage) use ($message) {
                return $loadedMessage->id == $message->id;
            })->values();

            // Optionally, remove the group if it's empty
            if ($remainingMessages->isEmpty()) {
                $this->loadedMessages->forget($groupKey)->values();
            } else {
                $this->loadedMessages[$groupKey] = new EloquentCollection($remainingMessages->all());
            }

            $flat = $this->flattenLoadedMessages();
            $this->syncCursorsFromFlat($flat);
            $this->syncCanLoadFlags();
        }
    }

    // used to broadcast message sent to receiver
    protected function dispatchMessageCreatedEvent(Message $message): void
    {

        // Dont dispatch if it is a selfConversation

        if ($this->conversation->isSelf()) {

            return;
        }

        // send broadcast message only to others
        // we add try catch to avoid runtime error when broadcasting services are not connected
        // todo create a job to broadcast multiple messages
        try {
            // event(new BroadcastMessageEvent($message,$this->conversation));

            // !remove the receiver from the messageCreated and add it to the job instead
            // !also do not forget to exlude auth user or message owner from particpants
            // todo: maybe also broadcast for self conversation , incase user is using multiple devices
            // sleep(3);
            broadcast(new MessageCreated($message, $this->panel()->getId()))->toOthers();

            // notify participants if conversation is NOT self
            $isSelf = $this->conversation->isSelf();
            /** @var bool $isSelf */
            if (! $isSelf) {
                if ($this->conversation->isPrivate() && $this->conversation->hasActiveMessageRequest()) {
                    // Recipient is not a participant yet, so NotifyParticipants job would find nobody.
                    // Fetch the pending request and notify the recipient directly.
                    $messageRequest = $this->conversation->pendingMessageRequests()->first();
                    $recipient = $messageRequest?->recipient;
                    if ($recipient) {
                        broadcast(new NotifyParticipant($recipient, $message, $this->panel()->getId()));
                    }
                } else {
                    NotifyParticipants::dispatch($this->conversation, $message, $this->panel);
                }
            }
        } catch (\Throwable $th) {

            Log::error($th->getMessage());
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

        try {
            $message = Wirechat::messageModelClass()::create([
                'conversation_id' => $this->conversation->id,
                'participant_id' => $this->authParticipant->getKey(),
                'body' => '❤️',
                'type' => MessageType::TEXT,
            ]);
        } catch (\Throwable $failure) {
            $request?->releasePendingMessages(1);

            throw $failure;
        }

        // update the conversation model - for sorting in chatlist
        $this->conversation->updated_at = now();
        $this->conversation->save();

        // push the message
        $this->pushMessage($message);

        // dispatch event 'refresh ' to chatlist
        $this->dispatch('refresh')->to('wirechat.chats');

        // scroll to bottom
        $this->dispatch('scroll-bottom');

        // dispatch event
        $this->dispatchMessageCreatedEvent($message);
    }

    #[On('open-attachment')]
    public function jumpToMessage(int $messageId): void
    {
        // Who may read the chat, which includes the recipient of a pending request.
        abort_unless(Access::viewChat($this->auth, $this->conversation), 403);
        abort_unless($this->auth->canAccessWirechatPanel($this->panel()), 403);

        $flat = $this->flattenLoadedMessages();

        if ($flat->contains(fn (Message $message) => $message->id === $messageId)) {
            $this->anchorId = $messageId;
            $this->dispatch('scroll-to-message', id: $messageId);

            return;
        }

        /** @var Message $anchor */
        $anchor = $this->conversation->messages()
            ->with($this->messageRelations())
            ->whereKey($messageId)
            ->firstOrFail();

        $before = $this->conversation->messages()
            ->with($this->messageRelations())
            ->where(function (Builder $query) use ($anchor): void {
                $query->where('created_at', '<', $anchor->created_at)
                    ->orWhere(function (Builder $query) use ($anchor): void {
                        $query->where('created_at', '=', $anchor->created_at)
                            ->where('id', '<', $anchor->id);
                    });
            })
            ->orderBy('created_at', 'desc')
            ->orderBy('id', 'desc')
            ->take($this->chunk)
            ->get()
            ->reverse();

        $after = $this->conversation->messages()
            ->with($this->messageRelations())
            ->where(function (Builder $query) use ($anchor): void {
                $query->where('created_at', '>', $anchor->created_at)
                    ->orWhere(function (Builder $query) use ($anchor): void {
                        $query->where('created_at', '=', $anchor->created_at)
                            ->where('id', '>', $anchor->id);
                    });
            })
            ->orderBy('created_at', 'asc')
            ->orderBy('id', 'asc')
            ->take($this->chunk)
            ->get();

        $messages = $before->concat([$anchor])->concat($after);

        $this->anchorId = $anchor->id;

        $this->setLoadedMessagesFromFlat($messages);
        $this->syncCursorsFromFlat($messages);
        $this->syncCanLoadFlags();

        $this->dispatch('scroll-to-message', id: $anchor->id);
    }

    public function loadOlder(): void
    {
        if (! $this->canStillRead()) {
            return;
        }

        if (! $this->canLoadOlder || ! $this->olderCreatedAt || ! $this->olderId) {
            return;
        }

        $older = $this->conversation->messages()
            ->with($this->messageRelations())
            ->where(function (Builder $query): void {
                $query->where('created_at', '<', $this->olderCreatedAt)
                    ->orWhere(function (Builder $query): void {
                        $query->where('created_at', '=', $this->olderCreatedAt)
                            ->where('id', '<', $this->olderId);
                    });
            })
            ->orderBy('created_at', 'desc')
            ->orderBy('id', 'desc')
            ->take($this->chunk)
            ->get()
            ->reverse();

        if ($older->isEmpty()) {
            $this->canLoadOlder = false;
            $this->canLoadMore = false;
            $this->dispatch('older-loaded');

            return;
        }

        $this->prependLoadedMessages($older);

        $flat = $this->flattenLoadedMessages();
        $this->syncCursorsFromFlat($flat);
        $this->syncCanLoadFlags();
        $this->dispatch('older-loaded');
    }

    public function loadNewer(): void
    {
        if (! $this->canStillRead()) {
            return;
        }

        if (! $this->canLoadNewer || ! $this->newerCreatedAt || ! $this->newerId) {
            return;
        }

        $newer = $this->conversation->messages()
            ->with($this->messageRelations())
            ->where(function (Builder $query): void {
                $query->where('created_at', '>', $this->newerCreatedAt)
                    ->orWhere(function (Builder $query): void {
                        $query->where('created_at', '=', $this->newerCreatedAt)
                            ->where('id', '>', $this->newerId);
                    });
            })
            ->orderBy('created_at', 'asc')
            ->orderBy('id', 'asc')
            ->take($this->chunk)
            ->get();

        if ($newer->isEmpty()) {
            $this->canLoadNewer = false;

            return;
        }

        $this->appendLoadedMessages($newer);

        $flat = $this->flattenLoadedMessages();
        $this->syncCursorsFromFlat($flat);
        $this->syncCanLoadFlags();

        // The newest message is on screen now.
        if (! $this->canLoadNewer) {
            $this->conversation->markAsRead();
            $this->dispatch('refresh')->to('wirechat.chats');
        }
    }

    // Legacy alias kept for backward compatibility.
    public function loadMore()
    {
        $this->loadOlder();
    }

    // Legacy alias kept for backward compatibility. It returns nothing: Livewire
    // sends return values to the browser, which would expose the message models.
    public function loadMessages()
    {
        $this->loadLatestWindow();
    }

    public function placeholder()
    {
        return view('wirechat::components.placeholders.chat');
    }

    public function mount($conversation = null)
    {
        $this->initializePanel($this->panel);
        $this->initializeConversation($conversation);
        $this->initializeParticipants();
        $this->syncMessageRequestState();
        $this->finalizeConversationState();
        $this->loadLatestWindow();
    }

    private function initializeConversation($conversation)
    {
        abort_unless(auth()->check(), 401);

        // Handle different input scenarios
        if ($conversation instanceof Conversation) {
            $this->conversation = $conversation;
        } elseif (is_numeric($conversation) || is_string($conversation)) {
            // Cast to integer if numeric (handles numeric strings too)
            $conversationId = $conversation;
            $this->conversation = Wirechat::conversationModelClass()::find($conversationId);

            if (! $this->conversation) {
                abort(404, __('wirechat::chat.messages.conversation_not_found')); // Custom error response
            }
        } elseif (is_null($conversation)) {
            abort(422, __('wirechat::chat.messages.conversation_id_required')); // Custom error for missing input
        } else {
            abort(422, __('wirechat::chat.messages.invalid_conversation_input')); // Handle invalid input types
        }

        // $this->conversation = Conversation::where('id', $conversation)->firstOr(fn () => abort(404));
        $this->conversationId = $this->conversation->id;
        $this->totalMessageCount = Wirechat::messageModelClass()::where('conversation_id', $this->conversation->id)->count();
        abort_unless(Access::viewChat($this->auth, $this->conversation), 403);
    }

    /**
     * Computed property for auth
     * */

    /**
     * Returns the authenticated user.
     *
     * @return Authenticatable|null
     */
    #[Computed]
    public function auth()
    {
        return auth()->user();
    }

    private function initializeParticipants()
    {
        if (in_array($this->conversation->type, [ConversationType::PRIVATE, ConversationType::SELF])) {
            $relations = ['participants.participantable'];

            if ($this->panel()->hasMessageRequests()) {
                $relations[] = 'messageRequests.sender';
                $relations[] = 'messageRequests.recipient';
            }

            $this->conversation->load($relations);
            $participants = $this->conversation->participants();

            $this->authParticipant = $participants->whereParticipantable($this->auth)->first();

            $this->receiverParticipant = $this->conversation->peerParticipant($this->auth);

            // If conversation is self then receiver is auth;
            if ($this->conversation->type == ConversationType::SELF) {
                $this->receiverParticipant = $this->authParticipant;
            }

            $this->receiver = $this->conversation->displayPeer($this->auth);

        } else {
            $this->authParticipant = Wirechat::participantModelClass()::where('conversation_id', $this->conversation->id)->whereParticipantable($this->auth)->first();
            $this->receiver = null;
        }
    }

    public function finalizeConversationState()
    {

        $this->conversation->markAsRead();

        if ($this->authParticipant) {

            $this->authParticipant->update(['last_active_at' => now()]);

            // If has deletd Conversation and Deletion has expired
            if ($this->authParticipant->hasDeletedConversation(true) == false) {
                $this->authParticipant->update(['conversation_deleted_at' => null]);
            }
        }
    }

    /**
     * Resolve a click on an in-message group invite link.
     *
     * The blade renders the link param via `encrypt()`, so the raw invite URL
     * is never exposed in `wire:click` attributes — only ciphertext bound to
     * this app key. We decrypt, validate the resulting URL is for the current
     * panel, then resolve the invite as usual.
     *
     * Outcomes:
     * - Already a member → open chat (widget) or redirect to it (non-widget).
     * - Not a member → open the lobby modal with the resolved invite token.
     */
    public function handleOpenChat(string $link): mixed
    {
        abort_unless(auth()->check(), 401);

        $this->handleOpenChatRateLimit();

        $panel = $this->panel();

        abort_if($panel === null || ! $panel->hasGroupInvitations(), 404);

        $token = $this->extractInviteToken($link);

        abort_if($token === null, 404);

        /** @var Invite|null $invite */
        $invite = Wirechat::inviteModelClass()::query()
            ->where('panel_id', $panel->getId())
            ->where('token', $token)
            ->with('inviteable.conversation')
            ->first();

        abort_if($invite === null, 404);
        abort_unless($invite->isActive(), 410);

        $group = $invite->inviteable;

        abort_unless($group instanceof Group, 404);

        /** @var Conversation $conversation */
        $conversation = $group->conversation;

        if ($this->auth->belongsToConversation($conversation)) {
            if ($this->isWidget()) {
                $this->openChat($conversation->id);

                return null;
            }

            return $this->navigateToChat($conversation->id);
        }

        // Non-member: surface the lobby directly. The public preview page is
        // only needed for cold-start entries (browser nav from outside the app).
        // Note: dispatch via the JS bridge (matching the rest of the codebase's
        // `Livewire.dispatch(...)` pattern) so the global Modal listener — which
        // is registered by `@wirechatAssets` on the host layout — actually
        // catches it. PHP `$this->dispatch` does not consistently propagate
        // across the parent/child boundary used by the modal stack.
        $payload = json_encode([
            'component' => 'wirechat.chat.group.join.lobby',
            'arguments' => [
                'token' => $token,
                'panel' => $panel->getId(),
                'widget' => $this->isWidget(),
            ],
        ], JSON_THROW_ON_ERROR);

        $this->js("Livewire.dispatch('openWirechatModal', {$payload})");

        return null;
    }

    /**
     * Decrypt the link payload (rendered server-side via `encrypt()`),
     * then pull a wirechat invite token out of either a full URL or a
     * bare token. Tampered or non-invite payloads return null so the
     * caller can `abort(404)` without leaking what failed.
     */
    protected function extractInviteToken(string $link): ?string
    {
        try {
            $link = decrypt($link);
        } catch (\Throwable) {
            return null;
        }

        if (! is_string($link)) {
            return null;
        }

        $link = trim($link);

        if ($link === '' || strlen($link) > 2048) {
            return null;
        }

        // Bare token form (no slashes / scheme). Match the route regex so we
        // never resolve tokens that the public invite route itself would 404.
        if (preg_match('~^[A-Za-z0-9]{16,64}$~', $link)) {
            return $link;
        }

        $path = parse_url($link, PHP_URL_PATH);

        if (! is_string($path) || $path === '') {
            return null;
        }

        if (preg_match('~/invites/(?P<token>[A-Za-z0-9]{16,64})$~', $path, $matches)) {
            return $matches['token'];
        }

        return null;
    }

    protected function handleOpenChatRateLimit(): void
    {
        $key = 'wirechat-open-chat:'.auth()->user()?->getMorphClass().':'.auth()->id();
        $perMinute = 60;

        if (RateLimiter::tooManyAttempts($key, $perMinute)) {
            abort(429, __('wirechat::chat.messages.rate_limit'));
        }

        RateLimiter::increment($key);
    }

    protected function syncMessageRequestState(): void
    {
        $this->canRespondToMessageRequest = false;
        $this->hasPendingOutgoingMessageRequest = false;

        if (! $this->panel()->hasMessageRequests() || ! $this->conversation->isPrivate()) {
            return;
        }

        $this->canRespondToMessageRequest = ! $this->authParticipant
            && $this->conversation->hasPendingMessageRequestFor($this->auth);

        $this->hasPendingOutgoingMessageRequest = (bool) $this->authParticipant
            && $this->receiverParticipant === null
            && $this->conversation->hasPendingMessageRequestFrom($this->auth);
    }

    public function canSendMessage(): bool
    {
        if (! $this->conversation?->isPrivate() || ! $this->receiver instanceof Model) {
            return true;
        }

        return (bool) $this->auth?->canSendMessageTo($this->receiver);
    }

    public function resyncConversation(): void
    {
        $this->refreshConversationContext($this->anchorId === null);
    }

    protected function refreshConversationContext(bool $reloadMessages = false): void
    {
        if (! $this->restoreAccessibleConversation()) {
            return;
        }

        $this->initializeParticipants();
        $this->syncMessageRequestState();

        if ($reloadMessages) {
            $this->totalMessageCount = $this->conversation->messages()->count();
            $this->reloadLoadedWindow();
            $this->conversation->markAsRead();
            $this->dispatch('refresh')->to(Chats::class);
        } else {
            $this->syncCanLoadFlags();
        }
    }

    /**
     * Whether messages may still be loaded into an open chat. A user who lost
     * access is sent back to the chat list.
     */
    private function canStillRead(): bool
    {
        return Access::viewChat($this->auth, $this->conversation) || $this->restoreAccessibleConversation();
    }

    private function restoreAccessibleConversation(): bool
    {
        $this->initializePanel($this->panel);

        $conversation = Wirechat::conversationModelClass()::find($this->conversationId ?? $this->conversation?->getKey());
        $user = $this->auth;
        $panel = $this->panel();

        if (! $conversation || ! $panel || ! $user || ! $user->canAccessWirechatPanel($panel)
            || ! Access::viewChat($user, $conversation)) {
            $this->skipRender();
            $this->handleComponentTermination(
                redirectRoute: $panel?->chatsUrl(),
                events: [
                    'close-chat',
                    Chats::class => 'refresh',
                ]
            );

            return false;
        }

        $this->conversation = $conversation;

        return true;
    }

    public function acceptMessageRequest(): void
    {
        abort_unless(auth()->check(), 401);
        abort_unless($this->panel()->hasMessageRequests(), 404);
        abort_unless($this->canRespondToMessageRequest, 403);

        $request = $this->conversation->pendingMessageRequestFor($this->auth);
        $sender = $request?->sender;

        $this->conversation->acceptMessageRequestFor($this->auth, $this->auth);
        // Accepted by now: a lock on the list order alone must not read as "nothing happened".
        rescue(fn () => $this->conversation->touch());

        if ($sender instanceof Model) {
            event(new MessageRequestUpdated($sender, $this->conversation->id, MessageRequestStatus::ACCEPTED, $this->panel()->getId()));
        }

        $this->refreshConversationContext();
        $this->dispatch('refresh')->to(Chats::class);
        $this->dispatch('wirechat-toast', type: ToastType::Success->value, message: __('wirechat::chat.message_request.messages.accepted'));
    }

    public function dismissMessageRequest()
    {
        abort_unless(auth()->check(), 401);
        abort_unless($this->panel()->hasMessageRequests(), 404);
        abort_unless($this->canRespondToMessageRequest, 403);

        $request = $this->conversation->pendingMessageRequestFor($this->auth);
        $sender = $request?->sender;
        $conversationId = $this->conversation->id;

        // Null when another tab accepted or dismissed it first.
        abort_if(
            $this->conversation->dismissMessageRequestFor($this->auth, $this->auth) === null,
            404,
            __('wirechat::errors.request_not_found'),
        );

        if ($sender instanceof Model) {
            event(new MessageRequestUpdated($sender, $conversationId, MessageRequestStatus::DISMISSED, $this->panel()->getId()));
        }

        $this->dispatch('wirechat-toast', type: ToastType::Success->value, message: __('wirechat::chat.message_request.messages.dismissed'));

        return $this->handleComponentTermination(
            redirectRoute: $this->panel()->chatsUrl(),
            events: [
                'close-chat',
                Chats::class => 'refresh',
            ]
        );
    }

    public function handleMessageRequestUpdated($event)
    {
        if (! $this->panel()->hasMessageRequests()) {
            return;
        }

        $myConversationId = $this->conversationId ?? $this->conversation?->id;

        if ((string) ($event['conversation_id'] ?? '') !== (string) $myConversationId) {
            $this->skipRenderForIgnoredEvent();

            return;
        }

        if (($event['status'] ?? null) === MessageRequestStatus::DISMISSED->value) {
            return $this->handleComponentTermination(
                redirectRoute: $this->panel()->chatsUrl(),
                events: [
                    'close-chat',
                    Chats::class => 'refresh',
                ]
            );
        }

        $this->refreshConversationContext();
    }

    /**
     * Leaves the page as it is after a broadcast event that changes nothing here.
     * A typed draft may come along: the browser already shows it.
     */
    private function skipRenderForIgnoredEvent(): void
    {
        if ($this->requestIsSingleCall(allowedUpdates: ['body'])) {
            $this->skipRender();
        }
    }

    protected function toastsWhenBusy(string $methodName): bool
    {
        return in_array($methodName, ['acceptMessageRequest', 'dismissMessageRequest'], true);
    }

    public function hydrate(): void
    {
        // A reply to a message deleted elsewhere would fail every later request.
        // Restored models load on first use, so this is where a missing one shows.
        try {
            $this->replyMessage?->getKey();
        } catch (ModelNotFoundException) {
            $this->replyMessage = null;
        }

        // The user may have been removed since the last request. A deleted
        // conversation is left to the action: a dismissed request redirects itself.
        $this->initializePanel($this->panel);
        $conversation = Wirechat::conversationModelClass()::find($this->conversationId);

        if ($conversation && ! Access::viewChat($this->auth, $conversation)) {
            $this->restoreAccessibleConversation();
        }
    }

    public function render()
    {
        if ($this->conversation->isGroup()) {
            $this->liveSignature = $this->currentLiveSignature();
        }

        return view('wirechat::livewire.chat.chat');
    }

    /** @see ComponentViewData */
    protected function wirechatViewData(array $data): array
    {
        return ['hasEmojiPicker' => $this->panel()->hasEmojiPicker()];
    }

    protected function liveScopes(): array
    {
        if (! $this->conversation->isGroup()) {
            return [];
        }

        $requests = $this->reviewsJoinRequests($this->conversation->group, $this->authParticipant) ? ['join-requests'] : [];

        return ['conversation' => ['info', 'members', 'permissions', ...$requests]];
    }

    protected function liveTypedProperties(): array
    {
        return ['body', 'editBody'];
    }

    /** resyncConversation() already runs after a reconnect. */
    protected function syncsAfterReconnect(): bool
    {
        return false;
    }

    /**
     * The whole chat is one render, so it is skipped unless what the header,
     * composer or message actions show has changed for this user.
     */
    protected function applyLiveState(array $scopes): void
    {
        if (! $this->restoreAccessibleConversation()) {
            return;
        }

        $this->initializeParticipants();

        if (in_array('join-requests', $scopes, true)) {
            $this->announceJoinRequests();
        }

        if ($this->liveSignature === $this->currentLiveSignature() && $this->requestIsSingleCall('syncLiveState', $this->liveTypedProperties())) {
            $this->skipRender();
        }
    }

    /** Uses relations the view loads anyway, so a render costs no query more. */
    private function currentLiveSignature(): string
    {
        $group = $this->conversation->group;

        return md5((string) json_encode([
            $group?->getAttributes(),
            $group?->cover?->url,
            $this->authParticipant?->role,
        ]));
    }

    /** The banner keeps its count in the browser, so it is told, not rendered. */
    private function announceJoinRequests(): void
    {
        $group = $this->conversation->group;

        if (! $group || ! $this->reviewsJoinRequests($group, $this->authParticipant)) {
            return;
        }

        // The header's rule: nothing to review while approval is off.
        $count = $group->requiresInviteApproval() ? $group->pendingJoinRequests()->count() : 0;

        $this->dispatch(
            'wirechat-join-requests-banner-updated',
            conversationId: $this->conversation->id,
            count: $count,
            summary: trans_choice('wirechat::chat.group.join.requests.labels.summary', $count, ['count' => $count]),
            latestRequestId: $count > 0 ? $group->pendingJoinRequests()->latest('id')->value('id') : 0,
        );
    }
}
