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
use Wirechat\Wirechat\Enums\PrivacySetting;
use Wirechat\Wirechat\Events\MessageCreated;
use Wirechat\Wirechat\Events\MessageDeleted;
use Wirechat\Wirechat\Events\MessageReactionUpdated;
use Wirechat\Wirechat\Events\MessageRequestUpdated;
use Wirechat\Wirechat\Events\MessageUpdated;
use Wirechat\Wirechat\Events\NotifyParticipant;
use Wirechat\Wirechat\Exceptions\MessageWriteCancelled;
use Wirechat\Wirechat\Facades\Wirechat;
use Wirechat\Wirechat\Helpers\Helper;
use Wirechat\Wirechat\Helpers\MorphClassResolver;
use Wirechat\Wirechat\Jobs\NotifyParticipants;
use Wirechat\Wirechat\Livewire\Attributes\FlatInput;
use Wirechat\Wirechat\Livewire\Chats\Chats;
use Wirechat\Wirechat\Livewire\Concerns\ChecksUploadProperties;
use Wirechat\Wirechat\Livewire\Concerns\ExtendsReactions;
use Wirechat\Wirechat\Livewire\Concerns\HandlesWirechatActionErrors;
use Wirechat\Wirechat\Livewire\Concerns\HasPanel;
use Wirechat\Wirechat\Livewire\Concerns\InteractsWithAttachmentDownloads;
use Wirechat\Wirechat\Livewire\Concerns\InteractsWithUI;
use Wirechat\Wirechat\Livewire\Concerns\MentionsMembers;
use Wirechat\Wirechat\Livewire\Concerns\OpensNextUnread;
use Wirechat\Wirechat\Livewire\Concerns\PinsMessages;
use Wirechat\Wirechat\Livewire\Concerns\RateLimitsActions;
use Wirechat\Wirechat\Livewire\Concerns\ReceivesLiveUpdates;
use Wirechat\Wirechat\Livewire\Concerns\RechecksOpenChat;
use Wirechat\Wirechat\Livewire\Concerns\ShowsReadTimes;
use Wirechat\Wirechat\Livewire\Concerns\Widget;
use Wirechat\Wirechat\Models\Attachment;
use Wirechat\Wirechat\Models\Conversation;
use Wirechat\Wirechat\Models\Group;
use Wirechat\Wirechat\Models\Invite;
use Wirechat\Wirechat\Models\Message;
use Wirechat\Wirechat\Models\MessageRequest;
use Wirechat\Wirechat\Models\Participant;
use Wirechat\Wirechat\Queries\MessageHistory;
use Wirechat\Wirechat\Services\MessageForwarder;
use Wirechat\Wirechat\Services\Privacy;
use Wirechat\Wirechat\Support\Access;
use Wirechat\Wirechat\Support\AttachmentMeta;
use Wirechat\Wirechat\Support\Enums\ToastType;
use Wirechat\Wirechat\Support\ImageMetadata;
use Wirechat\Wirechat\Support\Mentions;
use Wirechat\Wirechat\Support\MessageDelivery;
use Wirechat\Wirechat\Support\MessageWindow;
use Wirechat\Wirechat\Support\Mute;
use Wirechat\Wirechat\View\Composers\ChatFooter;
use Wirechat\Wirechat\View\Composers\ComponentViewData;

/**
 * Chat Component
 *
 * Handles group, private and self conversations .
 *
 * @property Authenticatable|null $auth
 * @property-read bool $attachmentsHidden
 * @property-read bool $postingAllowed
 * @property-read bool $canReviewRequests
 * @property-read array $messageOptions
 */
#[On('refresh')]
class Chat extends Component
{
    use ChecksUploadProperties;
    use ExtendsReactions;
    use HandlesWirechatActionErrors;
    use HasPanel;
    use InteractsWithAttachmentDownloads;
    use InteractsWithUI;
    use MentionsMembers;
    use OpensNextUnread;
    use PinsMessages;
    use RateLimitsActions;
    use ReceivesLiveUpdates;
    use RechecksOpenChat;
    use ShowsReadTimes;
    use Widget;
    use WithFileUploads;
    use WithPagination;

    #[Locked]
    public $conversation;

    #[Locked]
    public $conversationId;

    #[Locked]
    public $TYPE;

    #[Locked]
    public $receiver;

    #[FlatInput]
    public $body;

    #[Locked]
    public ?string $sendAttempt = null;

    #[Locked]
    public $loadedMessages;

    #[Locked]
    public int $chunk = 10;

    #[FlatInput]
    public int $paginate_var = 10;

    #[FlatInput]
    public bool $canLoadMore;

    #[Locked]
    public bool $canLoadOlder = false;

    #[Locked]
    public bool $canLoadNewer = false;

    /** @var array{?string, int}|null Start of the contiguous range evicted before this window. */
    #[Locked]
    public ?array $evictedOlderFrom = null;

    /** @var array{?string, int}|null End of the contiguous range evicted after this window. */
    #[Locked]
    public ?array $evictedNewerThrough = null;

    /** @var array{?string, int}|null Furthest (created_at, id) fetched in this chat, even after eviction. */
    #[Locked]
    public ?array $latestLoadedCursor = null;

    #[Locked]
    public bool $hasUnfetchedTail = false;

    // A client hint to hold the current view. It grants no access to messages.
    #[FlatInput]
    public bool $readingHistory = false;

    #[Locked]
    public ?int $pendingReadId = null;

    /**
     * What was unread when the chat was opened: written by others after the first
     * time and until the second. An empty first time means nothing was ever read.
     *
     * @var array{string, string}|null
     */
    #[Locked]
    public ?array $unreadSpan = null;

    /** The chat opened with what was unread starting before the loaded messages. */
    #[Locked]
    public bool $unreadAbove = false;

    /** The first unread message, once it was looked up. */
    #[Locked]
    public ?int $firstUnreadId = null;

    /** Unread messages of others while the reader is away from the latest one. */
    #[Locked]
    public int $unreadBelow = 0;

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

    private bool $listRefreshQueued = false;

    /** @var list<int> Withdrawals already reported to this chat during the current request. */
    private array $reportedWithdrawals = [];

    private ?int $incomingMessageId = null;

    private bool $conversationUnavailable = false;

    private bool $readAccessChecked = false;

    /** Request-local render hints. Never used to select, authorize or mark a message read. */
    private ?array $historyRowVersions = null;

    #[Locked]
    public $totalMessageCount;

    #[FlatInput]
    public array $media = [];

    #[FlatInput]
    public array $files = [];

    /** One recorded voice or video message. It is sent apart from the draft and the selected files. */
    #[FlatInput]
    public $recording = null;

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

    /** @var array{id: int, text: string, offset: int}|null The quoted part, for the reply to message `id` */
    #[Locked]
    public ?array $replyQuote = null;

    /** Visible rows, panel controls and group rights from the last root render. */
    #[Locked]
    public ?string $liveSignature = null;

    #[Locked]
    public bool $canRespondToMessageRequest = false;

    #[Locked]
    public bool $hasPendingOutgoingMessageRequest = false;

    #[Locked]
    public ?int $editingMessageId = null;

    // The edit draft survives paging. Only opening it should move focus.
    private bool $focusMessageEditor = false;

    #[FlatInput]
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

        if ($panel->hasMessagePinning()) {
            $listeners["echo-private:{$channelName},.Wirechat\\Wirechat\\Events\\PinsUpdated"] = '$refresh';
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

        if ($this->unreadBelow > 0) {
            $this->countUnreadBelow();
        }

        // A gallery can have fetched items outside the current Livewire window.
        $this->reportWithdrawals([$id]);
        $this->refreshConversationList();
        if (! $this->windowChanged && ! in_array($id, $this->shownPins, true)) {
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
            || ($this->olderId !== null && $this->historyCursor($newMessage) < [$this->olderCreatedAt, $this->olderId])) {
            $this->skipRenderForIgnoredEvent();

            return;
        }

        // A jump can be inside the last page. An available tail alone says
        // nothing about the reader's position within that page.
        if ($this->readingHistory || $this->anchorId !== null) {
            $this->syncCanLoadFlags();
            $this->countUnreadBelow();
            $this->refreshConversationList();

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
        $this->countUnreadBelow();

        $this->refreshConversationList();
    }

    public function setReply(string $id): void
    {
        abort_unless($this->panel()->hasMessageReplyAction(), 403);

        $query = Wirechat::messageModelClass()::query();
        $message = $query->whereKey($this->decryptRecordKey($id, $query->getModel()))
            ->where('conversation_id', $this->conversation->id)
            ->firstOrFail();

        abort_unless($this->auth->belongsToConversation($this->conversation), 403);
        abort_unless(Access::message($this->auth, 'reply', $message, $this->conversation, $this->authParticipant), 403);

        $this->replyMessage = $message;
        $this->replyQuote = null;
        $this->dispatch('focus-input-field');
        $this->refreshComposerPreviews();
    }

    /**
     * Reply to a part of a message. The browser only says which part: the text
     * is taken only if the message has it, else this is a plain reply.
     */
    public function setQuotedReply(string $id, mixed $quote = null, mixed $offset = 0): void
    {
        abort_unless($this->panel()->hasMessageQuoteAction(), 403);
        $this->setReply($id);

        if (is_string($quote) && ($found = $this->replyMessage->findQuote($quote, is_int($offset) ? $offset : 0))) {
            $this->replyQuote = ['id' => (int) $this->replyMessage->getKey(), 'text' => $found['text'], 'offset' => $found['offset']];
            $this->refreshComposerPreviews();
        }
    }

    public function removeReply()
    {
        $this->replyMessage = null;
        $this->replyQuote = null;
        $this->refreshComposerPreviews();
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
            ->contains(fn (Message $message): bool => trim((string) $message->body) === trim($text));
    }

    public function resetAttachmentErrors()
    {
        $this->resetErrorBag(['media', 'media.*', 'files', 'files.*']);
        $this->refreshComposerPreviews();
    }

    public function updatedRecording(): void
    {
        $this->resetErrorBag('recording');

        // The local recorder owns the preview. Livewire still returns the
        // upload event and file reference. Sending needs the entire window.
        if ($this->recording instanceof TemporaryUploadedFile
            && ($this->panel()->hasVoiceMessages() || $this->panel()->hasVideoMessages())
            && $this->canKeepChatWindow(['_finishUpload']) && $this->postingAllowed) {
            $this->skipRender();
        }
    }

    /**
     * Puts the pending attachments of one kind in the order of the given temporary
     * file names. Anything but each current name exactly once changes nothing.
     */
    public function reorderUploads(mixed $field, mixed $names): void
    {
        abort_unless(in_array($field, ['files', 'media'], true) && is_array($names), 422);

        $uploads = [];
        foreach ($this->{$field} as $upload) {
            if ($upload instanceof TemporaryUploadedFile) {
                $uploads[$upload->getFilename()] = $upload;
            }
        }

        $ordered = [];
        foreach ($names as $name) {
            if (is_string($name) && isset($uploads[$name])) {
                $ordered[$name] = $uploads[$name];
            }
        }

        // A list from before another upload or removal is not applied.
        if (count($names) === count($this->{$field}) && count($ordered) === count($names)) {
            $this->{$field} = array_values($ordered);
        }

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
            'setReply', 'setQuotedReply', 'removeReply', 'resetAttachmentErrors', '_finishUpload', '_removeUpload', 'reorderUploads',
        ];
        if (! $this->canKeepChatWindow($methods)) {
            return;
        }

        if (! $this->postingAllowed) {
            return;
        }

        $this->renderIsland('composer-previews', with: ['onlyPreviews' => true]);
    }

    /** @param  list<string>  $methods */
    private function canKeepChatWindow(array $methods): bool
    {
        return static::class === self::class
            && ! $this->uploadFailed && ! $this->canRespondToMessageRequest && ! $this->hasPendingOutgoingMessageRequest
            && $this->requestCanRenderIsland($methods, $this->liveTypedProperties())
            && ChatFooter::canKeepWindow()
            && $this->liveViewIsCurrent();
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
            && $this->postingAllowed;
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

    public function muteConversation(mixed $duration): void
    {
        abort_unless(in_array($duration, Mute::DURATIONS, true), 422);

        $this->setMute($duration);
    }

    public function unmuteConversation(): void
    {
        $this->setMute(null);
    }

    private function setMute(?string $duration): void
    {
        abort_unless(auth()->check() && $this->canStillRead(), 403);
        abort_unless($this->authParticipant !== null && ! $this->conversation->isSelf()
            && ! ($this->conversation->isPrivate() && $this->conversation->hasActiveMessageRequest()), 403);

        Mute::set($this->authParticipant, $duration);
        $this->dispatch('refresh')->to(Chats::class);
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

        $this->reset('media', 'files', 'recording', 'body', 'replyMessage', 'anchorId');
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
        $perMinute = max(1, (int) config('wirechat.messages_per_minute', 60));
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

    /**
     * Send the uploaded recording as a voice message. The typed draft and the
     * selected files stay as they are. The token identifies the recording, so
     * that a repeated request cannot send it twice.
     */
    public function sendVoiceMessage(mixed $duration = null, mixed $token = null): bool
    {
        return $this->sendRecording('voice', $duration, $token);
    }

    public function sendVideoMessage(mixed $duration = null, mixed $token = null): bool
    {
        return $this->sendRecording('video_message', $duration, $token);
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

    /** @return array{id: int, text: string, offset: int}|null */
    private function activeQuote(): ?array
    {
        return $this->replyQuote !== null && $this->replyQuote['id'] === (int) $this->replyMessage?->getKey()
            ? $this->replyQuote
            : null;
    }

    /**
     * The `meta` entry for the reply being sent. A quote that left the original
     * since it was chosen is dropped, and the reply goes without it.
     *
     * @return array<string, mixed>
     */
    private function quoteForSend(): array
    {
        $quote = $this->activeQuote();
        if ($quote === null || ! $this->panel()->hasMessageQuoteAction()) {
            return [];
        }

        $query = Wirechat::messageModelClass()::query();
        $found = $query->whereKey($quote['id'])->where('conversation_id', $this->conversation->id)
            ->first()?->findQuote($quote['text'], $quote['offset']);

        return $found ? Wirechat::messageModelClass()::quoteMeta($found) : [];
    }

    private function sendRecording(string $kind, mixed $duration, mixed $token): bool
    {
        $this->authorizeSend();

        $panel = $this->panel();
        abort_unless($kind === 'voice' ? $panel->hasVoiceMessages() : $panel->hasVideoMessages(), 403);

        if ($this->conversation->isPrivate() && $this->receiver instanceof Model && $this->auth instanceof Model
            && ! app(Privacy::class)->allows($this->receiver, $this->auth, PrivacySetting::VOICE_MESSAGES)) {
            return $this->rejectRecording(__('wirechat::privacy.voice_refused'));
        }
        abort_unless(is_string($token) && Str::isUuid($token), 422);

        $maxDuration = $kind === 'voice' ? $panel->getVoiceMessageMaxDuration() : $panel->getVideoMessageMaxDuration();
        // Reported by the browser, so only used for display and kept within the limit.
        $seconds = is_numeric($duration) && $duration > 0 ? (int) min($maxDuration, max(1, round((float) $duration))) : null;

        $key = 'wirechat:send-retry:'.hash('sha256', serialize([
            'recording', $kind, strtolower($token), $this->conversation->getKey(), $this->authParticipant->getKey(),
        ]));

        return (bool) $this->sendWithRetryProtection(
            $key,
            fn (?\Closure $remember = null) => $this->sendNewRecording($kind, $seconds, $remember),
            function (): bool {
                $this->reloadLoadedWindow();
                $this->finishRecording();

                return true;
            },
        );
    }

    private function sendNewRecording(string $kind, ?int $duration, ?\Closure $rememberSend): bool
    {
        $this->rateLimit();
        $this->resetErrorBag('recording');

        $upload = $this->recording;
        $label = __($kind === 'voice' ? 'wirechat::chat.recording.voice_message' : 'wirechat::chat.recording.video_message');

        if (! $upload instanceof TemporaryUploadedFile || ! $upload->exists()) {
            return $this->rejectRecording(__('wirechat::chat.labels.upload_failed'));
        }

        $max = $kind === 'voice' ? $this->panel()->getVoiceMessageMaxUploadSize() : $this->panel()->getVideoMessageMaxUploadSize();

        if ($upload->getSize() > $max * 1024) {
            return $this->rejectRecording(__('wirechat::validation.max.file', ['attribute' => $label, 'max' => $max]));
        }

        // Judged by the file's contents. Browsers record audio into WebM and MP4
        // containers, which are detected as video.
        $types = $kind === 'voice' ? [
            'audio/webm' => ['audio/webm', 'webm'], 'video/webm' => ['audio/webm', 'webm'],
            'audio/mp4' => ['audio/mp4', 'm4a'], 'video/mp4' => ['audio/mp4', 'm4a'],
            'audio/x-m4a' => ['audio/mp4', 'm4a'], 'audio/m4a' => ['audio/mp4', 'm4a'],
            'audio/ogg' => ['audio/ogg', 'ogg'], 'application/ogg' => ['audio/ogg', 'ogg'],
            'audio/mpeg' => ['audio/mpeg', 'mp3'],
        ] : [
            'video/webm' => ['video/webm', 'webm'], 'video/x-matroska' => ['video/webm', 'webm'],
            'video/mp4' => ['video/mp4', 'mp4'], 'video/x-m4v' => ['video/mp4', 'mp4'],
            'video/quicktime' => ['video/quicktime', 'mov'], 'video/3gpp' => ['video/3gpp', '3gp'],
        ];

        if (($type = $types[$upload->getMimeType()] ?? null) === null) {
            return $this->rejectRecording(__('wirechat::validation.mimes', [
                'attribute' => $label,
                'values' => implode(', ', array_unique(array_column($types, 1))),
            ]));
        }

        $request = $this->conversation->pendingRequestLimiting($this->auth, $this->panel());

        if ($request && ! $this->reservePendingSlots($request, 1)) {
            return false;
        }

        try {
            $this->persistSend([$upload], $rememberSend, [
                'kind' => $kind,
                'duration' => $duration,
                'mime' => $type[0],
                'extension' => $type[1],
                'name' => ($kind === 'voice' ? 'voice-message.' : 'video-message.').$type[1],
            ]);
        } catch (\Throwable $failure) {
            $this->handleSendFailure($failure, $request, 1);

            return false;
        }

        $this->finishRecording();

        return true;
    }

    private function rejectRecording(string $message): bool
    {
        $this->addError('recording', $message);
        $this->dispatch('wirechat-toast', type: ToastType::Warning->value, message: $message);

        return false;
    }

    private function finishRecording(): void
    {
        $this->refreshConversationList();
        $this->reset('recording');
        $this->resetErrorBag('recording');
        $this->dispatch('scroll-bottom');
        $this->removeReply();
    }

    /**
     * @param  \Closure(?\Closure=): mixed  $send  stores and delivers, calling its argument once committed
     * @param  \Closure(): mixed  $alreadySent
     */
    private function sendWithRetryProtection(string $key, \Closure $send, \Closure $alreadySent)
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

        // Claimed before any file is stored. A multi-file send creates several messages.
        $count = count($attachments) + (filled($this->body) ? 1 : 0);
        $request = $this->conversation->pendingRequestLimiting($this->auth, $this->panel());

        if ($request && ! $this->reservePendingSlots($request, $count)) {
            return;
        }

        try {
            $this->persistSend($attachments, $rememberSend);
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
        $this->refreshConversationList();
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
     */
    private function persistSend(array $uploads, ?\Closure $rememberSend, ?array $recorded = null): void
    {
        $messageModel = Wirechat::messageModelClass();
        $connection = (new $messageModel)->getConnection();
        $diskName = Wirechat::storage()->disk();
        $disk = null;
        $directory = Wirechat::storage()->attachmentsDirectory();
        $paths = [];
        $attachments = [];
        $tiles = [];

        try {
            // Stage uploads before opening the database transaction.
            foreach ($uploads as $upload) {
                $disk ??= Storage::disk($diskName);
                $extension = $recorded['extension'] ?? $upload->guessExtension();
                $fileName = Str::random(40).($extension ? '.'.$extension : '');
                $path = trim($directory.'/'.$fileName, '/');
                $stream = $upload->readStream();

                if (! is_resource($stream)) {
                    throw new RuntimeException('Unable to read a chat attachment.');
                }

                $paths[] = $path;

                // Only what was sent as a photo: files stay as they are.
                $cleaned = $recorded === null && $this->panel()->hasPhotoCompression() && in_array($upload, $this->media, true)
                    ? ImageMetadata::stripped($upload->get())
                    : null;

                try {
                    if (! $disk->put($path, $cleaned ?? $stream)) {
                        throw new RuntimeException('Unable to store a chat attachment.');
                    }
                } finally {
                    // A storage adapter may close the stream after writing it.
                    if (get_resource_type($stream) === 'stream') {
                        fclose($stream);
                    }
                }

                $mimeType = $recorded['mime'] ?? Wirechat::attachmentModelClass()::resolveMimeType($upload, $path, $diskName);
                $meta = AttachmentMeta::fromUploadedFile($upload, $mimeType);

                if ($cleaned !== null) {
                    $meta = AttachmentMeta::fromArray(['size' => strlen($cleaned)] + $meta->toArray());
                }

                if ($recorded !== null) {
                    $meta = $meta->withRecording($recorded['kind'], $recorded['duration']);
                }

                if ($recorded === null && in_array($upload, $this->media, true)
                    && (str_starts_with((string) $mimeType, 'image/') || str_starts_with((string) $mimeType, 'video/'))) {
                    $tiles[] = count($attachments);
                }

                $attachments[] = [
                    'file_path' => $path,
                    'file_name' => $fileName,
                    'original_name' => $recorded['name'] ?? $upload->getClientOriginalName(),
                    'mime_type' => $mimeType,
                    'url' => $disk->url($path),
                    'meta' => $meta->toArray(),
                ];
            }

            // Photos and videos sent together are shown as one album.
            $album = count($tiles) > 1 ? ['album' => Str::random(16)] : [];

            $messages = $connection->transaction(function () use ($messageModel, $attachments, $album, $tiles, $connection, $disk, $rememberSend, $recorded, &$paths) {
                $connection->afterCommit(static function () use ($rememberSend, &$paths): void {
                    $paths = [];
                    $rememberSend?->__invoke();
                });

                $messages = [];
                // Stored once: with the text if there is one, else with the first file.
                $quote = $this->quoteForSend();
                $hasText = $recorded === null && filled($this->body);
                $attributes = [
                    'conversation_id' => $this->conversation->id,
                    'participant_id' => $this->authParticipant->getKey(),
                ];

                foreach ($attachments as $index => $attachment) {
                    $meta = ($index === 0 && ! $hasText ? $quote : []) + (in_array($index, $tiles, true) ? $album : []);
                    $message = $messageModel::create($attributes + [
                        'reply_id' => $index === 0 ? $this->replyMessage?->id : null,
                        'type' => MessageType::ATTACHMENT,
                    ] + ($meta === [] ? [] : ['meta' => $meta]));

                    if (! $message->exists || ! $message->attachment()->create($attachment)->exists) {
                        throw new MessageWriteCancelled;
                    }

                    $messages[] = $message;
                }

                if ($hasText) {
                    $meta = $quote + $this->mentionsForSend()
                        + ($messages === [] ? [] : ['caption_of' => array_map(fn ($file) => $file->getKey(), $messages)]);
                    $message = $messageModel::create($attributes + [
                        'reply_id' => $this->replyMessage?->id,
                        'body' => $this->body,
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

    private function resolveDeletionTarget(string $id): Message
    {
        abort_unless($this->panel()->hasDeleteMessageActions(), 403);
        abort_unless(auth()->check(), 401);

        $query = Wirechat::messageModelClass()::query();
        $message = $query->whereKey($this->decryptRecordKey($id, $query->getModel()))->firstOrFail();
        abort_unless((string) $message->conversation_id === (string) $this->conversation->getKey(), 403);
        abort_unless($message->conversation && $this->auth->belongsToConversation($message->conversation), 403);

        return $message;
    }

    private function notifyIncompleteAction(): void
    {
        $this->dispatch('wirechat-toast', type: ToastType::Error->value, message: __('wirechat::errors.action_incomplete'));
    }

    private function finishDeletion(Message $message, bool $removed): bool
    {
        if (! $removed) {
            $this->notifyIncompleteAction();

            return false;
        }

        $this->removeMessage($message);
        $this->refreshConversationList();

        return true;
    }

    public function deleteForMe(string $id): void
    {
        $message = $this->resolveDeletionTarget($id);
        abort_unless(Access::message($this->auth, 'deleteForMe', $message, $this->conversation, $this->authParticipant), 403);

        // A host can veto the final purge after both participants have already hidden the message.
        $hidden = $message->deleteFor($this->auth) !== false
            || ! $this->conversation->messages()->useWritePdo()->whereKey($message->getKey())->exists();
        $this->finishDeletion($message, $hidden);
    }

    public function deleteForEveryone(string $id): void
    {
        $message = $this->resolveDeletionTarget($id);
        $authParticipant = $this->conversation->participant($this->auth);
        abort_unless(Access::message($this->auth, 'deleteForEveryone', $message, $this->conversation, $authParticipant), 403);

        // A quoted parent remains available through the existing reply relation.
        $deleted = $message->hasReply() ? $message->delete() : $message->forceDelete();
        if (! $this->finishDeletion($message, (bool) $deleted)) {
            return;
        }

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
        $this->editMentionIds = [];
        $this->focusMessageEditor = true;
    }

    public function cancelEditingMessage(): void
    {
        $this->resetErrorBag('editBody');
        unset($this->errorsBeforeUpload['editBody']);
        $this->editingMessageId = null;
        $this->editBody = '';
        $this->editMentionIds = [];
    }

    /**
     * Save the message opened with startEditingMessage().
     */
    public function updateMessage(): void
    {
        abort_unless($this->editingMessageId !== null, 404);

        $message = $this->resolveEditableMessage(encrypt($this->editingMessageId));

        $this->validateOnly('editBody', ['editBody' => 'required|string|max:'.$this->panel()->getMaxMessageLength()]);

        $mentions = Mentions::resolve($this->conversation, $this->editMentionIds, $this->editBody);
        $current = $message->meta['mentions'] ?? [];

        if ($this->editBody === (string) $message->body && Mentions::merge($current, $mentions) === Mentions::merge($current, [])) {
            $this->cancelEditingMessage();

            return;
        }

        $this->rateLimit();

        // While a request is pending, new text counts like a new message.
        $request = $this->conversation->pendingRequestLimiting($this->auth, $this->panel());

        if ($request && ! $this->reservePendingSlots($request, 1)) {
            return;
        }

        $saved = false;
        try {
            $saved = $message->editBody($this->editBody, $mentions);
        } finally {
            if (! $saved) {
                $request?->releasePendingMessages(1);
            }
        }

        if (! $saved) {
            $this->notifyIncompleteAction();

            return;
        }

        $this->cancelEditingMessage();
        $this->syncLoadedMessage($message);
        $this->refreshConversationList();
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
        $existing = $reactionModel::query()->useWritePdo()->where($key)->first();

        // Compared in PHP: some database collations treat different emojis as equal.
        if ($existing?->emoji === $emoji) {
            $changed = $existing->delete();
        } else {
            // Reuse the toggle lookup. A concurrent insert can win the unique
            // pair after a miss. In that case apply the requested choice to it.
            $reaction = $existing ?? $reactionModel::query()->createOrFirst($key, ['emoji' => $emoji]);
            $changed = $reaction->exists
                && ($reaction->wasRecentlyCreated || $reaction->fill(['emoji' => $emoji])->save());
        }

        if (! $changed) {
            $this->notifyIncompleteAction();

            return;
        }

        $this->syncLoadedMessage($message);
        if ($existing?->emoji !== $emoji) {
            $this->dispatch('wc-reacted', id: $message->getKey(), emoji: $emoji);
        }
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
        if (! $affectsWindow && $this->replyMessage?->getKey() !== $id && ! in_array($id, $this->shownPins, true)) {
            $this->skipRenderForIgnoredEvent();
        }

        $this->refreshConversationList();
    }

    /** The history, quote and media dialog must use the same request-local visibility decision. */
    #[Computed]
    protected function attachmentsHidden(): bool
    {
        return $this->conversation->hidesAttachmentsFrom($this->auth, $this->panel());
    }

    /** The signature, menu and composer share this decision. Writes reauthorize separately. */
    #[Computed]
    protected function postingAllowed(): bool
    {
        return $this->canPostMessages();
    }

    /** A host policy can change without changing this participant's role. */
    #[Computed]
    protected function canReviewRequests(): bool
    {
        return $this->conversation->isGroup()
            && $this->reviewsJoinRequests($this->conversation->group, $this->authParticipant);
    }

    /** Resolve panel callbacks once for the signature, history rows and their nested views. */
    #[Computed]
    protected function messageOptions(): array
    {
        $panel = $this->panel();
        $reactions = $panel->hasMessageReactions();

        return [
            'canParseMessageUrls' => $panel->canParseMessageUrls(),
            'hasSolidColorTone' => $panel->hasSolidColorTone(),
            'copyEnabled' => $panel->hasCopyMessageAction(),
            'downloadEnabled' => $panel->hasDownloadAttachmentAction(),
            'editEnabled' => $panel->hasEditMessageAction(),
            'replyEnabled' => $panel->hasMessageReplyAction(),
            'quoteEnabled' => $panel->hasMessageQuoteAction(),
            'forwardEnabled' => $panel->hasMessageForwarding(),
            'pinEnabled' => $panel->hasMessagePinning(),
            'deleteEnabled' => $panel->hasDeleteMessageActions(),
            'deleteForBothEnabled' => $panel->hasDeleteAnyMessageInPrivateChats(),
            'hasReactions' => $reactions,
            'readTimesEnabled' => $panel->hasMessageReadTimes(),
            'reactionEmojis' => $reactions ? $panel->getReactionEmojis() : [],
        ];
    }

    /** Whether the user may currently write to this conversation. */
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
            return $this->canSendMessage()
                && Access::conversation($this->auth, 'sendMessage', $this->conversation, $participant, $this->receiver instanceof Model ? $this->receiver : null);
        }

        if ($this->conversation->isSelf() && ! $this->panel()->hasSelfMessaging()) {
            return false;
        }

        return $this->conversation->acceptsPostsFrom($participant)
            && Access::conversation($this->auth, 'sendMessage', $this->conversation, $participant);
    }

    /**
     * A message of this conversation that the user can currently see.
     */
    private function resolveActionableMessage(string $id): Message
    {
        abort_unless(auth()->check(), 401);
        abort_unless($this->auth->canAccessWirechatPanel($this->panel()), 403);
        abort_unless($this->auth->belongsToConversation($this->conversation), 403);

        $messages = $this->conversation->messages();
        /** @var Message $message */
        $message = $messages->whereKey($this->decryptRecordKey($id, $messages->getRelated()))->firstOrFail();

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
            // A deletion or per-viewer withdrawal can land between the write
            // and this scoped read. Never render the pre-action copy again.
            $this->removeMessage($message);
            $this->refreshConversationList();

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
        return $message->created_at === null ? '—' : Helper::formatChatDate($message->created_at);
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
            ->uniqueStrict('id')->sortBy($this->historyCursor(...)));
        $this->syncCanLoadFlags();
    }

    /** @return array{?string, int} */
    private function historyCursor(Message $message): array
    {
        // SQLite compares the stored timestamp, including trailing zeros.
        // A Carbon binding would truncate imported fractions to seconds.
        $at = $message->getRawOriginal('created_at');

        return [is_string($at) ? $at : $message->created_at?->toDateTimeString(), (int) $message->id];
    }

    private function historyQuery(): MessageHistory
    {
        // Both locked boundaries share a timestamp, as in bulk imports.
        $sameTime = $this->olderCreatedAt !== null && $this->olderCreatedAt === $this->newerCreatedAt
            && $this->olderId !== $this->newerId;

        return new MessageHistory($this->conversation, splitTies: $sameTime);
    }

    /** Candidate IDs for the exact count. The query checks current membership and visibility. */
    private function recentAuthorIds(): array
    {
        if (static::class !== self::class || ! $this->authParticipant
            || $this->authParticipant->conversation_cleared_at !== null
            || $this->authParticipant->conversation_deleted_at !== null) {
            return [];
        }

        // A lookup per message costs more on a miss. Only try it when
        // the loaded page averages at least two rows per sender.
        $ids = $this->flattenLoadedMessages()->pluck('participant_id')->filter();
        $authors = $ids->unique()->values();

        return $authors->count() * 2 <= $ids->count() ? $authors->all() : [];
    }

    private function hasUnloadedMessagesBesides(Message $message): bool
    {
        $unloaded = $this->newerId !== null
            ? $this->historyQuery()->after($this->newerCreatedAt, $this->newerId)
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
        $messages = $this->historyQuery()->newerPage(
            $this->olderCreatedAt, $oldest->id, min($loaded->count(), $this->windowLimit()) + $this->chunk, inclusive: true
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
        if (! isset($this->olderId, $this->newerId)) {
            return;
        }

        $from = $this->evictedOlderFrom ?? [$this->olderCreatedAt, $this->olderId];
        $through = $this->evictedNewerThrough ?? [$this->newerCreatedAt, $this->newerId];
        $left = $this->historyCursor($first);
        $right = $this->historyCursor($last);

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

        [$this->olderCreatedAt, $this->olderId] = $this->historyCursor($oldest);
        [$this->newerCreatedAt, $this->newerId] = $this->historyCursor($newest);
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
        $history = $this->historyQuery();
        $this->canLoadOlder = $older ?? $history->hasOlder($this->olderCreatedAt, $oldest->id);
        $this->canLoadNewer = $newer ?? $history->after($this->newerCreatedAt, $newest->id)->exists();
        $this->canLoadMore = $this->canLoadOlder;

        // Even a partial page can restore the rest of an evicted range
        // after a deletion, without displacing rows at the opposite end.
        $left = [$this->olderCreatedAt, $this->olderId];
        $cursor = [$this->newerCreatedAt, (int) $newest->id];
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
    public function hydrateLoadedMessages()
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
        $visible = $this->historyQuery()->restoreWindow($ids);

        $previousDays = collect($this->loadedMessages)->keys()->all();
        $visibleIds = $visible->modelKeys();
        $changedRows = $trimmed || $ids !== $visibleIds;
        $this->setLoadedMessagesFromFlat($visible, replacing: $trimmed);
        $this->windowChanged = $this->windowChanged || $changedRows || $previousDays !== $this->loadedMessages->keys()->all();
        if ($changedRows) {
            $this->reportWithdrawals(array_diff($ids, $visibleIds));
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

    /** @param  array<int, int>  $ids */
    private function reportWithdrawals(array $ids): void
    {
        // Hydration and the subsequent broadcast action can discover the same removal.
        $new = array_values(array_diff($ids, $this->reportedWithdrawals));
        if ($new !== []) {
            array_push($this->reportedWithdrawals, ...$new);
            $this->dispatch('wc-messages-removed', ids: $new)->self();
        }
    }

    private function removeMessage(Message $message): void
    {
        $this->reportWithdrawals([$message->getKey()]);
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
        $this->refreshConversationList();

        // scroll to bottom
        $this->dispatch('scroll-bottom');

        MessageDelivery::afterCommit($message, fn () => $this->dispatchMessageCreatedEvent($message));
    }

    /**
     * Copies forwarded into this chat from its own dialog.
     */
    #[On('wc-forwarded')]
    public function showForwarded(mixed $messages = []): void
    {
        if (! is_array($messages) || $messages === [] || $this->conversationUnavailable) {
            return;
        }

        $loaded = $this->flattenLoadedMessages();
        $copies = $this->conversation->messages()->whereKey(array_slice(array_filter($messages, is_int(...)), 0, 101))->get()
            ->reject(fn (Message $message): bool => $loaded->contains('id', $message->getKey()));

        if ($copies->isNotEmpty()) {
            $this->pushMessages($copies->values()->all());
        }
    }

    /**
     * The chat with the person a forwarded message came from, while they let it be linked.
     */
    public function openForwardAuthor(string $id): mixed
    {
        $origin = data_get($this->resolveActionableMessage($id)->meta, 'forwarded');
        $author = is_array($origin) ? app(MessageForwarder::class)->author($origin) : null;

        abort_unless($author !== null && $this->panel()->hasMessageForwarding(), 404);

        if ($this->auth instanceof Model && $author->is($this->auth)) {
            return null;
        }

        abort_unless(Access::createChats($this->auth) && $this->auth->canSendMessageTo($author), 403, __('wirechat::errors.cannot_message_user'));

        if (! $this->withinRateLimit('chats')) {
            return null;
        }

        $conversation = $this->panel()->hasMessageRequests()
            ? $this->auth->sendMessageRequestTo($author)
            : $this->auth->createConversationWith($author);

        if (! $conversation) {
            $this->dispatch('wirechat-toast', type: ToastType::Warning->value, message: __('wirechat::chat.message_request.messages.unavailable'));

            return null;
        }

        return $this->navigateToChat($conversation->getKey());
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
        $history = $this->historyQuery();
        [$at, $id] = $this->historyCursor($anchor);
        $before = $history->olderPage($at, $id, $this->chunk + 1);
        $after = $history->newerPage($at, $id, $this->chunk + 1);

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

        if (! $this->canLoadOlder || ! $this->olderId) {
            return;
        }

        $page = $this->historyQuery()->olderPage($this->olderCreatedAt, $this->olderId, $this->chunk + 1);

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

        if (! $this->canLoadNewer || ! $this->newerId) {
            return;
        }

        $page = $this->historyQuery()->newerPage($this->newerCreatedAt, $this->newerId, $this->chunk + 1);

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
            $this->refreshConversationList();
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

        if (! $this->readingHistory && ! $this->canLoadNewer) {
            $this->unreadBelow = 0;
        }
    }

    /** Only a reader away from the latest message has anything to count. */
    private function countUnreadBelow(): void
    {
        $this->unreadBelow = $this->auth instanceof Model && ($this->readingHistory || $this->canLoadNewer || $this->anchorId !== null)
            ? $this->conversation->getUnreadCountFor($this->auth)
            : 0;
    }

    /**
     * The button that returns to the latest message from older history. The
     * browser confirms the read once the latest message is really visible.
     */
    public function showLatest(): void
    {
        if (! $this->canStillRead()) {
            return;
        }

        $this->loadLatestWindow();
        $this->pendingReadId = $this->tailNeedsReceipt() ? $this->newerId : null;
        $this->unreadBelow = 0;
        $this->dispatch('scroll-bottom');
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
        $more = $this->historyQuery()->after($this->newerCreatedAt, $id)->useWritePdo()->exists();
        $this->syncCanLoadFlags(newer: $more);
        $this->markLoadedTailRead();
        $this->refreshConversationList();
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
        $history = $this->historyQuery();
        // Host hooks can inspect the total before the first page is loaded.
        $this->totalMessageCount = static::class === self::class && $history->usesDefaultVisibility()
            ? null : $history->visibleCount();
        $this->initializeParticipants();
        $this->syncMessageRequestState();
        if ($this->authParticipant?->conversation_deleted_at !== null) {
            // Finalization can expire the deletion marker. Keep the original read point.
            $this->totalMessageCount ??= $history->visibleCount();
        }
        // Read before opening marks the chat read.
        $this->unreadSpan = $this->unreadSpan();
        $this->finalizeConversationState();
        $this->readAccessChecked = true;
        $this->loadLatestWindow();
        $this->readAccessChecked = false;
        $this->unreadAbove = $this->mayHaveOlderUnread();

        $this->totalMessageCount ??= $history->visibleCount($this->recentAuthorIds());
    }

    /** Whether to offer the way up to the first unread message. Asks no query. */
    public function offersFirstUnread(): bool
    {
        return $this->unreadAbove && $this->mayHaveOlderUnread();
    }

    private function mayHaveOlderUnread(): bool
    {
        if ($this->unreadSpan === null || ! $this->canLoadOlder) {
            return false;
        }

        $oldest = $this->flattenLoadedMessages()->first();

        // The oldest loaded one is itself newer than what was read last.
        return $oldest instanceof Message && ($this->unreadSpan[0] === ''
            || (string) $oldest->created_at?->format('Y-m-d H:i:s.u') > $this->unreadSpan[0]);
    }

    /** Goes to the first message that was unread when the chat was opened. The browser names no message. */
    public function openFirstUnread(): void
    {
        if (! $this->canStillRead() || ! $this->offersFirstUnread()) {
            return;
        }

        [$since, $until] = $this->unreadSpan;
        $unread = $this->conversation->messages()
            ->fromOthers($this->authParticipant?->getKey())
            ->where('created_at', '<=', $until);
        if ($since !== '') {
            $unread->where('created_at', '>', $since);
        }
        $first = $unread->orderBy('created_at')->orderBy('id')->first(['id']);
        $this->unreadAbove = false;

        if ($first === null) {
            return;
        }

        $this->firstUnreadId = (int) $first->getKey();
        $this->jumpToMessage($this->firstUnreadId);
    }

    /** @return array{string, string}|null */
    private function unreadSpan(): ?array
    {
        if (! $this->authParticipant) {
            return null;
        }

        return [
            (string) $this->authParticipant->conversation_read_at?->format('Y-m-d H:i:s.u'),
            now()->format('Y-m-d H:i:s.u'),
        ];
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
            ->forPanel($panel->getId())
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

    /** A request decision and the current action can both invalidate the same list. */
    private function refreshConversationList(string $target = 'wirechat.chats'): void
    {
        if (! $this->listRefreshQueued) {
            $this->listRefreshQueued = true;
            $this->dispatch('refresh')->to($target);
        }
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

        if (! $this->conversationUnavailable) {
            $this->countUnreadBelow();
        }
    }

    protected function refreshConversationContext(bool $reloadMessages = false): void
    {
        if (! $this->restoreAccessibleConversation()) {
            return;
        }

        $this->initializeParticipants();
        $this->syncMessageRequestState();

        if ($reloadMessages) {
            $this->totalMessageCount = $this->historyQuery()->visibleCount($this->recentAuthorIds());
            $this->reloadLoadedWindow();

            $this->markLoadedTailRead();

            $this->refreshConversationList(Chats::class);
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
        $this->refreshConversationList(Chats::class);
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

        if (! $this->isCurrentRequestUpdate($event)) {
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
        if ($this->requestIsSingleCall(allowedUpdates: $this->liveTypedProperties()) && $this->liveViewIsCurrent()) {
            $this->skipRender();
        }
    }

    private function isCurrentRequestUpdate(mixed $event): bool
    {
        $id = is_array($event) ? ($event['conversation_id'] ?? null) : null;

        return $this->panel()->hasMessageRequests()
            && (is_string($id) || is_int($id)) && (string) $id === (string) $this->conversationId
            && ($event['panel'] ?? $event['panel_id'] ?? $this->panel) === $this->panel;
    }

    /** An acceptance in another tab can arrive without a broadcast. */
    private function recheckPendingRequest(?array $call): void
    {
        $method = $call['method'] ?? null;
        // A stale decision still goes through its transactional pending-row check.
        if (in_array($method, ['acceptMessageRequest', 'dismissMessageRequest'], true)) {
            return;
        }

        // Both components receive this Echo event. Let the matching handler
        // reload the participants and requests once, from the database.
        $event = $call['params'][0] ?? null;
        $broadcast = $method === '__dispatch' && is_string($event)
            && ($this->getListeners()[$event] ?? null) === 'handleMessageRequestUpdated';
        if ($broadcast && $this->isCurrentRequestUpdate(data_get($call, 'params.1.0'))) {
            return;
        }

        $this->syncMessageRequestState();
        if ($this->canRespondToMessageRequest || $this->hasPendingOutgoingMessageRequest) {
            return;
        }

        $this->windowChanged = true;
        if ($method !== 'resyncConversation') {
            $this->initializeParticipants();
        }
        if (! $broadcast) {
            $this->refreshConversationList();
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
                'refreshChangedMessage', 'showLatest', 'loadLatestWindow', 'loadMore', 'loadMessages', 'loadOlder', 'loadNewer', 'acknowledgeVisibleTail',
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

        if ($this->canRespondToMessageRequest || $this->hasPendingOutgoingMessageRequest) {
            $this->recheckPendingRequest($call);
        }

        $history = $call['metadata']['wirechatHistory'] ?? null;
        // A restored visit can still contain the reply, uploads and retry key
        // from before a send. This hint can only clear that local composer.
        if ($method === 'resyncConversation' && ($history['version'] ?? null) === 1
            && ($history['afterSend'] ?? null) === ($this->sendAttempt ?? $this->getId())) {
            $this->resetSentDraft(is_array($history['keep'] ?? null) ? $history['keep'] : []);
        }
        if (static::class === self::class && in_array($method, ['loadOlder', 'loadNewer'], true)
            && ! isset($call['metadata']['island']) && ($history['version'] ?? null) === 1
            && is_array($history['rows'] ?? null) && count($history['rows']) <= $this->windowLimit()) {
            $this->historyRowVersions = $history['rows'];
        }
        $this->readAccessChecked = in_array($method, [
            'loadOlder', 'loadNewer', 'loadLatestWindow', 'showLatest', 'loadMore', 'loadMessages',
            'jumpToMessage', 'resyncConversation', 'syncLiveState',
        ], true) || ($method === '__dispatch' && ($call['params'][0] ?? null) === 'open-attachment');

        if (($call['method'] ?? null) === '_uploadErrored') {
            $field = $call['params'][0] ?? null;
            if (in_array($field, ['files', 'media', 'recording'], true)) {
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
            'historyWindowLimit' => $this->windowLimit(),
            'historyRowVersions' => $this->historyRowVersions,
            'focusMessageEditor' => $this->focusMessageEditor,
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

        return ['conversation' => ['info', 'members', 'permissions', 'deleted', ...$requests]];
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

        // The owner deleted the group elsewhere; its rows stay until the job runs.
        if (in_array('deleted', $scopes, true) && $this->authParticipant?->isOwner() && $this->authParticipant->conversation_deleted_at !== null) {
            $this->closeUnavailableConversation();

            return;
        }

        if (in_array('join-requests', $scopes, true)) {
            $this->announceJoinRequests();
        }

        if ($this->requestIsSingleCall('syncLiveState', $this->liveTypedProperties()) && $this->liveViewIsCurrent()) {
            $this->skipRender();
        }
    }

    /** Even a duplicate can be the first delivery after the user's role changed. */
    protected function liveViewIsCurrent(): bool
    {
        return ! $this->conversationUnavailable && ! $this->windowChanged
            && $this->liveSignature === $this->currentLiveSignature();
    }

    /** Read current controls and restored rows without loading the history relationship graph. */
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
            $this->postingAllowed,
            $this->attachmentsHidden,
            app()->getLocale(),
            $panel->hasPresence(),
            $panel->hasBroadcasting(),
            $panel->hasGroupInvitations(),
            $panel->hasMessageRequests(),
            $this->messageOptions,
            $this->conversation->isGroup()
                ? $this->canReviewRequests
                : [$panel->hasClearChatAction(), $panel->hasDeleteChatAction()],
            $panel->hasAttachments(),
            $panel->getMaxUploads(),
            $panel->hasFileAttachments() ? [$panel->getFileMimes(), $panel->getFileMaxUploadSize()] : null,
            $panel->hasMediaUploads() ? [$panel->getMediaUploadMimes(), $panel->getMediaUploadMaxSize()] : null,
            $panel->hasVoiceMessages() ? [$panel->getVoiceMessageMaxDuration(), $panel->getVoiceMessageMaxUploadSize()] : null,
            $panel->hasVideoMessages() ? [$panel->getVideoMessageMaxDuration(), $panel->getVideoMessageMaxUploadSize()] : null,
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
