<?php

namespace Wirechat\Wirechat\Livewire\New;

use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use League\Flysystem\FilesystemException;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Validate;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;
use Wirechat\Wirechat\Facades\Wirechat;
use Wirechat\Wirechat\Http\Resources\WirechatUserResource;
use Wirechat\Wirechat\Livewire\Attributes\FlatInput;
use Wirechat\Wirechat\Livewire\Concerns\ChecksUploadedPhoto;
use Wirechat\Wirechat\Livewire\Concerns\HasPanel;
use Wirechat\Wirechat\Livewire\Concerns\ModalComponent;
use Wirechat\Wirechat\Livewire\Concerns\PicksCountries;
use Wirechat\Wirechat\Livewire\Concerns\ProtectsGroupAddPrivacy;
use Wirechat\Wirechat\Livewire\Concerns\RateLimitsActions;
use Wirechat\Wirechat\Livewire\Concerns\ReauthorizesDialog;
use Wirechat\Wirechat\Livewire\Concerns\ResolvesPanelSearchResults;
use Wirechat\Wirechat\Livewire\Concerns\RestoresSelectedMembers;
use Wirechat\Wirechat\Livewire\Concerns\ShowsPresence;
use Wirechat\Wirechat\Livewire\Concerns\Widget;
use Wirechat\Wirechat\Panel;
use Wirechat\Wirechat\Queries\PresenceAudience;
use Wirechat\Wirechat\Services\CountryRestrictions;
use Wirechat\Wirechat\Support\Access;
use Wirechat\Wirechat\Support\Countries;
use Wirechat\Wirechat\Support\Enums\ToastType;
use Wirechat\Wirechat\View\Composers\ComponentViewData;

class Group extends ModalComponent
{
    use ChecksUploadedPhoto;
    use HasPanel;
    use PicksCountries;
    use ProtectsGroupAddPrivacy;
    use RateLimitsActions;
    use ReauthorizesDialog;
    use ResolvesPanelSearchResults;
    use RestoresSelectedMembers;
    use ShowsPresence;
    use Widget;
    use WithFileUploads;

    #[Locked]
    public $users = [];

    public $search;

    #[Validate('required')]
    #[Validate('string')]
    #[Validate('max:120')]
    #[FlatInput]
    public $name;

    #[Validate('nullable')]
    #[Validate('string')]
    #[Validate('max:500')]
    #[FlatInput]
    public $description;

    #[Validate('image|max:12024|nullable|mimes:png,jpg,jpeg,webp')]
    public $photo = null;

    public bool $showAddMembers = false;

    #[Locked]
    public bool $showCountries = false;

    #[\Override]
    protected function toastsWhenBusy(string $methodName): bool
    {
        return $methodName === 'create';
    }

    public function messages(): array
    {
        return [
            'name.required' => __('wirechat::validation.required', ['attribute' => __('wirechat::chat.group.info.inputs.name.label')]),
            'name.max' => __('wirechat::validation.max.string', ['attribute' => __('wirechat::chat.group.info.inputs.name.label')]),
            'description.max' => __('wirechat::validation.max.string', ['attribute' => __('wirechat::chat.group.info.inputs.description.label')]),
            'photo.max' => __('wirechat::validation.max.file', ['attribute' => __('wirechat::chat.group.info.inputs.photo.label')]),
            'photo.image' => __('wirechat::validation.image', ['attribute' => __('wirechat::chat.group.info.inputs.photo.label')]),
            'photo.mimes' => __('wirechat::validation.mimes', ['attribute' => __('wirechat::chat.group.info.inputs.photo.label')]),
        ];
    }

    public function deletePhoto()
    {
        $this->reset('photo');
        $this->resetValidation('photo');
    }

    #[\Override]
    public static function modalAttributes(): array
    {
        return [
            'closeOnEscape' => false,
            'closeOnEscapeIsForceful' => false,
            'destroyOnClose' => false,
            'closeOnClickAway' => false,
        ];

    }

    /**
     * Search For users to create conversations with
     */
    public function updatedSearch()
    {

        // Make sure it's not empty
        if (blank($this->search)) {

            $this->users = [];
        } else {

            $models = $this->groupAddableSearchResultModels();
            $statuses = $this->presenceStatuses($models);
            $this->users = $models
                ->map(fn ($model): array => array_merge(
                    (new WirechatUserResource($model))->resolve(),
                    [
                        'needs_contact' => $this->needsContactBeforeGroupAdd($model),
                        'outside_countries' => ! $this->admitsChosen($model),
                        'presence' => $statuses[PresenceAudience::key($model)] ?? null,
                    ]
                ))
                ->all();

        }
    }

    public function addMember($id, string $class)
    {
        if (! $this->selectedMembers->contains(fn ($member) => $this->matchesPanelSearchResult($member, $id, $class))) {
            $this->selectMember($id, $class);
        }
    }

    public function removeMember($id, string $class)
    {
        $this->selectedMembers = $this->selectedMembers
            ->reject(fn ($member) => $this->matchesPanelSearchResult($member, $id, $class))
            ->values();
    }

    public function toggleMember($id, string $class)
    {

        if ($this->selectedMembers->contains(fn ($member) => $this->matchesPanelSearchResult($member, $id, $class))) {
            $this->removeMember($id, $class);

            return;
        }

        return $this->selectMember($id, $class);
    }

    private function selectMember($id, string $class)
    {
        $model = $this->resolveGroupAddableSearchResult($id, $class);

        if ($model && ! $this->admitsChosen($model)) {
            $this->dispatch('wirechat-toast', type: ToastType::Warning->value, message: app(CountryRestrictions::class)->refusal($model));

            return;
        }

        if ($model) {
            if (! $model->is(auth()->user()) && $this->memberCountWithOwner() >= $this->panel()->getMaxGroupMembers()) {
                return $this->dispatch('show-member-limit-error');
            }

            $this->selectedMembers->push($model);
        }
    }

    public function openCountries(): void
    {
        abort_unless(app(CountryRestrictions::class)->enabled(), 403);
        $this->showCountries = true;
    }

    /** Back to the details, once the creator can enter the group themselves. */
    public function closeCountries(): void
    {
        if (! $this->countriesSuitCreator()) {
            return;
        }

        $this->showCountries = false;
        $this->reset('countrySearch');

        $this->restoreSelectedMembers();
        $kept = $this->selectedMembers->filter(fn ($member) => $this->admitsChosen($member))->values();

        if ($kept->count() < $this->selectedMembers->count()) {
            $this->dispatch('wirechat-toast', type: ToastType::Warning->value, message: __('wirechat::countries.removed_selection'));
        }

        $this->selectedMembers = $kept;
        $this->updatedSearch();
    }

    private function admitsChosen($member): bool
    {
        return app(CountryRestrictions::class)->allowedIn($this->allowedCountries, $member);
    }

    private function countriesSuitCreator(): bool
    {
        $problem = app(CountryRestrictions::class)->problemForAuthor($this->allowedCountries, auth()->user());
        $this->resetValidation('allowedCountries');

        if ($problem !== null) {
            $this->addError('allowedCountries', $problem);
        }

        return $problem === null;
    }

    /** The members the new group would have: the owner and everyone selected. */
    private function memberCountWithOwner(): int
    {
        return 1 + $this->selectedMembers->reject(fn ($member) => $member->is(auth()->user()))->count();
    }

    public function validateDetails()
    {
        $this->validateGroupDetails();
        $this->showAddMembers = true;
    }

    private function validateGroupDetails(): void
    {
        // Livewire restores a temporary file object even after the upload expires.
        if ($this->photo instanceof TemporaryUploadedFile) {
            try {
                $available = $this->photo->exists();
            } catch (FilesystemException $exception) {
                report($exception);
                $available = false;
            }

            if (! $available) {
                $this->reset('photo');
                throw ValidationException::withMessages(['photo' => __('wirechat::chat.labels.upload_failed')]);
            }
        }

        $this->validate();
    }

    /** * Create group */
    public function create()
    {
        if ($this->missingSelectedMembers > 0) {
            return;
        }

        $this->validateGroupDetails();

        if (! $this->countriesSuitCreator()) {
            $this->showCountries = true;

            return;
        }

        $this->loadSelectionPrivacy();
        foreach ($this->selectedMembers as $participant) {
            if ($this->needsContactBeforeGroupAdd($participant)) {
                $this->dispatch('wirechat-toast', type: ToastType::Error->value, message: $this->groupContactsOnlyMessage($participant));

                return;
            }

            $this->authorizeCanBeAddedToGroups($participant);

            if (! $this->admitsChosen($participant)) {
                $this->dispatch('wirechat-toast', type: ToastType::Error->value, message: app(CountryRestrictions::class)->refusal($participant));

                return;
            }
        }

        if ($this->memberCountWithOwner() > $this->panel()->getMaxGroupMembers()) {
            $this->dispatch('show-member-limit-error');

            return;
        }

        if (! $this->withinRateLimit('groups')) {
            return;
        }

        // create group
        $conversation = DB::connection(Wirechat::conversationModel()->getConnectionName())->transaction(function () {
            $conversation = auth()->user()->createGroup($this->name, $this->description, $this->photo);

            if ($this->allowedCountries !== []) {
                $conversation->group->restrictToCountries($this->allowedCountries);
            }

            // Add participants
            foreach ($this->selectedMembers as $participant) {
                // make sure user does not belong to conversation already
                // mostly this is the auth user
                $alreadyExists = $conversation->participants()->whereParticipantable($participant)->exists();
                if (! $alreadyExists) {
                    $conversation->addParticipant($participant);
                }
            }

            return $conversation;
        });

        // close dialog
        // The froce close is importnat because it will close all dialogs including parents or children
        $this->forceClose();
        $this->closeWirechatModal();

        return $this->navigateToChat($conversation->id);

    }

    public function hydrateSelectedMembers(): void
    {
        $this->restoreSelectedMembers();
    }

    public function mount()
    {

        abort_unless(auth()->check(), 401);
        // Trait mount hooks run after this method.
        $this->initializePanel($this->panel);
        $this->authorizeDialog();

        $this->selectedMembers = collect();
        $this->allowedCountries = [];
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
        abort_unless(
            $panel->hasGroups() && $panel->hasCreateGroupAction() && Access::createGroups(auth()->user()),
            403,
            __('wirechat::errors.cannot_create_groups'),
        );
    }

    public function render()
    {
        // A failed final upload must show its error on the details step.
        if ($this->getErrorBag()->hasAny(['name', 'description', 'photo', 'allowedCountries'])) {
            $this->showAddMembers = false;
        }

        return view('wirechat::livewire.new.group', [
            'maxGroupMembers' => $this->panel()->getMaxGroupMembers(),
        ]);
    }

    /** @see ComponentViewData */
    protected function wirechatViewData(array $data): array
    {
        $selected = $this->selectedMembers->mapWithKeys(fn ($member): array => [$member->getMorphClass().'|'.$member->getKey() => true]);

        $countriesEnabled = app(CountryRestrictions::class)->enabled();

        return [
            ...($this->showCountries ? $this->countryPickerData() : ['countryRows' => [], 'chosenCountries' => []]),
            'countriesEnabled' => $countriesEnabled,
            'countrySummary' => $this->allowedCountries === []
                ? __('wirechat::countries.everyone')
                : Countries::names($this->allowedCountries),
            'photoIsUpload' => $this->photo instanceof TemporaryUploadedFile,
            'selectedMemberCount' => $this->memberCountWithOwner(),
            'userRows' => collect($this->users)->map(fn (array $user): array => [
                'user' => $user,
                'isSelected' => $selected->has($user['type'].'|'.$user['id']),
                'needsContact' => (bool) ($user['needs_contact'] ?? false),
                'outsideCountries' => (bool) ($user['outside_countries'] ?? false),
            ])->values()->all(),
        ];
    }
}
