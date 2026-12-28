<?php

namespace Wirechat\Wirechat\Livewire\Widgets;

use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Component;
use Wirechat\Wirechat\Facades\Wirechat as WirechatFacade;
use Wirechat\Wirechat\Livewire\Attributes\FlatInput;
use Wirechat\Wirechat\Livewire\Concerns\HasPanel;
use Wirechat\Wirechat\Livewire\Concerns\InspectsRequest;
use Wirechat\Wirechat\Livewire\Concerns\InteractsWithUI;
use Wirechat\Wirechat\Livewire\Concerns\ResolvesComponentArguments;
use Wirechat\Wirechat\Models\Conversation;
use Wirechat\Wirechat\Services\ChatLocks;
use Wirechat\Wirechat\Support\Access;

class Wirechat extends Component
{
    use HasPanel;
    use InspectsRequest;
    use InteractsWithUI;
    use ResolvesComponentArguments;

    #[Locked]
    public ?string $activeWirechatWidgetComponent = null;

    private ?string $mountedChatKey = null;

    #[FlatInput]
    public $selectedConversationId = null;

    /** Only the server may fill this: every entry is mounted as a component. */
    #[Locked]
    public array $widgetComponents = [];

    #[Locked]
    public string $chatsClass = '';

    /**
     * @var array<int|string, mixed>|string|null
     */
    #[Locked]
    public array|string|null $chatsStyles = null;

    #[Locked]
    public string $chatClass = '';

    /**
     * @var array<int|string, mixed>|string|null
     */
    #[Locked]
    public array|string|null $chatStyles = null;

    public function getChatsUiClass(): string
    {
        return trim($this->chatsClass);
    }

    public function getChatsUiStyles(): ?string
    {
        return $this->formatUiStyles($this->chatsStyles);
    }

    public function getChatUiClass(): string
    {
        return trim($this->chatClass);
    }

    public function getChatUiStyles(): ?string
    {
        return $this->formatUiStyles($this->chatStyles);
    }

    public function resetState(): void
    {
        $this->widgetComponents = [];
        $this->activeWirechatWidgetComponent = null;
        $this->selectedConversationId = null;
    }

    /** A close and reopen in the same request may still reuse the previous child. */
    public function hydrateActiveWirechatWidgetComponent(?string $value): void
    {
        $this->mountedChatKey = $value;
    }

    public static function modalAttributes(): array
    {
        return [
            'closeOnEscape' => true,
            'closeOnEscapeIsForceful' => false,
            'dispatchCloseEvent' => true,
            'destroyOnClose' => true,
        ];
    }

    #[On('openChatWidget')]
    #[On('open-chat')]
    public function openChatWidget($conversation, $arguments = [], $modalAttributes = []): void
    {
        abort_unless(is_array($arguments) && is_array($modalAttributes), 422, __('wirechat::errors.action_incomplete'));

        // Global events are part of the public API. A list inside a widget
        // supplies its host id so sibling widgets ignore that particular open.
        if ($this->ignoreOtherWidget($arguments)) {
            return;
        }
        unset($arguments['widgetId'], $arguments['panel']);

        abort_unless(auth()->check(), 401);

        if (is_array($conversation)) {
            $conversation = $conversation['conversation'] ?? null;
        }
        if ($conversation instanceof Conversation) {
            $conversation = $conversation->getKey();
        }

        abort_unless(is_int($conversation) || (is_string($conversation) && filled($conversation)), 422, __('wirechat::chat.messages.invalid_conversation_input'));

        $component = 'wirechat.chat';
        $id = md5(serialize([$this->getId(), $component, (string) $conversation, $arguments]));

        // New children authorize in Chat::mount(). Livewire reuses an existing
        // child by key, so a repeated open would otherwise skip that check.
        if ($this->mountedChatKey === $id) {
            $model = WirechatFacade::conversationModelClass()::query()->findOrFail($conversation);
            abort_unless(Access::viewChat(auth()->user(), $model), 403);
        }

        $this->widgetComponents = [
            $id => [
                'name' => $component,
                'conversation' => $conversation,
                'modalAttributes' => array_merge(static::modalAttributes(), ['closeOnEscapeIsForceful' => true], $modalAttributes),
            ],
        ];

        $this->activeWirechatWidgetComponent = $id;
        $this->selectedConversationId = $conversation;
        $this->dispatch('activeChatWidgetComponentChanged', id: $id);
    }

    /** Older published views write this display hint before dispatching open-chat. */
    public function updatedSelectedConversationId(): void
    {
        $this->selectedConversationId = $this->widgetComponents[$this->activeWirechatWidgetComponent]['conversation'] ?? null;
    }

    #[On('destroyChatWidget')]
    public function destroyChatWidget($id): void
    {
        if ($id === $this->activeWirechatWidgetComponent) {
            $this->resetState();
        } elseif ($this->requestIsSingleCall()) {
            $this->skipRender();
        }
    }

    #[On('closeChatWidget')]
    public function closeChatWidget($data = []): void
    {
        if (is_array($data) && $this->ignoreOtherWidget($data)) {
            return;
        }

        $this->resetState();
    }

    private function ignoreOtherWidget(array $scope): bool
    {
        $widgetId = $scope['widgetId'] ?? null;
        $panel = $scope['panel'] ?? null;
        if (($widgetId === null || $widgetId === $this->getId())
            && ($panel === null || $panel === $this->panel)) {
            return false;
        }

        if ($this->requestIsSingleCall()) {
            $this->skipRender();
        }

        return true;
    }

    /** The pane asks for its chat again, which is open now. */
    #[On('wc-chat-unlocked')]
    public function showUnlockedChat(): void {}

    public function mount(): void
    {
        abort_unless(auth()->check(), 401);
    }

    /**
     * The widget is often embedded in a shared layout, so a user without panel
     * access gets an empty widget instead of an error for the whole page.
     */
    protected function authorizePanelAccess(): void
    {
        if ($this->wirechatPanelHydrated) {
            abort_unless($this->hasPanelAccess(), 403);
        }
    }

    public function render()
    {
        if (! $this->hasPanelAccess()) {
            return '<div></div>';
        }

        $locks = app(ChatLocks::class);

        return view('wirechat::livewire.widgets.wire-chat', [
            'widgetPanes' => array_map(static fn (array $pane): array => $locks->isClosed($pane['conversation'], auth()->user())
                ? ['name' => 'wirechat.chat.lock'] + $pane
                : $pane, $this->widgetComponents),
        ]);
    }
}
