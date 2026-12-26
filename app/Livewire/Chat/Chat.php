<?php

namespace Wirechat\Wirechat\Livewire\Chat;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Contracts\Cache\LockProvider;
use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Js;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use League\Flysystem\FilesystemException;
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
use Wirechat\Wirechat\Livewire\Concerns\ChecksUploadProperties;
use Wirechat\Wirechat\Livewire\Concerns\HandlesWirechatActionErrors;
use Wirechat\Wirechat\Livewire\Concerns\HasPanel;
use Wirechat\Wirechat\Livewire\Concerns\InteractsWithAttachmentDownloads;
use Wirechat\Wirechat\Livewire\Concerns\InteractsWithUI;
use Wirechat\Wirechat\Livewire\Concerns\ReceivesLiveUpdates;
use Wirechat\Wirechat\Livewire\Concerns\RechecksOpenChat;
use Wirechat\Wirechat\Livewire\Concerns\Widget;
use Wirechat\Wirechat\Models\Attachment;
use Wirechat\Wirechat\Models\Conversation;
use Wirechat\Wirechat\Models\Group;
use Wirechat\Wirechat\Models\Invite;
use Wirechat\Wirechat\Models\Message;
use Wirechat\Wirechat\Models\MessageRequest;
use Wirechat\Wirechat\Models\Participant;
use Wirechat\Wirechat\Queries\MessageHistory;
use Wirechat\Wirechat\Support\Access;
use Wirechat\Wirechat\Support\AttachmentMeta;
use Wirechat\Wirechat\Support\Enums\ToastType;
use Wirechat\Wirechat\Support\MessageDelivery;
use Wirechat\Wirechat\Support\MessageWindow;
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
    use ChecksUploadProperties;
    use HandlesWirechatActionErrors;
    use HasPanel;
    use InteractsWithAttachmentDownloads;
    use InteractsWithUI;
    use ReceivesLiveUpdates;
    use RechecksOpenChat;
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

    #[Locked]
    public bool $canLoadOlder = false;

    #[Locked]
    public bool $canLoadNewer = false;

    /** @var array{string, int}|null Start of the contiguous range evicted before this window. */
    #[Locked]
    public ?array $evictedOlderFrom = null;

    /** @var array{string, int}|null End of the contiguous range evicted after this window. */
    #[Locked]
    public ?array $evictedNewerThrough = null;

    /** @var array{string, int}|null Furthest (created_at, id) fetched in this chat, even after eviction. */
    #[Locked]
    public ?array $latestLoadedCursor = null;

    #[Locked]
    public bool $hasUnfetchedTail = false;

    // A client hint to hold the current view. It grants no access to messages.
    public bool $readingHistory = false;

    #[Locked]
    public ?int $pendingReadId = null;

    #[Locked]
    public ?string $olderCreatedAt = null;

    #[Locked]
    public ?int $olderId = null;

    #[Locked]
    public ?string $newerCreatedAt = null;

    #[Locked]
    public ?int $newerId = null;

    #[Locked]
    public ?int $anchorId = null;

    private bool $windowChanged = false;

    private ?int $incomingMessageId = null;

    private bool $conversationUnavailable = false;

    private bool $readAccessChecked = false;

    #[Locked]
    public $totalMessageCount;

    public array $media = [];

    public array $files = [];

    private bool $uploadFailed = false;

    /** A failed temporary upload replaces Livewire's entire validation bag. */
    private array $errorsBeforeUpload = [];

    /**
     * The native type keeps Model so subclasses can redeclare the property.
     *
     * @var Participant|null
     */
    #[Locked]
    public Participant|Model|null $authParticipant = null;

    #[Locked]
    public Participant|Model|null $receiverParticipant = null;

    /** @var EloquentCollection<array-key, Participant>|null Fresh for this render only. */
    private ?EloquentCollection $directParticipants = null;

    // Theme
    #[Locked]
    public $replyMessage = null;

    /** Visible rows, panel controls and group rights from the last root render. */
    #[Locked]
    public ?string $liveSignature = null;

    #[Locked]
    public bool $canRespondToMessageRequest = false;

    #[Locked]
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

        if (! $panel->hasBroadcasting()) {
            return $listeners;
        }

        $panelId = $panel->getId();
        $user = $this->auth;

        if ($user && $panel->hasMessageRequests()) {
            $encodedType = MorphClassResolver::encode($user->getMorphClass());
            $listeners["echo-private:{$panelId}.participant.{$encodedType}.{$user->getKey()},.Wirechat\\Wirechat\\Events\\MessageRequestUpdated"] = 'handleMessageRequestUpdated';
        }

        $channelName = "{$panelId}.conversation.{$this->conversationId}";
        $listeners["echo-private:{$channelName},.".MessageDeleted::class] = 'removeDeletedMessage';
        $listeners["echo-private:{$channelName},.".MessageCreated::class] = 'appendNewMessage';

        if ($panel->hasEditMessageAction()) {
            $listeners["echo-private:{$channelName},.Wirechat\\Wirechat\\Events\\MessageUpdated"] = 'refreshChangedMessage';
        }

        if ($panel->hasMessageReactions()) {
            $listeners["echo-private:{$channelName},.Wirechat\\Wirechat\\Events\\MessageReactionUpdated"] = 'refreshChangedMessage';
        }

        return $listeners;
    }

    private function eventMessageId(mixed $event): ?int
    {
        if (! is_array($event) || ! is_array($event['message'] ?? null)) {
            return null;
        }

        $message = $event['message'];
        $conversation = $message['conversation_id'] ?? null;
        $panel = $event['panel'] ?? $event['panel_id'] ?? null;
        if ((! is_int($conversation) && ! is_string($conversation))
            || (string) $conversation !== (string) $this->conversationId
            || ($panel !== null && $panel !== $this->panel)) {
            return null;
        }

        $id = $message['id'] ?? null;

        return is_int($id) || (is_string($id) && ctype_digit($id)) ? (int) $id : null;
    }

    public function removeDeletedMessage($event)
    {
        // A remote administrator may delete even the viewer's own message.
        // Hydration has already reconciled the visible window against storage.
        $id = $this->eventMessageId($event);
        if ($id === null || $this->conversationUnavailable || $this->flattenLoadedMessages()->contains('id', $id)) {
            $this->skipRenderForIgnoredEvent();

            return;
        }

        $this->dispatch('refresh')->to('wirechat.chats');
        if (! $this->windowChanged) {
            $this->skipRenderForIgnoredEvent();
        }
    }

    public function appendNewMessage($event)
    {
        $messageId = $this->eventMessageId($event);
        if ($messageId === null || $this->conversationUnavailable || $this->flattenLoadedMessages()->contains('id', $messageId)) {
            $this->skipRenderForIgnoredEvent();

            return;
        }

        $newMessage = $this->conversation->messages()->find($messageId);

        if (! $newMessage instanceof Message || $newMessage->ownedBy($this->auth)
            || ($this->olderCreatedAt !== null && [$newMessage->created_at->toDateTimeString(), $newMessage->id] < [$this->olderCreatedAt, $this->olderId])) {
            $this->skipRenderForIgnoredEvent();

            return;
        }

        // A jump can be inside the last page. An available tail alone says
        // nothing about the reader's position within that page.
        if ($this->readingHistory || $this->anchorId !== null) {
            $this->syncCanLoadFlags();
            $this->dispatch('refresh')->to('wirechat.chats');

            return;
        }

        $atEnd = ! $this->canLoadNewer;

        // Appending over messages that no event delivered would leave them off screen.
        if ($atEnd && ! $this->hasUnloadedMessagesBesides($newMessage)) {
            $this->pushMessages([$newMessage]);
            $this->dispatch('scroll-bottom');
        } else {
            $this->reloadLoadedWindow();

            if ($atEnd && ! $this->canLoadNewer) {
                $this->dispatch('scroll-bottom');
            }
        }

        $this->incomingMessageId = $messageId;
        $this->markLoadedTailRead();

        $this->dispatch('refresh')->to('wirechat.chats');
    }

    /**
     * Set replyMessage as Message Model
     *
     *  */
    public function setReply(string $id): void
    {
        abort_unless($this->panel()->hasMessageReplyAction(), 403);

        $messageId = $this->decryptClientValue($id);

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
        $this->refreshComposerPreviews();
    }

    public function removeReply()
    {
        $this->replyMessage = null;
        $this->refreshComposerPreviews();
    }

    public function resetAttachmentErrors()
    {
        $this->resetErrorBag(['media', 'media.*', 'files', 'files.*']);
        $this->refreshComposerPreviews();
    }

    public function updatedFiles(): void
    {
        $this->checkUploads('files', updated: true);
        $this->refreshComposerPreviews();
    }

    public function updatedMedia(): void
    {
        $this->checkUploads('media', updated: true);
        $this->refreshComposerPreviews();
    }

    /**
     * Keep mutations on the ordinary component request queue. In particular,
     * removeReply() also runs inside send and delete, which need a full render.
     */
    private function refreshComposerPreviews(): void
    {
        $methods = [
            'setReply', 'removeReply', 'resetAttachmentErrors', '_finishUpload', '_removeUpload',
        ];
        if (! $this->canKeepChatWindow($methods)) {
            return;
        }

        if (! $this->canPostMessages()) {
            return;
        }

        $this->renderIsland('composer-previews', with: ['onlyPreviews' => true]);
    }

    /** @param  list<string>  $methods */
    private function canKeepChatWindow(array $methods): bool
    {
        return static::class === self::class && ! $this->windowChanged && ! $this->conversationUnavailable
            && ! $this->uploadFailed && ! $this->canRespondToMessageRequest && ! $this->hasPendingOutgoingMessageRequest
            && $this->requestCanRenderIsland($methods, $this->liveTypedProperties())
            && $this->liveSignature === $this->currentLiveSignature();
    }

    /**
     * Only the shipped island opts out of the parent render. A published view
     * without this boundary still gets the entire component through render().
     */
    protected function showComposerPreviews(bool $onlyPreviews): bool
    {
        if ($onlyPreviews) {
            $this->skipRender();
        }

        return ! $this->conversationUnavailable && ! $this->canRespondToMessageRequest
            && ($this->replyMessage || $this->files || $this->media || $this->getErrorBag()->hasAny(['files', 'files.*', 'media', 'media.*']))
            && $this->canPostMessages();
    }

    /** An expired selection must neither break the preview nor send its caption alone. */
    private function checkUploads(string $field, bool $updated = false): void
    {
        if ($updated) {
            $this->resetErrorBag([$field, $field.'.*']);
        }

        $uploads = $this->{$field};
        $available = array_filter($uploads, static function ($file): bool {
            try {
                return $file instanceof TemporaryUploadedFile && $file->exists();
            } catch (FilesystemException $e) {
                report($e);

                return false;
            }
        });

        $this->{$field} = array_values($available);
        if (count($available) !== count($uploads)) {
            $this->uploadFailed = true;
            $message = __('wirechat::chat.labels.upload_failed');
            $this->addError($field, $message);
            $this->dispatch('wirechat-toast', type: ToastType::Error->value, message: $message);
        }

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

        $this->reset('media', 'files', 'body', 'replyMessage', 'anchorId');
        $this->cancelEditingMessage();
        $this->resetValidation();
        $this->totalMessageCount = 0;
        $this->setLoadedMessagesFromFlat([]);
        $this->syncCanLoadFlags();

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

        if ($this->replyMessage !== null) {
            abort_unless($this->panel()->hasMessageReplyAction()
                && Access::message($this->auth, 'reply', $this->replyMessage, $this->conversation, $this->authParticipant), 403);
        }

        if ($this->uploadFailed) {
            return;
        }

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

        if ($attachments === []) {
            $this->validateOnly('body', ['body' => "required|string|max:$maxLength"]);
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
                    'media.*' => ['file', 'max:'.$panel->getMediaMaxUploadSize(), 'mimes:'.implode(',', $panel->getMediaMimes())],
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

    /**
     * The package's own translations: the application need not have any for these rules.
     *
     * @return array<string, string>
     */
    private function attachmentValidationMessages(int $maxLength): array
    {
        $messages = [
            'body.max' => __('wirechat::validation.max.string', ['attribute' => __('wirechat::chat.accessibility.message'), 'max' => $maxLength]),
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
        $this->sendAttempt = (string) Str::uuid();
        $this->dispatch('refresh')->to('wirechat.chats');

        $this->reset('media', 'files', 'body');
        $this->resetErrorBag(['body', 'media', 'media.*', 'files', 'files.*']);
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

        $attachmentCount = count($attachments);
        $textMessage = $messages[$attachmentCount] ?? null;

        // Attachment hooks run before anything from this send is added to the chat.
        foreach (array_slice($messages, 0, $attachmentCount) as $message) {
            MessageDelivery::afterCommit($message, fn () => $this->dispatchMessageCreatedEvent($message));
        }

        $this->pushMessages($messages);

        if ($textMessage !== null) {
            MessageDelivery::afterCommit($textMessage, fn () => $this->dispatchMessageCreatedEvent($textMessage));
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

        $messageId = $this->decryptClientValue($id);

        $message = Wirechat::messageModelClass()::where('id', $messageId)->firstOrFail();

        // make sure user is authenticated
        abort_unless(auth()->check(), 401);

        // make sure user belongs to conversation from the message
        // We are checking the $message->conversation for extra security because the param might be tempered with
        abort_unless($this->auth->belongsToConversation($message->conversation), 403);
        abort_unless((string) $message->conversation_id === (string) $this->conversation->getKey(), 403);

        abort_unless(Access::message($this->auth, 'deleteForMe', $message, $this->conversation, $this->authParticipant), 403);

        $message->deleteFor($this->auth);
        $this->removeMessage($message);
        $this->dispatch('refresh')->to('wirechat.chats');
    }

    /**
     * Delete for eveyone means only owner of messages &  participant of the conversation  can delete the message
     * and this will completely delete the message from the database
     * Unless it has a foreign key child or parent :then it i will be soft deleted
     **/
    public function deleteForEveryone(string $id): void
    {
        abort_unless($this->panel()->hasDeleteMessageActions(), 403);

        $messageId = $this->decryptClientValue($id);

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

        // A quoted parent remains available through the existing reply relation.
        $deleted = $message->hasReply() ? $message->delete() : $message->forceDelete();
        if (! $deleted) {
            return;
        }

        $this->removeMessage($message);
        $this->dispatch('refresh')->to('wirechat.chats');

        MessageDelivery::afterCommit($message, function () use ($message) {
            try {
                MessageDeleted::dispatch($message, $this->panel);
                $this->notifyPendingRecipient($message);
            } catch (\Throwable $failure) {
                MessageDelivery::reportFailure(MessageDeleted::class, $failure);
            }
        });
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
        unset($this->errorsBeforeUpload['editBody']);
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

        $this->validateOnly('editBody', ['editBody' => 'required|string|max:'.$this->panel()->getMaxMessageLength()]);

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
        $id = $this->eventMessageId($event);
        if ($id === null || $this->conversationUnavailable) {
            $this->skipRenderForIgnoredEvent();

            return;
        }

        // Visible rows already have current attributes from the scoped window.
        // A parent outside the window is loaded by the reply relation at render.
        $affectsWindow = $this->flattenLoadedMessages()->contains(
            fn (Message $row) => $row->getKey() === $id || $row->reply_id === $id
        );
        if (! $affectsWindow && $this->replyMessage?->getKey() !== $id) {
            $this->skipRenderForIgnoredEvent();
        }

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
        $message = $this->conversation->messages()->whereKey($this->decryptClientValue($id))->firstOrFail();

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
        // The default view will load this row and its neighbours together.
        // Subclasses can consume the graph before the root composer runs.
        $query = $this->conversation->messages();
        if (static::class !== self::class) {
            $query->with($this->messageRelations());
        }
        $fresh = $query->find($message->getKey());

        if (! $fresh instanceof Message) {
            return;
        }

        $this->loadedMessages = $this->loadedMessages->map(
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

    private function broadcastMessageChange(MessageUpdated|MessageReactionUpdated $event): void
    {
        if ($this->conversation->isSelf()) {
            return;
        }

        MessageDelivery::afterCommit($event->message, static function () use ($event): void {
            try {
                broadcast($event)->toOthers();
            } catch (\Throwable $failure) {
                MessageDelivery::reportFailure($event::class, $failure);
            }
        });
    }

    private function messageGroupKey(Message $message): string
    {
        return Helper::formatChatDate($message->created_at);
    }

    /** @param list<Message> $messages */
    private function pushMessages(array $messages): void
    {
        if ($this->canLoadNewer) {
            // Sending while reading history jumps to the latest contiguous page.
            $this->loadLatestWindow();
            $this->conversation->markAsRead();

            return;
        }

        $this->anchorId = null;
        // Local sends and delayed events can arrive out of order.
        $this->setLoadedMessagesFromFlat($this->flattenLoadedMessages()->concat($messages)
            ->uniqueStrict('id')->sortBy([['created_at', 'asc'], ['id', 'asc']]));
        $this->syncCanLoadFlags();
    }

    private function hasUnloadedMessagesBesides(Message $message): bool
    {
        $unloaded = $this->newerCreatedAt !== null && $this->newerId !== null
            ? (new MessageHistory($this->conversation))->after($this->newerCreatedAt, $this->newerId)
            : $this->conversation->messages();

        return $unloaded->whereKeyNot($message->getKey())->exists();
    }

    protected function windowLimit(): int
    {
        // A jump needs a complete page on each side of its target.
        return max(50, 2 * $this->chunk + 1);
    }

    private function reloadLoadedWindow(): void
    {
        $loaded = $this->flattenLoadedMessages();
        $oldest = $loaded->first();

        if (! $oldest instanceof Message) {
            $this->loadMessages();

            return;
        }

        // Read at most one page beyond the window so a full window can
        // advance after a disconnect without skipping missed messages.
        $messages = (new MessageHistory($this->conversation))->newerPage(
            $oldest->created_at, $oldest->id, min($loaded->count(), $this->windowLimit()) + $this->chunk, inclusive: true
        );

        $this->setLoadedMessagesFromFlat($messages);
        $this->syncCanLoadFlags();
    }

    private function setLoadedMessagesFromFlat($messages, bool $loadingOlder = false, bool $replacing = false): void
    {
        $messages = collect($messages);
        $limit = $this->windowLimit();
        if ($messages->count() > $limit) {
            $replacing = true;
            $messages = $messages->take($loadingOlder ? $limit : -$limit);
            if ($loadingOlder) {
                // New deliveries and reconnects must not displace a reader
                // who has scrolled past the latest page.
                $this->anchorId ??= $messages->first()->id;
            }
        }
        if ($this->anchorId !== null && ! $messages->contains('id', $this->anchorId)) {
            $this->anchorId = $messages->first()?->id;
        }

        if ($replacing && $messages->isNotEmpty()) {
            $this->trackEviction($messages->first(), $messages->last());
        }

        $this->loadedMessages = new MessageWindow($messages
            ->groupBy(fn (Message $message) => $this->messageGroupKey($message))
            ->map(fn ($group) => new EloquentCollection($group->values()->all())));
        $this->syncCursorsFromFlat($messages);
    }

    private function trackEviction(Message $first, Message $last): void
    {
        if (! isset($this->olderCreatedAt, $this->olderId, $this->newerCreatedAt, $this->newerId)) {
            return;
        }

        $from = $this->evictedOlderFrom ?? [$this->olderCreatedAt, $this->olderId];
        $through = $this->evictedNewerThrough ?? [$this->newerCreatedAt, $this->newerId];
        $left = [$first->created_at->toDateTimeString(), (int) $first->id];
        $right = [$last->created_at->toDateTimeString(), (int) $last->id];

        // A pre-upgrade window can have paging cursors only. Trimming
        // its newest rows does not turn them into new deliveries.
        $this->latestLoadedCursor ??= $through;

        // A distant jump starts a new continuous walk. Never claim the
        // skipped pages were fetched or keep a growing list of past visits.
        $overlaps = $left <= $through && $right >= $from;
        $this->evictedOlderFrom = $overlaps && $from < $left ? $from : null;
        $this->evictedNewerThrough = $overlaps && $through > $right ? $through : null;
    }

    private function flattenLoadedMessages()
    {
        return collect($this->loadedMessages)->flatten(1)->values();
    }

    /** Cursor queries already order the page strictly outside the retained range. */
    private function mergePage(EloquentCollection $page, bool $older): void
    {
        $loaded = $this->flattenLoadedMessages();
        $incoming = $page->take($this->chunk)->toBase();
        $flat = $older ? $incoming->reverse()->concat($loaded) : $loaded->concat($incoming);
        $this->setLoadedMessagesFromFlat($flat->uniqueStrict('id'), loadingOlder: $older);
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

    private function syncCanLoadFlags(?bool $older = null, ?bool $newer = null): void
    {
        $flat = $this->flattenLoadedMessages();
        $oldest = $flat->first();
        $newest = $flat->last();

        if (! $oldest || ! $newest) {
            $this->canLoadOlder = false;
            $this->canLoadNewer = false;
            $this->canLoadMore = false;
            $this->evictedOlderFrom = null;
            $this->evictedNewerThrough = null;
            $this->latestLoadedCursor = null;
            $this->hasUnfetchedTail = false;
            $this->pendingReadId = null;

            return;
        }

        // Trust only a boundary read in this operation. The opposite end can
        // change between requests because of new messages or deletions.
        $history = new MessageHistory($this->conversation);
        $this->canLoadOlder = $older ?? $history->before($oldest->created_at, $oldest->id)->exists();
        $this->canLoadNewer = $newer ?? $history->after($newest->created_at, $newest->id)->exists();
        $this->canLoadMore = $this->canLoadOlder;

        // Even a partial page can restore the rest of an evicted range
        // after a deletion, without displacing rows at the opposite end.
        $left = [$this->olderCreatedAt, $this->olderId];
        $cursor = [$newest->created_at->toDateTimeString(), (int) $newest->id];
        if ($this->evictedOlderFrom !== null && (! $this->canLoadOlder || $left <= $this->evictedOlderFrom)) {
            $this->evictedOlderFrom = null;
        }
        if ($this->evictedNewerThrough !== null && (! $this->canLoadNewer || $cursor >= $this->evictedNewerThrough)) {
            $this->evictedNewerThrough = null;
        }

        // The current right boundary moves backwards on eviction. Only a
        // delivery beyond the furthest fetched tuple is new to this visit.
        if (! $this->canLoadNewer || $this->latestLoadedCursor === null || $cursor >= $this->latestLoadedCursor) {
            $this->latestLoadedCursor = $cursor;
            $this->hasUnfetchedTail = $this->canLoadNewer;
        } else {
            $this->hasUnfetchedTail = $history->after(...$this->latestLoadedCursor)->exists();
        }

        // A deletion can reveal an earlier unread end, even when the next
        // cursor request returns no rows. Only the current end can be confirmed.
        $this->pendingReadId = $this->readingHistory && $this->tailNeedsReceipt() ? $this->newerId : null;
    }

    public function loadLatestWindow(): void
    {
        if (! $this->canStillRead()) {
            return;
        }

        $page = $this->conversation->messages()
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->take($this->chunk + 1)
            ->get();

        // On mount a missing extra row proves this fresh page is complete.
        // A later reload must not overwrite an existing total.
        if ($page->count() <= $this->chunk) {
            $this->totalMessageCount ??= $page->count();
        }

        $this->anchorId = null;
        $this->readingHistory = false;
        $messages = $page->take($this->chunk)->reverse();
        $this->setLoadedMessagesFromFlat($messages, replacing: true);
        $this->syncCanLoadFlags(older: $page->count() > $this->chunk, newer: false);
    }

    /** Restore the entire visible window in one scoped query, including after midnight. */
    public function hydrateLoadedMessages(): void
    {
        if ($this->conversationUnavailable) {
            $this->loadedMessages = new MessageWindow;
            $this->replyMessage = null;

            return;
        }

        // A snapshot from an earlier release may still contain Eloquent collections.
        $ids = $this->flattenLoadedMessages()
            ->map(static fn ($row) => $row instanceof Message ? $row->getKey() : $row)
            ->all();
        // Limit old clients' key lists before fetching any rows. Preserve
        // the jump target when present, otherwise restore the newest end.
        $limit = $this->windowLimit();
        $trimmed = count($ids) > $limit;
        if ($trimmed) {
            $anchor = array_search($this->anchorId, $ids, true);
            $start = count($ids) - $limit;
            if ($anchor !== false) {
                $start = min($start, max(0, $anchor - intdiv($limit, 2)));
            }
            $ids = array_slice($ids, $start, $limit);
        }
        $visible = $ids === [] ? new EloquentCollection : $this->conversation->messages()
            ->useWritePdo()->whereKey($ids)->orderBy('created_at')->orderBy('id')->get();

        $previousDays = collect($this->loadedMessages)->keys()->all();
        $changedRows = $trimmed || $ids !== $visible->modelKeys();
        $this->setLoadedMessagesFromFlat($visible, replacing: $trimmed);
        $this->windowChanged = $this->windowChanged || $changedRows || $previousDays !== $this->loadedMessages->keys()->all();
        if ($changedRows) {
            if ($this->editingMessageId !== null && in_array($this->editingMessageId, $ids, true) && ! $visible->find($this->editingMessageId)) {
                $this->cancelEditingMessage();
            }

            if ($visible->isEmpty() && ($trimmed || $this->canLoadOlder || $this->canLoadNewer)) {
                $this->loadLatestWindow();
            } else {
                $this->syncCanLoadFlags();
            }
        }

        if ($this->replyMessage !== null) {
            $id = $this->replyMessage->getKey();
            $this->replyMessage = $visible->find($id) ?? $this->conversation->messages()->useWritePdo()->find($id);
            $this->windowChanged = $this->windowChanged || $this->replyMessage === null;
        }

        if (static::class !== self::class) {
            $this->loadWindowRelations();
        }
    }

    private function loadWindowRelations(): void
    {
        MessageHistory::loadMissing(
            new EloquentCollection($this->flattenLoadedMessages()->all()),
            $this->messageRelations(),
            $this->directParticipants,
        );
    }

    /**
     * Relations the message list renders. Reactions are only queried when the
     * panel enables them, so installs without that table keep working.
     *
     * @return array<int, string>
     */
    protected function messageRelations(): array
    {
        return MessageHistory::relations($this->panel()?->hasMessageReactions() ?? false);
    }

    private function removeMessage(Message $message): void
    {
        $flat = $this->flattenLoadedMessages()->reject(fn (Message $row) => $row->is($message));
        $this->setLoadedMessagesFromFlat($flat);
        $this->syncCanLoadFlags();
        if ($this->replyMessage?->is($message)) {
            $this->removeReply();
        }
        if ($this->editingMessageId === $message->getKey()) {
            $this->cancelEditingMessage();
        }
    }

    /** A pending recipient has no participant row for the notification job to find. */
    private function notifyPendingRecipient(Message $message): bool
    {
        $conversation = $this->conversation;
        if (! $conversation->isPrivate()) {
            return false;
        }

        // Preserve host overrides and a previously loaded request collection.
        $knownActive = $conversation::class !== Conversation::class || $conversation->relationLoaded('messageRequests')
            ? $conversation->hasActiveMessageRequest()
            : null;
        if ($knownActive === false) {
            return false;
        }

        $request = $conversation->pendingMessageRequests()->with('recipient')->first();
        if ($recipient = $request?->recipient) {
            broadcast(new NotifyParticipant($recipient, $message, $this->panel()->getId()));
        }

        return $knownActive ?? ($request !== null);
    }

    protected function dispatchMessageCreatedEvent(Message $message): void
    {
        if ($this->conversation->isSelf()) {
            return;
        }

        try {
            broadcast(new MessageCreated($message, $this->panel()->getId()))->toOthers();

            if ($this->notifyPendingRecipient($message)) {
                return;
            }

            // Share the freshly authorized sender across a multi-file send.
            // Keep any relationship provided by a host model or observer.
            $sender = $this->authParticipant;
            if ($message::class === Message::class && ! $message->relationLoaded('participant')
                && $sender instanceof Participant && $sender::class === Participant::class
                && $sender->getKey() === $message->participant_id
                && $sender->conversation_id === $message->conversation_id) {
                $message->setRelation('participant', $sender);
            }

            NotifyParticipants::dispatch($this->conversation, $message, $this->panel);
        } catch (\Throwable $failure) {
            MessageDelivery::reportFailure(MessageCreated::class, $failure);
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
                    throw new RuntimeException('Unable to persist a chat message.');
                }

                // update the conversation model - for sorting in chatlist
                $this->conversation->updated_at = now();
                $this->conversation->save();

                return $message;
            });
        } catch (\Throwable $failure) {
            $request?->releasePendingMessages(1);

            throw $failure;
        }

        // push the message
        $this->pushMessages([$message]);

        // dispatch event 'refresh ' to chatlist
        $this->dispatch('refresh')->to('wirechat.chats');

        // scroll to bottom
        $this->dispatch('scroll-bottom');

        MessageDelivery::afterCommit($message, fn () => $this->dispatchMessageCreatedEvent($message));
    }

    #[On('open-attachment')]
    public function jumpToMessage(int $messageId): void
    {
        if ($this->conversationUnavailable) {
            return;
        }

        if (! $this->readAccessChecked) {
            abort_unless(Access::viewChat($this->auth, $this->conversation), 403);
            $this->authorizePanelAccess();
        }

        $flat = $this->flattenLoadedMessages();

        if ($flat->contains(fn (Message $message) => $message->id === $messageId)) {
            $this->anchorId = $messageId;
            $this->dispatch('scroll-to-message', id: $messageId);
            if ($this->canKeepChatWindow(['jumpToMessage', '__dispatch'])) {
                $this->skipRender();
            }

            return;
        }

        /** @var Message $anchor */
        $anchor = $this->conversation->messages()->whereKey($messageId)->firstOrFail();
        $history = new MessageHistory($this->conversation);
        $before = $history->olderPage($anchor->created_at, $anchor->id, $this->chunk + 1);
        $after = $history->newerPage($anchor->created_at, $anchor->id, $this->chunk + 1);

        $messages = $before->take($this->chunk)->reverse()->concat([$anchor])->concat($after->take($this->chunk));
        $this->anchorId = $anchor->id;
        $this->setLoadedMessagesFromFlat($messages, replacing: true);
        $this->syncCanLoadFlags(older: $before->count() > $this->chunk, newer: $after->count() > $this->chunk);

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

        $page = (new MessageHistory($this->conversation))->olderPage($this->olderCreatedAt, $this->olderId, $this->chunk + 1);

        if ($page->isNotEmpty()) {
            $this->mergePage($page, older: true);
        }
        $this->syncCanLoadFlags(older: $page->count() > $this->chunk);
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

        $page = (new MessageHistory($this->conversation))->newerPage($this->newerCreatedAt, $this->newerId, $this->chunk + 1);

        if ($page->isEmpty()) {
            $this->anchorId = null;
            $this->syncCanLoadFlags(newer: false);

            return;
        }

        $this->mergePage($page, older: false);
        $this->syncCanLoadFlags(newer: $page->count() > $this->chunk);

        if (! $this->canLoadNewer) {
            $this->anchorId = null;
            $this->markLoadedTailRead();
            $this->dispatch('refresh')->to('wirechat.chats');
        }
    }

    private function tailNeedsReceipt(): bool
    {
        return ! $this->canLoadNewer && $this->newerId !== null && $this->newerCreatedAt !== null
            && ! $this->authParticipant?->conversation_read_at?->gte($this->newerCreatedAt);
    }

    private function markLoadedTailRead(): void
    {
        // A stable append can leave the reader above the newly fetched rows.
        // The browser will confirm the pending ID when it becomes visible.
        if (! $this->readingHistory && $this->tailNeedsReceipt()) {
            $this->conversation->markAsRead();
        }
    }

    public function acknowledgeVisibleTail(int $id): void
    {
        if (! $this->canStillRead()) {
            return;
        }
        if ($this->pendingReadId !== $id || $this->newerId !== $id || $this->newerCreatedAt === null) {
            $this->skipRenderForIgnoredEvent();

            return;
        }

        // A later delivery may be waiting without a broadcast. A stale
        // acknowledgement must not cover it with the conversation-wide marker.
        $more = (new MessageHistory($this->conversation))->after($this->newerCreatedAt, $id)->useWritePdo()->exists();
        $this->syncCanLoadFlags(newer: $more);
        $this->markLoadedTailRead();
        $this->dispatch('refresh')->to('wirechat.chats');
        $this->skipRenderForIgnoredEvent();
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

    /**
     * Empty, for subclasses that call parent::hydrate(). Untyped, so theirs may
     * be typed or not. The re-check is a trait hook.
     */
    public function hydrate() {}

    public function mount($conversation = null)
    {
        $this->initializePanel($this->panel);
        $this->initializeConversation($conversation);
        $history = new MessageHistory($this->conversation);
        // Host hooks can inspect the total before the first page is loaded.
        $this->totalMessageCount = static::class === self::class && $history->usesDefaultVisibility()
            ? null : $history->visibleCount();
        $this->initializeParticipants();
        $this->syncMessageRequestState();
        if ($this->authParticipant?->conversation_deleted_at !== null) {
            // Finalization can expire the deletion marker. Keep the original read point.
            $this->totalMessageCount ??= $history->visibleCount();
        }
        $this->finalizeConversationState();
        $this->readAccessChecked = true;
        $this->loadLatestWindow();
        $this->readAccessChecked = false;

        $this->totalMessageCount ??= $history->visibleCount();
    }

    private function initializeConversation($conversation)
    {
        abort_unless(auth()->check(), 401);

        if ($conversation instanceof Conversation) {
            $this->conversation = $conversation;
        } elseif (is_numeric($conversation) || is_string($conversation)) {
            $this->conversation = Wirechat::conversationModelClass()::find($conversation);
            abort_if($this->conversation === null, 404, __('wirechat::chat.messages.conversation_not_found'));
        } elseif (is_null($conversation)) {
            abort(422, __('wirechat::chat.messages.conversation_id_required'));
        } else {
            abort(422, __('wirechat::chat.messages.invalid_conversation_input'));
        }

        abort_unless(Access::viewChat($this->auth, $this->conversation), 403);
        $this->conversationId = $this->conversation->getKey();
    }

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
            if (static::class === self::class && $this->conversation::class === Conversation::class
                && Wirechat::participantModelClass() === Participant::class && Wirechat::messageModelClass() === Message::class) {
                $this->directParticipants = $this->conversation->getRelation('participants');
            }
            $this->authParticipant = $this->conversation->participant($this->auth);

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

        // A shared page modal must return the joined group to the originating widget.
        $arguments = Js::encode([
            'token' => $token,
            'panel' => $panel->getId(),
            'widget' => $this->isWidget(),
        ]);

        $this->js(<<<JS
            Livewire.dispatch('openWirechatModal', {
                component: 'wirechat.chat.group.join.lobby',
                arguments: {$arguments},
                modalAttributes: { widgetId: \$wire.\$el.closest('[data-wc-widget]')?.getAttribute('wire:id') }
            })
            JS);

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
        $this->refreshConversationContext(! $this->readingHistory && $this->anchorId === null);
    }

    protected function refreshConversationContext(bool $reloadMessages = false): void
    {
        if (! $this->restoreAccessibleConversation()) {
            return;
        }

        $this->initializeParticipants();
        $this->syncMessageRequestState();

        if ($reloadMessages) {
            $this->totalMessageCount = (new MessageHistory($this->conversation))->visibleCount();
            $this->reloadLoadedWindow();

            $this->markLoadedTailRead();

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
        return ! $this->conversationUnavailable
            && ($this->readAccessChecked || Access::viewChat($this->auth, $this->conversation) || $this->restoreAccessibleConversation());
    }

    private function restoreAccessibleConversation(): bool
    {
        if ($this->conversationUnavailable) {
            return false;
        }

        if ($this->readAccessChecked) {
            return true;
        }

        $conversation = Wirechat::conversationModelClass()::query()->useWritePdo()->find($this->conversationId);
        if (! $conversation || ! Access::viewChat($this->auth, $conversation)) {
            $this->closeUnavailableConversation();

            return false;
        }

        $this->conversation = $conversation;

        return true;
    }

    private function closeUnavailableConversation(): void
    {
        $this->conversationUnavailable = $this->liveAccessLost = true;
        $this->anchorId = null;
        $this->readingHistory = false;
        $this->setLoadedMessagesFromFlat([]);
        $this->syncCanLoadFlags();
        $this->skipRender();
        $this->handleComponentTermination(
            redirectRoute: $this->panel()?->chatsUrl(),
            events: ['close-chat', Chats::class => 'refresh'],
        );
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
            $event = new MessageRequestUpdated($sender, $this->conversation->getKey(), MessageRequestStatus::ACCEPTED, $this->panel()->getId());
            MessageDelivery::requestAfterCommit($this->conversation, static fn () => event($event));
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
        $conversationId = $this->conversation->getKey();

        // Null when another tab accepted or dismissed it first.
        abort_if(
            $this->conversation->dismissMessageRequestFor($this->auth, $this->auth) === null,
            404,
            __('wirechat::errors.request_not_found'),
        );

        if ($sender instanceof Model) {
            $event = new MessageRequestUpdated($sender, $conversationId, MessageRequestStatus::DISMISSED, $this->panel()->getId());
            MessageDelivery::requestAfterCommit($this->conversation, static fn () => event($event));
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
        if ($this->conversationUnavailable) {
            return;
        }

        $id = is_array($event) ? ($event['conversation_id'] ?? null) : null;
        if (! $this->panel()->hasMessageRequests()
            || (! is_string($id) && ! is_int($id)) || (string) $id !== (string) $this->conversationId
            || ($event['panel'] ?? $event['panel_id'] ?? $this->panel) !== $this->panel) {
            $this->skipRenderForIgnoredEvent();

            return;
        }

        // A delayed dismissal can follow an acceptance. Recheck access and
        // close only when the conversation is actually gone or no longer visible.
        $this->refreshConversationContext();
    }

    /**
     * Leaves the page as it is after a broadcast event that changes nothing here.
     * A typed draft may come along: the browser already shows it.
     */
    private function skipRenderForIgnoredEvent(): void
    {
        if (! $this->windowChanged && $this->requestIsSingleCall(allowedUpdates: $this->liveTypedProperties())) {
            $this->skipRender();
        }
    }

    protected function toastsWhenBusy(string $methodName): bool
    {
        return in_array($methodName, ['acceptMessageRequest', 'dismissMessageRequest'], true);
    }

    protected function recheckOpenChat(): void
    {
        $this->initializePanel($this->panel);
        if (! $this->restoreAccessibleConversation()) {
            // skipRender() alone still runs actions. A stale page may close or
            // receive a notice, but no ordinary write may follow a failed check.
            $entry = $this->wirechatRequestEntry();
            $passive = [
                '$refresh', '__dispatch', 'syncLiveState', 'resyncConversation',
                'handleMessageRequestUpdated', 'appendNewMessage', 'removeDeletedMessage',
                'refreshChangedMessage', 'loadLatestWindow', 'loadMore', 'loadMessages', 'loadOlder', 'loadNewer', 'acknowledgeVisibleTail',
            ];
            abort_unless($entry !== null
                && array_diff(array_column($entry['calls'] ?? [], 'method'), $passive) === []
                && array_diff(array_keys($entry['updates'] ?? []), $this->liveTypedProperties()) === [], 403);

            return;
        }

        // Only a standalone read can reuse hydration's authorized conversation.
        // A bundled action or a membership change needs a fresh lookup.
        $call = $this->singleWirechatCall($this->liveTypedProperties());
        $method = $call['method'] ?? null;
        $this->readAccessChecked = in_array($method, [
            'loadOlder', 'loadNewer', 'loadLatestWindow', 'loadMore', 'loadMessages',
            'jumpToMessage', 'resyncConversation', 'syncLiveState',
        ], true) || ($method === '__dispatch' && ($call['params'][0] ?? null) === 'open-attachment');

        if (($call['method'] ?? null) === '_uploadErrored') {
            $field = $call['params'][0] ?? null;
            if (in_array($field, ['files', 'media'], true)) {
                $this->errorsBeforeUpload = $this->errorBagExcept([$field, $field.'.*'])->messages();
            }
        }
        if ($this->files !== []) {
            $this->checkUploads('files');
        }
        if ($this->media !== []) {
            $this->checkUploads('media');
        }

        // A reply to a message deleted elsewhere would fail every later request.
        // Restored models load on first use, so this is where a missing one shows.
        try {
            $this->replyMessage?->getKey();
        } catch (ModelNotFoundException) {
            $this->replyMessage = null;
            $this->windowChanged = true;
        }
    }

    public function render()
    {
        $this->liveSignature = $this->currentLiveSignature();
        if ($this->errorsBeforeUpload !== []) {
            $this->getErrorBag()->merge($this->errorsBeforeUpload);
        }

        return view('wirechat::livewire.chat.chat');
    }

    /** @see ComponentViewData */
    protected function wirechatViewData(array $data): array
    {
        // Batch restored messages, replies and the new page once, across all
        // days. Renderless downloads do not need the message graph.
        $this->loadWindowRelations();

        return [
            'hasEmojiPicker' => $this->panel()->hasEmojiPicker(),
            'incomingMessageId' => $this->incomingMessageId !== null && $this->flattenLoadedMessages()->contains('id', $this->incomingMessageId)
                ? $this->incomingMessageId
                : null,
        ];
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
        return ['body', 'editBody', 'readingHistory'];
    }

    /** resyncConversation() already runs after a reconnect. */
    protected function syncsAfterReconnect(): bool
    {
        return false;
    }

    /**
     * A group change can affect header, composer and message actions together.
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

        if (! $this->windowChanged && $this->liveSignature === $this->currentLiveSignature() && $this->requestIsSingleCall('syncLiveState', $this->liveTypedProperties())) {
            $this->skipRender();
        }
    }

    /** Uses relations the view loads anyway, so a render costs no query more. */
    private function currentLiveSignature(): string
    {
        $group = $this->conversation->isGroup() ? $this->conversation->group : null;
        $panel = $this->panel();

        $signature = hash_init('xxh128');
        hash_update($signature, serialize([
            $this->conversation->hasDisappearingTurnedOn(),
            $this->receiver->wirechat_name ?? null,
            $this->receiver->wirechat_avatar_url ?? null,
            $group?->getAttributes(),
            $group?->cover?->url,
            $this->authParticipant?->role,
            app()->getLocale(),
            $panel->hasGroupInvitations(),
            $panel->hasMessageRequests(),
            $panel->hasMessageReplyAction(),
            $panel->hasEditMessageAction(),
            $panel->hasDeleteMessageActions(),
            $panel->hasCopyMessageAction(),
            $panel->hasDownloadAttachmentAction(),
            $panel->hasMessageReactions() ? $panel->getReactionEmojis() : null,
            $panel->hasAttachments(),
            $panel->getMaxUploads(),
            $panel->hasFileAttachments() ? [$panel->getFileMimes(), $panel->getFileMaxUploadSize()] : null,
            $panel->hasMediaAttachments() ? [$panel->getMediaMimes(), $panel->getMediaMaxUploadSize()] : null,
            $panel->getMaxMessageLength(),
            $panel->hasEmojiPicker() ? $panel->emojiPickerPosition() : null,
            $panel->hasHeart(),
        ]));

        // A remote edit can leave both the id and second-resolution timestamp
        // intact. Use the rows already restored without touching accessors or
        // relations. Only the fixed-size digest goes into the snapshot.
        foreach ($this->loadedMessages ?? [] as $day) {
            foreach ($day as $message) {
                $row = $message->getRawOriginal();
                hash_update($signature, serialize([
                    $message->getKey(), $row['body'] ?? null, $row['meta'] ?? null,
                    $row['reply_id'] ?? null, $row['participant_id'] ?? null, $row['created_at'] ?? null,
                ]));
            }
        }

        return hash_final($signature);
    }

    /** The banner keeps its count in the browser, so it is told, not rendered. */
    private function announceJoinRequests(): void
    {
        $group = $this->conversation->group;

        if (! $group || ! $this->reviewsJoinRequests($group, $this->authParticipant)) {
            return;
        }

        // The header's rule: nothing to review while approval is off.
        [$count, $latestId] = $group->requiresInviteApproval() ? $group->pendingJoinRequestSummary() : [0, 0];

        $this->dispatch(
            'wirechat-join-requests-banner-updated',
            conversationId: $this->conversation->id,
            count: $count,
            summary: trans_choice('wirechat::chat.group.join.requests.labels.summary', $count, ['count' => $count]),
            latestRequestId: $latestId,
            panel: $this->panel,
            viewer: $this->wirechatViewer,
        );
    }
}
