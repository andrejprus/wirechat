<?php

namespace Wirechat\Wirechat\Livewire\Chat;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\HtmlString;
use Illuminate\Support\Js;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Attributes\Renderless;
use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\WithPagination;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Wirechat\Wirechat\Enums\ConversationType;
use Wirechat\Wirechat\Enums\MessageRequestStatus;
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
use Wirechat\Wirechat\Livewire\Attributes\FlatInput;
use Wirechat\Wirechat\Livewire\Chats\Chats;
use Wirechat\Wirechat\Livewire\Concerns\AnnouncesMemberCount;
use Wirechat\Wirechat\Livewire\Concerns\ChecksUploadProperties;
use Wirechat\Wirechat\Livewire\Concerns\ComposesReplies;
use Wirechat\Wirechat\Livewire\Concerns\ComposesUploads;
use Wirechat\Wirechat\Livewire\Concerns\EditsMessages;
use Wirechat\Wirechat\Livewire\Concerns\ExtendsReactions;
use Wirechat\Wirechat\Livewire\Concerns\HandlesWirechatActionErrors;
use Wirechat\Wirechat\Livewire\Concerns\HasPanel;
use Wirechat\Wirechat\Livewire\Concerns\InteractsWithAttachmentDownloads;
use Wirechat\Wirechat\Livewire\Concerns\InteractsWithUI;
use Wirechat\Wirechat\Livewire\Concerns\MarksImportantMessages;
use Wirechat\Wirechat\Livewire\Concerns\MarksReplies;
use Wirechat\Wirechat\Livewire\Concerns\MentionsMembers;
use Wirechat\Wirechat\Livewire\Concerns\OpensNextUnread;
use Wirechat\Wirechat\Livewire\Concerns\PinsMessages;
use Wirechat\Wirechat\Livewire\Concerns\RateLimitsActions;
use Wirechat\Wirechat\Livewire\Concerns\ReceivesLiveUpdates;
use Wirechat\Wirechat\Livewire\Concerns\RechecksOpenChat;
use Wirechat\Wirechat\Livewire\Concerns\SendsMessages;
use Wirechat\Wirechat\Livewire\Concerns\SendsRecordings;
use Wirechat\Wirechat\Livewire\Concerns\SendsToasts;
use Wirechat\Wirechat\Livewire\Concerns\ShowsReadTimes;
use Wirechat\Wirechat\Livewire\Concerns\Widget;
use Wirechat\Wirechat\Models\Attachment;
use Wirechat\Wirechat\Models\Conversation;
use Wirechat\Wirechat\Models\Group;
use Wirechat\Wirechat\Models\Invite;
use Wirechat\Wirechat\Models\Message;
use Wirechat\Wirechat\Models\Participant;
use Wirechat\Wirechat\Queries\MessageHistory;
use Wirechat\Wirechat\Queries\PresenceAudience;
use Wirechat\Wirechat\Services\ChatLocks;
use Wirechat\Wirechat\Services\MessageForwarder;
use Wirechat\Wirechat\Services\SecretChats;
use Wirechat\Wirechat\Services\Statuses;
use Wirechat\Wirechat\Support\Access;
use Wirechat\Wirechat\Support\Enums\ToastType;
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
    use AnnouncesMemberCount;
    use ChecksUploadProperties;
    use ComposesReplies;
    use ComposesUploads;
    use EditsMessages;
    use ExtendsReactions;
    use HandlesWirechatActionErrors;
    use HasPanel;
    use InteractsWithAttachmentDownloads;
    use InteractsWithUI;
    use MarksImportantMessages;
    use MarksReplies;
    use MentionsMembers;
    use OpensNextUnread;
    use PinsMessages;
    use RateLimitsActions;
    use ReceivesLiveUpdates;
    use RechecksOpenChat;
    use SendsMessages;
    use SendsRecordings;
    use SendsToasts;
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

    /** Null until the list was asked to refresh; true while only its rows need to. */
    private ?bool $listRefreshQueued = null;

    /** @var list<int> Withdrawals already reported to this chat during the current request. */
    private array $reportedWithdrawals = [];

    private ?int $incomingMessageId = null;

    private bool $conversationUnavailable = false;

    private bool $readAccessChecked = false;

    /** Request-local render hints. Never used to select, authorize or mark a message read. */
    private ?array $historyRowVersions = null;

    #[Locked]
    public $totalMessageCount;

    /** @var array<string, HtmlString> Message menu entries drawn in this request, by what they were drawn for. */
    private array $drawnMenuEntries = [];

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

        if ($panel->hasReplyMarks()) {
            $listeners["echo-private:{$channelName},.Wirechat\\Wirechat\\Events\\ReplyMarksUpdated"] = 'refreshReplyMarks';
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
        $this->refreshConversationList(rowsOnly: true);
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

        // A line about the viewer is theirs by name, but no screen of theirs wrote it.
        if (! $newMessage instanceof Message || ($newMessage->ownedBy($this->auth) && ! $newMessage->isMembershipMessage())
            || ($this->olderId !== null && $this->historyCursor($newMessage) < [$this->olderCreatedAt, $this->olderId])) {
            $this->skipRenderForIgnoredEvent();

            return;
        }

        // A jump can be inside the last page. An available tail alone says
        // nothing about the reader's position within that page.
        if ($this->readingHistory || $this->anchorId !== null) {
            $edges = [$this->canLoadOlder, $this->canLoadNewer, $this->pendingReadId];
            $this->syncCanLoadFlags();
            $this->countUnreadBelow();
            $this->refreshConversationList(rowsOnly: true);

            // No row is added here, and the browser reads the flags and the count
            // without one. The first message past the loaded end still renders:
            // the recovery of a clipped end waits for that morph.
            if ($this->canLoadNewer && $edges === [$this->canLoadOlder, $this->canLoadNewer, $this->pendingReadId]
                && static::class === self::class && ChatFooter::canKeepHistory()) {
                $this->skipRenderForIgnoredEvent();
            }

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

        $this->refreshConversationList(rowsOnly: true);
    }

    /**
     * Delete conversation  */
    public function deleteConversation()
    {
        abort_unless(auth()->check(), 401);
        abort_unless($this->panel()->hasDeleteChatAction(), 403);
        abort_unless($this->authParticipant !== null, 403, __('wirechat::chat.message_request.messages.accept_required'));
        abort_unless($this->conversation->isSelf() || $this->conversation->isPrivate(), 403, __('wirechat::errors.not_for_groups'));
        abort_unless(Access::removableChat($this->conversation), 403);

        // delete conversation
        $this->conversation->deleteFor($this->auth);

        $this->handleComponentTermination(
            redirectRoute: $this->panel()->chatsUrl(),
            events: [
                'close-chat',
                Chats::class => ['chat-deleted',  [$this->conversation->id]],
            ]
        );
        $this->notifyDone(__('wirechat::toasts.chat_deleted'));
    }

    public function muteConversation(mixed $duration): void
    {
        abort_unless(in_array($duration, Mute::DURATIONS, true), 422);

        $this->setMute($duration);
        $this->notifyDone(__('wirechat::toasts.chat_muted'), key: 'chat-mute');
    }

    public function unmuteConversation(): void
    {
        $this->setMute(null);
        $this->notifyDone(__('wirechat::toasts.chat_unmuted'), key: 'chat-mute');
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
        abort_unless(Access::removableChat($this->conversation), 403);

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
        $this->notifyDone(__('wirechat::toasts.chat_cleared'));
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

        $this->notifyDone(__('wirechat::toasts.chat_left'));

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

    private function resolveDeletionTarget(string $id): Message
    {
        abort_unless($this->panel()->hasDeleteMessageActions(), 403);
        abort_unless(auth()->check(), 401);

        $query = Wirechat::messageModelClass()::query();
        $message = $query->whereKey($this->decryptRecordKey($id, $query->getModel()))->firstOrFail();
        abort_unless((string) $message->conversation_id === (string) $this->conversation->getKey(), 403);
        abort_unless($message->conversation && $this->auth->belongsToConversation($message->conversation), 403);
        // "X pinned a message" and its like are not messages to act on.
        abort_if(isset($message->meta['service']), 403);

        return $message;
    }

    private function authorizeDeletion(Message $message, bool $forEveryone, ?Participant $participant): void
    {
        $ability = $forEveryone ? 'deleteForEveryone' : 'deleteForMe';

        abort_unless(Access::message($this->auth, $ability, $message, $this->conversation, $participant), 403);
    }

    private function notifyIncompleteAction(): void
    {
        $this->dispatch('wirechat-toast', type: ToastType::Error->value, message: __('wirechat::errors.action_incomplete'));
    }

    /** Whether the message is gone as asked: a host may veto it. */
    private function purge(Message $message, bool $forEveryone): bool
    {
        if ($forEveryone) {
            // A quoted parent remains available through the existing reply relation.
            return (bool) ($message->hasReply() ? $message->delete() : $message->forceDelete());
        }

        // A host can veto the final purge after both participants have already hidden the message.
        return $message->deleteFor($this->auth) !== false
            || ! $this->conversation->messages()->useWritePdo()->whereKey($message->getKey())->exists();
    }

    /**
     * Deletes messages that were already authorized.
     *
     * @param  Collection<int, Message>  $messages
     */
    private function deleteAuthorized(Collection $messages, bool $forEveryone): void
    {
        // Newest first: a reply goes before the message it quotes, which then has none.
        $removed = collect();
        foreach ($messages->sortBy([['created_at', 'desc'], ['id', 'desc']]) as $message) {
            try {
                if ($this->purge($message, $forEveryone)) {
                    $removed->push($message);
                }
            } catch (\Throwable $failure) {
                // Nothing is gone yet: fail the request. Otherwise what is gone
                // must still leave the screen and be announced.
                if ($removed->isEmpty()) {
                    throw $failure;
                }
                MessageDelivery::reportFailure(MessageDeleted::class, $failure);
            }
        }

        if ($removed->count() < $messages->count()) {
            $this->notifyIncompleteAction();
        }

        if ($removed->isEmpty()) {
            return;
        }

        $this->removeMessages($removed);
        $this->refreshConversationList(rowsOnly: true);

        if ($removed->count() === $messages->count()) {
            $this->notifyDone(__($removed->count() > 1 ? 'wirechat::toasts.messages_deleted' : 'wirechat::toasts.message_deleted'));
        }

        if (! $forEveryone) {
            return;
        }

        foreach ($removed as $message) {
            MessageDelivery::afterCommit($message, function () use ($message) {
                try {
                    MessageDeleted::dispatch($message, $this->panel);
                    $this->notifyPendingRecipient($message);
                } catch (\Throwable $failure) {
                    MessageDelivery::reportFailure(MessageDeleted::class, $failure);
                }
            });
        }
    }

    public function deleteForMe(string $id): void
    {
        $message = $this->resolveDeletionTarget($id);
        $this->authorizeDeletion($message, false, $this->authParticipant);

        $this->deleteAuthorized(collect([$message]), false);
    }

    public function deleteForEveryone(string $id): void
    {
        $message = $this->resolveDeletionTarget($id);
        $this->authorizeDeletion($message, true, $this->conversation->participant($this->auth));

        $this->deleteAuthorized(collect([$message]), true);
    }

    /** Deletes the messages picked in the history: every one of them may be deleted, or none is. */
    public function deleteMessages(mixed $tokens, mixed $forEveryone = false): void
    {
        abort_unless(is_array($tokens) && $tokens !== [] && count($tokens) <= MessageForwarder::LIMIT
            && array_all($tokens, fn (mixed $token): bool => is_string($token)), 422);

        $forEveryone = $forEveryone === true;
        // Tokens differ on every render, so only the decrypted messages tell duplicates.
        $messages = collect(array_values($tokens))
            ->map(fn (string $token): Message => $this->resolveDeletionTarget($token))
            ->unique(fn (Message $message): mixed => $message->getKey());

        // Groups have no "delete for me".
        abort_if(! $forEveryone && $this->conversation->isGroup(), 403);

        $participant = $forEveryone ? $this->conversation->participant($this->auth) : $this->authParticipant;
        $messages->each(fn (Message $message) => $this->authorizeDeletion($message, $forEveryone, $participant));

        $this->deleteAuthorized($messages, $forEveryone);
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

    /**
     * Add, replace or (when the same emoji is chosen again) remove the user's reaction.
     */
    public function reactToMessage(string $id, string $emoji): void
    {
        abort_unless(auth()->check(), 401);
        abort_unless($this->panel()->hasMessageReactions(), 403);

        $message = $this->resolveActionableMessage($id);
        $participant = $this->resolvePostingParticipant();

        abort_if(isset($message->meta['service']), 403);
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

        // The photo viewer keeps its own copy of captions, also of files outside the window.
        $this->dispatch('wc-message-changed', id: $id)->self();

        // Visible rows already have current attributes from the scoped window.
        // A parent outside the window is loaded by the reply relation at render.
        $affectsWindow = $this->flattenLoadedMessages()->contains(
            fn (Message $row) => $row->getKey() === $id || $row->reply_id === $id
        );
        if (! $affectsWindow && $this->replyMessage?->getKey() !== $id && ! in_array($id, $this->shownPins, true)) {
            $this->skipRenderForIgnoredEvent();
        }

        $this->refreshConversationList(rowsOnly: true);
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
            'importantEnabled' => $panel->hasImportantMessages(),
            'replyMarksEnabled' => $panel->hasReplyMarks(),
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

        // A secret chat is written on its own page, which checks its keys and envelope.
        if (app(SecretChats::class)->isSecret($this->conversation->getKey())) {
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
            $this->removeMessages(collect([$message]));
            $this->refreshConversationList(rowsOnly: true);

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

    /** @param  Collection<int, Message>  $messages */
    private function removeMessages(Collection $messages): void
    {
        $ids = $messages->map(fn (Message $message): mixed => $message->getKey())->all();
        $this->reportWithdrawals($ids);
        $flat = $this->flattenLoadedMessages()->reject(fn (Message $row) => in_array($row->getKey(), $ids, true));
        $this->setLoadedMessagesFromFlat($flat);
        $this->syncCanLoadFlags();
        // Older messages may remain behind a window that was emptied.
        if ($flat->isEmpty()) {
            $this->loadMessages();
        }
        if (in_array($this->replyMessage?->getKey(), $ids, true)) {
            $this->removeReply();
        }
        if (in_array($this->editingMessageId, $ids, true)) {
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
        $message = $this->resolveActionableMessage($id);
        $origin = $message->isTampered() ? null : data_get($message->meta, 'forwarded');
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
            ->notMembership()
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

    private function initializeConversation($conversation): void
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
        // Pages and the widget show the PIN screen instead of a chat that is closed.
        abort_if(app(ChatLocks::class)->isClosed($this->conversation->getKey(), $this->auth), 423, __('wirechat::chat_lock.is_locked'));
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

    private function initializeParticipants(): void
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
        $marked = $this->authParticipant?->marked_unread_at !== null;

        $this->conversation->markAsRead();

        // A widget keeps its list: opening the chat took the mark away there.
        if ($marked) {
            $this->refreshConversationList();
        }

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

    /**
     * A request decision and the current action can both invalidate the same list.
     * Sending, receiving, editing and deleting change only rows; a later request
     * for the whole list still reaches it.
     */
    private function refreshConversationList(string $target = 'wirechat.chats', bool $rowsOnly = false): void
    {
        if ($this->listRefreshQueued === null || ($this->listRefreshQueued && ! $rowsOnly)) {
            $this->listRefreshQueued = $rowsOnly;
            $this->dispatch('refresh', ...($rowsOnly ? ['rows' => true] : []))->to($target);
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
        if (! $conversation || ! Access::viewChat($this->auth, $conversation)
            || app(ChatLocks::class)->isClosed($conversation->getKey(), $this->auth)) {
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
        // A chat that closed behind its PIN reloads into the PIN screen, not into the list.
        $locked = app(ChatLocks::class)->isClosed($this->conversationId, $this->auth);
        $this->handleComponentTermination(
            redirectRoute: ($locked ? $this->panel()?->chatRouteIfRegistered($this->conversationId) : null) ?? $this->panel()?->chatsUrl(),
            events: $locked
                ? ['close-chat', 'closeChatDrawer', 'closeWirechatModal', Chats::class => 'refresh']
                : ['close-chat', Chats::class => 'refresh'],
        );
    }

    public function lockChatNow(): void
    {
        $locks = app(ChatLocks::class);
        $lock = $locks->find($this->conversationId, $this->auth);

        if ($lock !== null) {
            $locks->lock($lock);
            $this->closeUnavailableConversation();
        }
    }

    /** Says that the member is still using an open chat that has a PIN. */
    public function keepChatUnlocked(): void
    {
        if (! $this->conversationUnavailable) {
            app(ChatLocks::class)->touch($this->conversationId, $this->auth);
        }

        $this->skipRender();
    }

    /** Asked while nobody uses the page: the recheck of this request closes an expired chat. */
    public function checkChatLock(): void
    {
        $this->skipRender();
    }

    /** A PIN was set or removed: the lock button and the watcher follow. */
    #[On('wc-chat-lock-changed')]
    public function refreshChatLock(): void {}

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
            $event = new MessageRequestUpdated($sender, $this->conversation->getKey(), MessageRequestStatus::ACCEPTED, $this->panel()->getId(), $this->auth instanceof Model ? $this->auth : null);
            // This tab updates itself; the user's other tabs and devices need the event.
            $event->dontBroadcastToCurrentUser();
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
            $event = new MessageRequestUpdated($sender, $conversationId, MessageRequestStatus::DISMISSED, $this->panel()->getId(), $this->auth instanceof Model ? $this->auth : null);
            // This tab updates itself; the user's other tabs and devices need the event.
            $event->dontBroadcastToCurrentUser();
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
        $awaitedAnswer = $this->canRespondToMessageRequest;
        $this->refreshConversationContext();

        // Accepted on another device: rows drawn while pending hide their files.
        if ($awaitedAnswer && ! $this->canRespondToMessageRequest) {
            $this->windowChanged = true;
        }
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
                'lockChatNow', 'keepChatUnlocked', 'checkChatLock',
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
        // Every access check below asks whether this place was removed: read that once.
        $this->authParticipant?->loadMissing('actions');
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
            'peerStatus' => $this->peerStatus(),
            'hasEmojiPicker' => $this->panel()->hasEmojiPicker(),
            'hasChatLock' => app(ChatLocks::class)->has($this->conversationId, $this->auth),
            'historyWindowLimit' => $this->windowLimit(),
            'historyRowVersions' => $this->historyRowVersions,
            // Only a current member is told how many there are.
            'memberCount' => $this->conversation->isGroup() && $this->authParticipant ? $this->memberCountText($this->conversation) : null,
            'focusMessageEditor' => $this->focusMessageEditor,
            'incomingMessageId' => $this->incomingMessageId !== null && $this->flattenLoadedMessages()->contains('id', $this->incomingMessageId)
                ? $this->incomingMessageId
                : null,
        ];
    }

    /**
     * Menu entries that name no message, since the click finds it: rows with the
     * same permissions share one rendering of them.
     *
     * @param  array<string, mixed>  $data  everything the partial reads
     */
    protected function repeatedMenuEntries(string $partial, array $data): HtmlString
    {
        return $this->drawnMenuEntries[app()->getLocale().$partial.serialize($data)]
            ??= new HtmlString(view('wirechat::livewire.chat.partials.'.$partial, $data)->render());
    }

    protected function keepsSearchBar(): bool
    {
        return ChatFooter::canKeepSearchBar();
    }

    /** @return array{searchUrl: string} */
    protected function searchBarData(): array
    {
        return ['searchUrl' => route('wirechat.search.'.$this->panel()->getId().'.chat', ['conversation' => $this->conversation->getKey()], false)];
    }

    protected function liveScopes(): array
    {
        if (! $this->conversation->isGroup()) {
            // The other person's status arrives on the viewer's own channel.
            return $this->panel()->hasStatuses() ? ['participant' => ['details']] : [];
        }

        $requests = $this->reviewsJoinRequests($this->conversation->group, $this->authParticipant) ? ['join-requests'] : [];

        return ['conversation' => ['info', 'members', 'permissions', 'deleted', ...$requests]];
    }

    /** @return array{text: string, emoji: ?string, ends: ?int}|null */
    private function peerStatus(): ?array
    {
        $receiver = $this->conversation->isPrivate() ? $this->receiver : null;

        if (! $receiver instanceof Model || ! $this->panel()->hasStatuses()) {
            return null;
        }

        return app(Statuses::class)->forPeople(auth()->user(), [$receiver])[PresenceAudience::key($receiver)] ?? null;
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

        if (in_array('members', $scopes, true) && $this->conversation->isGroup() && $this->authParticipant) {
            $this->announceMemberCount($this->conversation);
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
            $this->peerStatus(),
            $group?->getAttributes(),
            // Not its address, which may carry an expiry.
            $group?->cover?->file_path,
            $this->authParticipant?->role,
            $this->postingAllowed,
            $this->attachmentsHidden,
            app()->getLocale(),
            $panel->hasPresence(),
            $panel->hasBroadcasting(),
            $panel->hasGroupInvitations(),
            $panel->hasMessageRequests(),
            $this->messageOptions,
            // A missed event must not leave a mark standing after a reconnect.
            $this->replyMarkedIds,
            // Deleted for me on another device, also with the original outside the window.
            $this->deletedQuoteIds,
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
                    $row['signature'] ?? null,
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
