<?php

namespace Wirechat\Wirechat\Livewire\New;

use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Livewire\Attributes\Locked;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Wirechat\Wirechat\Actions\Chats\OpenPrivateChat;
use Wirechat\Wirechat\Http\Resources\WirechatUserResource;
use Wirechat\Wirechat\Livewire\Concerns\HasPanel;
use Wirechat\Wirechat\Livewire\Concerns\ModalComponent;
use Wirechat\Wirechat\Livewire\Concerns\NormalizesSearch;
use Wirechat\Wirechat\Livewire\Concerns\RateLimitsActions;
use Wirechat\Wirechat\Livewire\Concerns\ReauthorizesDialog;
use Wirechat\Wirechat\Livewire\Concerns\ResolvesPanelSearchResults;
use Wirechat\Wirechat\Livewire\Concerns\ShowsPresence;
use Wirechat\Wirechat\Livewire\Concerns\Widget;
use Wirechat\Wirechat\Panel;
use Wirechat\Wirechat\Queries\GroupSearch;
use Wirechat\Wirechat\Queries\PresenceAudience;
use Wirechat\Wirechat\Services\Privacy;
use Wirechat\Wirechat\Support\Access;
use Wirechat\Wirechat\Support\Enums\ToastType;

class Chat extends ModalComponent
{
    use HasPanel;
    use NormalizesSearch;
    use RateLimitsActions;
    use ReauthorizesDialog;
    use ResolvesPanelSearchResults;
    use ShowsPresence;
    use Widget;

    /** The rows either list shows; one more found says that there are more. */
    private const int SHOWN = GroupSearch::LIMIT;

    #[Locked]
    public $users = [];

    /** @var list<array<string, mixed>> */
    #[Locked]
    public array $groups = [];

    #[Locked]
    public bool $moreUsers = false;

    #[Locked]
    public bool $moreGroups = false;

    /** Whether a search has run: only then is there a number to show, or nothing found. */
    #[Locked]
    public bool $searched = false;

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
        return in_array($methodName, ['createConversation', 'openGroup'], true);
    }

    /**
     * One request per pause in typing, with one bounded read of people and one of
     * groups. Nothing is read for an empty field.
     */
    public function updatedSearch()
    {
        $this->reset('users', 'groups', 'moreUsers', 'moreGroups', 'searched');

        if (blank($this->search) || ! $this->withinRateLimit('people_search')) {
            return;
        }

        // The field's limit, for what did not come from the field.
        $this->search = mb_substr((string) $this->search, 0, 100);

        $this->findPeople();
        $this->findGroups();
        $this->searched = true;
    }

    public function createConversation($id, string $class)
    {
        $model = $this->resolveMessageableSearchResult($id, $class);

        if ($model instanceof Model) {
            if (! $this->withinRateLimit('chats')) {
                return;
            }

            try {
                $createdConversation = app(OpenPrivateChat::class)->handle(auth()->user(), $model, $this->panel());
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

    /** The row comes from the browser: a chat opens only for a group the viewer is still in. */
    public function openGroup($id)
    {
        $group = is_int($id) || is_string($id) ? $this->groupSearch()->own($id) : null;

        if ($group === null) {
            $this->dispatch('wirechat-toast', type: ToastType::Warning->value, message: __('wirechat::new.chat.groups.unavailable'));

            return;
        }

        $this->closeWirechatModal();

        return $this->navigateToChat($group->conversation_id);
    }

    /** Up to one more than the list shows, of those the viewer may write to. */
    protected function messageableSearchResultModels()
    {
        $auth = auth()->user();

        return $this->panelSearchModels()->lazy()
            ->filter(fn (Model $model): bool => $auth->canSendMessageTo($model))
            ->take(self::SHOWN + 1)
            ->collect()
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
            'hasGroups' => $this->panel()->hasGroups(),
            'peopleTab' => $this->tabName(__('wirechat::lists.people'), count($this->users), $this->moreUsers),
            'groupsTab' => $this->tabName(__('wirechat::new.chat.tabs.groups'), count($this->groups), $this->moreGroups),
            'ownAccountSearched' => $this->searched && $this->searchedOwnAccount($this->users),
            'canCreateGroup' => $this->panel()->hasGroups() && $this->panel()->hasCreateGroupAction()
                && Access::createGroups(auth()->user()),
        ]);
    }

    /** With the number of rows under it once something was searched, as "20+" past what is shown. */
    private function tabName(string $name, int $rows, bool $more): string
    {
        return $this->searched ? $name.' ('.$rows.($more ? '+' : '').')' : $name;
    }

    private function findPeople(): void
    {
        $found = $this->messageableSearchResultModels();
        $this->moreUsers = $found->count() > self::SHOWN;
        $models = $found->take(self::SHOWN);
        $this->preloadProfiles($models);
        $statuses = $this->presenceStatuses($models);
        $texts = $this->textStatuses($models);
        $this->users = $models->map(fn (Model $model): array => array_merge(
            (new WirechatUserResource($model))->resolve(),
            ['presence' => $statuses[PresenceAudience::key($model)] ?? null, 'text_status' => $texts[PresenceAudience::key($model)] ?? null],
        ))->all();
    }

    /** Whether each row may show its subtitle is read for all of them together. */
    private function preloadProfiles(Collection $models): void
    {
        $described = $models->filter(fn (Model $model): bool => filled($model->getAttribute('wirechat_subtitle')));

        app(Privacy::class)->preloadProfiles(new EloquentCollection($described->all()));
    }

    private function findGroups(): void
    {
        $rows = $this->groupSearch()->rows((string) $this->search);
        $this->moreGroups = count($rows) > self::SHOWN;
        $this->groups = array_slice($rows, 0, self::SHOWN);
    }

    private function groupSearch(): GroupSearch
    {
        /** @var Model $viewer */
        $viewer = auth()->user();

        return new GroupSearch($this->panel(), $viewer);
    }
}
