<?php

namespace Wirechat\Wirechat\Livewire\Chats;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Collection;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Wirechat\Wirechat\Facades\Wirechat;
use Wirechat\Wirechat\Livewire\Concerns\ChecksForChanges;
use Wirechat\Wirechat\Livewire\Concerns\HasPanel;
use Wirechat\Wirechat\Livewire\Concerns\InspectsRequest;
use Wirechat\Wirechat\Livewire\Concerns\ModalComponent;
use Wirechat\Wirechat\Livewire\Concerns\ReauthorizesDialog;
use Wirechat\Wirechat\Livewire\Concerns\Widget;
use Wirechat\Wirechat\Models\MessageRequest;
use Wirechat\Wirechat\Panel;
use Wirechat\Wirechat\Services\ChatLocks;
use Wirechat\Wirechat\Support\Access;
use Wirechat\Wirechat\Support\Enums\MessageRequestTab;
use Wirechat\Wirechat\Support\ParticipantChannel;
use Wirechat\Wirechat\View\Composers\ComponentViewData;

/**
 * @property-read Authenticatable|null $auth
 * @property-read Collection<int, MessageRequest> $incomingRequests
 * @property-read Collection<int, MessageRequest> $outgoingRequests
 * @property-read Collection<int, MessageRequest> $currentRequests
 * @property-read bool $hasRequests
 * @property-read string $currentEmptyState
 */
class Requests extends ModalComponent
{
    use ChecksForChanges;
    use HasPanel;
    use InspectsRequest;
    use ReauthorizesDialog;
    use Widget;

    #[Locked]
    public string $activeTab = 'incoming';

    public function mount(): void
    {
        abort_unless(auth()->check(), 401);
        $this->initializePanel($this->panel);
        $this->authorizeDialog();
        // Before the requests are read, so that nothing arriving meanwhile counts as shown.
        $this->noteMountedDigest();

        $this->activeTab = $this->resolveDefaultTab();
    }

    public function hydrate()
    {
        $this->hydrateReauthorizesDialog();
    }

    protected function authorizeDialog(): void
    {
        self::authorizeDialogAccess($this->panel(), []);
    }

    #[\Override]
    public static function authorizeDialogAccess(Panel $panel, array $arguments): void
    {
        abort_unless($panel->hasMessageRequests(), 404);
    }

    #[\Override]
    public static function modalAttributes(): array
    {
        return [
            'closeOnEscape' => true,
            'closeOnEscapeIsForceful' => false,
            'destroyOnClose' => true,
            'closeOnClickAway' => true,
        ];
    }

    #[Computed]
    public function auth()
    {
        return auth()->user();
    }

    #[\Override]
    public function getListeners(): array
    {
        $user = $this->auth;

        if (! $user || ! $this->panel()->hasMessageRequests() || ! $this->panel()->hasBroadcasting()) {
            return [];
        }

        $channelName = ParticipantChannel::for($this->panel()->getId(), $user);

        return [
            "echo-private:{$channelName},.Wirechat\\Wirechat\\Events\\MessageRequestUpdated" => 'refreshRequests',
            "echo-private:{$channelName},.Wirechat\\Wirechat\\Events\\NotifyParticipant" => 'refreshFromNotify',
        ];
    }

    public function setActiveTab(MessageRequestTab|string $tab): void
    {
        $tab = $tab instanceof MessageRequestTab ? $tab : MessageRequestTab::tryFrom($tab);

        if ($tab === null) {
            return;
        }

        $this->activeTab = $tab->value;
        unset($this->currentRequests, $this->currentEmptyState);
    }

    public function refreshRequests(): void
    {
        unset($this->incomingRequests, $this->outgoingRequests, $this->currentRequests, $this->hasRequests);

        if ($this->currentRequests->isEmpty()) {
            $this->setActiveTab($this->resolveDefaultTab());
        }
    }

    public function refreshFromNotify(array $event): void
    {
        if (empty($event['is_request'])) {
            if ($this->requestIsSingleCall()) {
                $this->skipRender();
            }

            return;
        }

        $this->refreshRequests();
    }

    #[On('refresh-requests')]
    public function refreshFromJs(): void
    {
        $this->refreshRequests();
    }

    #[Computed]
    public function incomingRequests()
    {
        if (! $this->panel()->hasMessageRequests()) {
            return collect();
        }

        return $this->withLastMessages(Wirechat::messageRequestModelClass()::query()
            ->pending()
            ->whereRecipient($this->auth)
            ->whereHas('conversation')
            ->with([
                'sender',
                'conversation' => fn ($query) => $query->scopes(['withLastMessageId']),
            ])
            ->latest('created_at')
            ->latest('id')
            ->get());
    }

    #[Computed]
    public function outgoingRequests()
    {
        if (! $this->panel()->hasMessageRequests()) {
            return collect();
        }

        return $this->withLastMessages(Wirechat::messageRequestModelClass()::query()
            ->pending()
            ->whereSender($this->auth)
            ->whereHas('conversation')
            ->with([
                'recipient',
                'conversation' => fn ($query) => $query->scopes(['withLastMessageId']),
            ])
            ->latest('created_at')
            ->latest('id')
            ->get());
    }

    /**
     * @param  Collection<int, MessageRequest>  $requests
     * @return Collection<int, MessageRequest>
     */
    private function withLastMessages(Collection $requests): Collection
    {
        Wirechat::conversationModelClass()::loadLastMessages($requests->pluck('conversation')->filter());

        return $requests;
    }

    #[Computed]
    public function currentRequests()
    {
        return $this->activeTab === MessageRequestTab::Outgoing->value
            ? $this->outgoingRequests
            : $this->incomingRequests;
    }

    #[Computed]
    public function hasRequests(): bool
    {
        return $this->incomingRequests->isNotEmpty() || $this->outgoingRequests->isNotEmpty();
    }

    #[Computed]
    public function currentEmptyState(): string
    {
        return $this->activeTab === MessageRequestTab::Outgoing->value
            ? __('wirechat::chats.requests.labels.outgoing_empty_state')
            : __('wirechat::chats.requests.labels.incoming_empty_state');
    }

    public function openConversation(int $requestId)
    {
        abort_unless($this->panel()->hasMessageRequests(), 404);

        /** @var MessageRequest $request */
        $request = Wirechat::messageRequestModelClass()::query()
            ->pending()
            ->involving($this->auth)
            ->with('conversation')
            ->findOrFail($requestId);

        $conversation = $request->conversation;

        abort_if(! $conversation || ! Access::viewChat($this->auth, $conversation), 403);

        $this->closeChatListDrawer();

        return $this->navigateToChat($conversation->id);
    }

    /**
     * The listed requests with the other person and a preview of their last message.
     */
    protected function requestRows(bool $isIncomingTab): array
    {
        return $this->currentRequests->map(function (MessageRequest $request) use ($isIncomingTab): array {
            $lastMessage = $request->conversation?->lastMessage;

            return [
                'request' => $request,
                'peer' => $isIncomingTab ? $request->sender : $request->recipient,
                'preview' => match (true) {
                    app(ChatLocks::class)->has($request->conversation_id, $this->auth) => __('wirechat::chat_lock.locked'),
                    filled($lastMessage?->body) => $lastMessage->body,
                    (bool) $lastMessage?->isAttachment() => '📎 '.__('wirechat::chats.labels.attachment'),
                    default => __('wirechat::chats.requests.labels.no_message'),
                },
            ];
        })->values()->all();
    }

    protected function resolveDefaultTab(): string
    {
        if ($this->incomingRequests->isNotEmpty()) {
            return MessageRequestTab::Incoming->value;
        }

        return $this->outgoingRequests->isNotEmpty()
            ? MessageRequestTab::Outgoing->value
            : MessageRequestTab::Incoming->value;
    }

    public function render()
    {
        return view('wirechat::livewire.chats.requests');
    }

    /** @see ComponentViewData */
    protected function wirechatViewData(array $data): array
    {
        $isIncomingTab = $this->activeTab === MessageRequestTab::Incoming->value;

        return [
            'incomingRequests' => $this->incomingRequests,
            'outgoingRequests' => $this->outgoingRequests,
            'currentRequests' => $this->currentRequests,
            'hasRequests' => $this->hasRequests,
            'isIncomingTab' => $isIncomingTab,
            'requestRows' => $this->requestRows($isIncomingTab),
            // Requests show in the list's digest, so the window asks what the list asks.
            'changesUrl' => $this->changesUrl(),
            'changesDigest' => $this->mountedDigest,
            'changesChannels' => $this->changesChannels(),
        ];
    }
}
