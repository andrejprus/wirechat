<?php

namespace Wirechat\Wirechat\Livewire\New;

use Illuminate\Database\Eloquent\Model;
use Livewire\Attributes\Locked;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Wirechat\Wirechat\Http\Resources\WirechatUserResource;
use Wirechat\Wirechat\Livewire\Concerns\HasPanel;
use Wirechat\Wirechat\Livewire\Concerns\ModalComponent;
use Wirechat\Wirechat\Livewire\Concerns\RateLimitsActions;
use Wirechat\Wirechat\Livewire\Concerns\ReauthorizesDialog;
use Wirechat\Wirechat\Livewire\Concerns\ResolvesPanelSearchResults;
use Wirechat\Wirechat\Livewire\Concerns\ShowsPresence;
use Wirechat\Wirechat\Livewire\Concerns\Widget;
use Wirechat\Wirechat\Panel;
use Wirechat\Wirechat\Queries\PresenceAudience;
use Wirechat\Wirechat\Support\Access;
use Wirechat\Wirechat\Support\Enums\ToastType;

class Chat extends ModalComponent
{
    use HasPanel;
    use RateLimitsActions;
    use ReauthorizesDialog;
    use ResolvesPanelSearchResults;
    use ShowsPresence;
    use Widget;

    #[Locked]
    public $users = [];

    public $search;

    #[\Override]
    public static function modalAttributes(): array
    {
        return [
            'closeOnEscape' => true,
            'closeOnEscapeIsForceful' => true,
            'destroyOnClose' => true,
            'closeOnClickAway' => true,
        ];

    }

    #[\Override]
    protected function toastsWhenBusy(string $methodName): bool
    {
        return $methodName === 'createConversation';
    }

    /**
     * Search For users to create conversations with
     */
    public function updatedSearch()
    {
        if (blank($this->search)) {
            $this->users = [];
        } else {
            $models = $this->messageableSearchResultModels();
            $statuses = $this->presenceStatuses($models);
            $texts = $this->textStatuses($models);
            $this->users = $models->map(fn (Model $model): array => array_merge(
                (new WirechatUserResource($model))->resolve(),
                ['presence' => $statuses[PresenceAudience::key($model)] ?? null, 'text_status' => $texts[PresenceAudience::key($model)] ?? null],
            ))->all();
        }
    }

    public function createConversation($id, string $class)
    {
        $model = $this->resolveMessageableSearchResult($id, $class);

        if ($model instanceof Model) {
            if (! $this->withinRateLimit('chats')) {
                return;
            }

            try {
                $createdConversation = $this->panel()->hasMessageRequests()
                    ? auth()->user()->sendMessageRequestTo($model)
                    : auth()->user()->createConversationWith($model);
            } catch (HttpException $refusal) {
                throw_unless($refusal->getStatusCode() === 403, $refusal);
                $this->dispatch('wirechat-toast', type: ToastType::Warning->value, message: $refusal->getMessage());

                return;
            }

            if ($createdConversation) {

                // close dialog
                $this->closeWirechatModal();

                return $this->navigateToChat($createdConversation->id);

            }

            $this->dispatch('wirechat-toast', type: ToastType::Warning->value, message: __('wirechat::chat.message_request.messages.unavailable'));
        }
    }

    protected function messageableSearchResultModels()
    {
        $auth = auth()->user();

        return collect($this->panel()->searchUsers($this->search)->collection)
            ->map(fn ($resource) => $resource->resource ?? null)
            ->filter(fn ($model) => $model instanceof Model)
            ->filter(fn (Model $model): bool => $auth->canSendMessageTo($model))
            ->reject(fn (Model $model): bool => ! $this->panel()->hasSelfMessaging() && $model->is($auth))
            ->values();
    }

    protected function resolveMessageableSearchResult($id, string $class): ?Model
    {
        $model = $this->resolvePanelSearchResult($id, $class);

        if ($model instanceof Model) {
            abort_unless(auth()->user()->canSendMessageTo($model), 403, __('wirechat::errors.cannot_message_user'));
        }

        return $model;
    }

    public function mount()
    {

        abort_unless(auth()->check(), 401);
        // Trait mount hooks run after this method.
        $this->initializePanel($this->panel);
        $this->authorizeDialog();
    }

    /** The panel may hide the action, but a browser can open any component. */
    #[\Override]
    protected function authorizeDialog(): void
    {
        self::authorizeDialogAccess($this->panel(), []);
    }

    #[\Override]
    public static function authorizeDialogAccess(Panel $panel, array $arguments): void
    {
        abort_unless($panel->hasCreateChatAction() && Access::createChats(auth()->user()), 403, __('wirechat::errors.cannot_create_chats'));
    }

    public function render()
    {
        return view('wirechat::livewire.new.chat', [
            'ownAccountSearched' => $this->searchedOwnAccount($this->users),
            'canCreateGroup' => $this->panel()->hasGroups() && $this->panel()->hasCreateGroupAction()
                && Access::createGroups(auth()->user()),
        ]);
    }
}
