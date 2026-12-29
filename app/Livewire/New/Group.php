<?php

namespace Wirechat\Wirechat\Livewire\New;

use Illuminate\Support\Facades\Crypt;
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
use Wirechat\Wirechat\Livewire\Chats\Chats;
use Wirechat\Wirechat\Livewire\Concerns\ChecksUploadedPhoto;
use Wirechat\Wirechat\Livewire\Concerns\CreatesGroupInvites;
use Wirechat\Wirechat\Livewire\Concerns\HasPanel;
use Wirechat\Wirechat\Livewire\Concerns\ModalComponent;
use Wirechat\Wirechat\Livewire\Concerns\PicksCountries;
use Wirechat\Wirechat\Livewire\Concerns\ProtectsGroupAddPrivacy;
use Wirechat\Wirechat\Livewire\Concerns\RateLimitsActions;
use Wirechat\Wirechat\Livewire\Concerns\ReauthorizesDialog;
use Wirechat\Wirechat\Livewire\Concerns\ResolvesPanelSearchResults;
use Wirechat\Wirechat\Livewire\Concerns\RestoresSelectedMembers;
use Wirechat\Wirechat\Livewire\Concerns\SendsToasts;
use Wirechat\Wirechat\Livewire\Concerns\ShowsPresence;
use Wirechat\Wirechat\Livewire\Concerns\ValidatesGroupPassword;
use Wirechat\Wirechat\Livewire\Concerns\Widget;
use Wirechat\Wirechat\Panel;
use Wirechat\Wirechat\Queries\PresenceAudience;
use Wirechat\Wirechat\Services\AgeRestrictions;
use Wirechat\Wirechat\Services\ContactLists;
use Wirechat\Wirechat\Services\CountryRestrictions;
use Wirechat\Wirechat\Services\GroupRules;
use Wirechat\Wirechat\Services\SecretChats;
use Wirechat\Wirechat\Support\Access;
use Wirechat\Wirechat\Support\Countries;
use Wirechat\Wirechat\Support\Enums\ToastType;
use Wirechat\Wirechat\View\Composers\ComponentViewData;

class Group extends ModalComponent
{
    use ChecksUploadedPhoto;
    use CreatesGroupInvites;
    use HasPanel;
    use PicksCountries;
    use ProtectsGroupAddPrivacy;
    use RateLimitsActions;
    use ReauthorizesDialog;
    use ResolvesPanelSearchResults;
    use RestoresSelectedMembers;
    use SendsToasts;
    use ShowsPresence;
    use ValidatesGroupPassword;
    use Widget;
    use WithFileUploads;

    #[Locked]
    public $users = [];

    /** A contact list to start the selection with. Looked up among the creator's own. */
    #[Locked]
    public mixed $contactList = null;

    /** @var list<string> Names of the list's people who were not preselected. */
    #[Locked]
    public array $skippedMembers = [];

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

    public mixed $groupRules = '';

    #[Validate('image|max:12024|nullable|mimes:png,jpg,jpeg,webp')]
    public $photo = null;

    /** As typed; moved out of the snapshot's plain text once the details are accepted. */
    public $password = '';

    #[Locked]
    public ?string $sealedPassword = null;

    /** Set once a room with a password exists and its link is shown. */
    #[Locked]
    public int|string|null $createdConversationId = null;

    #[Locked]
    public ?string $createdInviteUrl = null;

    public bool $showAddMembers = false;

    /** Chosen in the form; checked again when the group is made. */
    public bool $encrypted = false;

    #[Locked]
    public bool $showCountries = false;

    /** The value of the age select; empty means no limit. */
    public $minimumAge = '';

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
            $texts = $this->textStatuses($models);
            $this->users = $models
                ->map(fn ($model): array => array_merge(
                    (new WirechatUserResource($model))->resolve(),
                    [
                        'needs_contact' => $this->needsContactBeforeGroupAdd($model),
                        'outside_limits' => ! $this->admitsChosen($model),
                        'limit_label' => $this->limitLabel($model),
                        'presence' => $statuses[PresenceAudience::key($model)] ?? null,
                        'text_status' => $texts[PresenceAudience::key($model)] ?? null,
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
            $this->dispatch('wirechat-toast', type: ToastType::Warning->value, message: $this->limitRefusal($model));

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

        $this->dropRefusedSelection(__('wirechat::countries.removed_selection'));
    }

    public function updatedMinimumAge(): void
    {
        abort_unless(app(AgeRestrictions::class)->enabled(), 403);
        $this->resetValidation('minimumAge');

        if ($this->ageSuitsCreator()) {
            $this->dropRefusedSelection(__('wirechat::age.removed_selection'));
        }
    }

    private function dropRefusedSelection(string $message): void
    {
        $this->restoreSelectedMembers();
        $kept = $this->selectedMembers->filter(fn ($member) => $this->admitsChosen($member))->values();

        if ($kept->count() < $this->selectedMembers->count()) {
            $this->dispatch('wirechat-toast', type: ToastType::Warning->value, message: $message);
        }

        $this->selectedMembers = $kept;
        $this->updatedSearch();
    }

    private function chosenAge(): ?int
    {
        if ($this->minimumAge === '' || $this->minimumAge === null) {
            return null;
        }

        abort_unless(is_numeric($this->minimumAge) && in_array((int) $this->minimumAge, AgeRestrictions::AGES, true), 422);

        return (int) $this->minimumAge;
    }

    private function ageSuitsCreator(): bool
    {
        $problem = app(AgeRestrictions::class)->problemForAuthor($this->chosenAge(), auth()->user());
        $this->resetValidation('minimumAge');

        if ($problem !== null) {
            $this->addError('minimumAge', $problem);
        }

        return $problem === null;
    }

    /** Why a person cannot be picked, in words that do not tell their age. */
    private function limitLabel($member): string
    {
        return __(app(CountryRestrictions::class)->allowedIn($this->allowedCountries, $member)
            ? 'wirechat::age.member_label' : 'wirechat::countries.member_label');
    }

    private function limitRefusal($member): string
    {
        return app(CountryRestrictions::class)->allowedIn($this->allowedCountries, $member)
            ? app(AgeRestrictions::class)->refusal($member)
            : app(CountryRestrictions::class)->refusal($member);
    }

    private function admitsChosen($member): bool
    {
        return app(CountryRestrictions::class)->allowedIn($this->allowedCountries, $member)
            && app(AgeRestrictions::class)->allows($this->chosenAge(), $member);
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

        if (! $this->rulesFit() || ! $this->ageSuitsCreator()) {
            return;
        }

        if ($this->sealPassword()) {
            $this->showAddMembers = true;
        }
    }

    private function rulesFit(): bool
    {
        $this->resetValidation('groupRules');

        if (! is_string($this->groupRules)) {
            $this->groupRules = '';
        }

        if (mb_strlen((string) app(GroupRules::class)->normalize($this->groupRules)) <= GroupRules::MAX_LENGTH) {
            return true;
        }

        $this->addError('groupRules', __('wirechat::validation.max.string', ['attribute' => __('wirechat::group_rules.title'), 'max' => GroupRules::MAX_LENGTH]));

        return false;
    }

    private function offersEncryption(): bool
    {
        return $this->panel()->hasSecretGroups() && app(SecretChats::class)->ready() && app(SecretChats::class)->keepsEpochs();
    }

    public function removePassword(): void
    {
        $this->password = '';
        $this->sealedPassword = null;
        $this->resetValidation('password');
    }

    private function offersPassword(): bool
    {
        // A password is for joining by link, which an encrypted group does not have.
        return ! $this->encrypted && $this->panel()->hasGroupInvitations() && $this->panel()->hasGroupPasswords();
    }

    /** Any request may carry the typed password: seal it, so that no response returns it as typed. */
    public function updatedPassword(): void
    {
        $password = $this->password;
        $this->password = '';

        if (is_string($password) && $password !== '' && $this->offersPassword()) {
            $this->sealedPassword = Crypt::encryptString($password);
        }
    }

    /** False when the typed password cannot be used. Nothing typed keeps the one set before. */
    private function sealPassword(): bool
    {
        $this->updatedPassword();
        $this->resetValidation('password');

        if ($this->sealedPassword === null || ! $this->offersPassword()) {
            return true;
        }

        $problem = $this->groupPasswordProblem(Crypt::decryptString($this->sealedPassword));

        if ($problem !== null) {
            $this->sealedPassword = null;
            $this->addError('password', $problem);
        }

        return $problem === null;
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
        if ($this->missingSelectedMembers > 0 || $this->createdConversationId !== null) {
            return;
        }

        $this->validateGroupDetails();

        if (! $this->rulesFit()) {
            $this->showAddMembers = false;

            return;
        }

        if (! $this->sealPassword()) {
            $this->showAddMembers = false;

            return;
        }

        if (! $this->countriesSuitCreator()) {
            $this->showCountries = true;

            return;
        }

        if (! $this->ageSuitsCreator()) {
            $this->showAddMembers = false;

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
                $this->dispatch('wirechat-toast', type: ToastType::Error->value, message: $this->limitRefusal($participant));

                return;
            }
        }

        if ($this->encrypted) {
            abort_unless($this->offersEncryption(), 403);

            if ($this->memberCountWithOwner() > SecretChats::MAX_MEMBERS) {
                $this->dispatch('wirechat-toast', type: ToastType::Error->value, message: __('wirechat::secret.group_limit', ['count' => SecretChats::MAX_MEMBERS]));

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

        $password = $this->sealedPassword !== null && $this->offersPassword()
            ? Crypt::decryptString($this->sealedPassword)
            : null;
        $invite = null;

        // create group
        $conversation = DB::connection(Wirechat::conversationModel()->getConnectionName())->transaction(function () use ($password, &$invite) {
            $conversation = auth()->user()->createGroup($this->name, $this->description, $this->photo);

            if ($this->encrypted) {
                app(SecretChats::class)->markGroup($conversation->getKey());
            }

            if ($this->panel()->hasGroupRules() && app(GroupRules::class)->normalize($this->groupRules) !== null) {
                $conversation->group->setRules($this->groupRules);
            }

            if ($this->allowedCountries !== []) {
                $conversation->group->restrictToCountries($this->allowedCountries);
            }

            if ($this->chosenAge() !== null) {
                $conversation->group->restrictToAge($this->chosenAge());
            }

            if ($password !== null) {
                $conversation->group->setPassword($password);
                $invite = $this->createInviteWithUniqueToken($conversation->group->inviteLinks(), [
                    'panel_id' => $this->panel()->getId(),
                    'created_by_id' => auth()->id(),
                    'created_by_type' => auth()->user()->getMorphClass(),
                    'is_primary' => true,
                ]);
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

        $this->notifyDone(__('wirechat::toasts.group_created'));
        $this->sealedPassword = null;
        $this->createdInviteUrl = $invite ? $this->panel()->inviteRouteIfRegistered($invite->token) : null;

        // A room with a password is joined by its link, so show it before leaving.
        if ($this->createdInviteUrl !== null) {
            $this->createdConversationId = $conversation->id;
            $this->dispatch('refresh')->to(Chats::class);

            return;
        }

        return $this->openConversation($conversation->id);
    }

    public function openCreatedGroup()
    {
        if ($this->createdConversationId === null) {
            return;
        }

        return $this->openConversation($this->createdConversationId);
    }

    private function openConversation(int|string $conversationId): mixed
    {
        // close dialog
        // The froce close is importnat because it will close all dialogs including parents or children
        $this->forceClose();
        $this->closeWirechatModal();

        return $this->navigateToChat($conversationId);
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
        $this->minimumAge = '';

        if ($this->contactList !== null) {
            $this->selectContactList();
        }
    }

    /** Preselects the list's people who may be added. Nothing is created before create(), which checks again. */
    private function selectContactList(): void
    {
        abort_unless($this->panel()->hasContactLists(), 403);

        $lists = app(ContactLists::class);
        $people = $lists->members($lists->find(auth()->user(), $this->contactList))->map(fn ($member) => $member->peer);
        $this->loadGroupAddSettings($people);
        $this->loadGroupContacts($people);

        foreach ($people as $person) {
            $allowed = method_exists($person, 'canAccessWirechatPanel') && $person->canAccessWirechatPanel($this->panel())
                && $this->canBeAddedToGroups($person) && $this->memberCountWithOwner() < $this->panel()->getMaxGroupMembers();

            if ($allowed) {
                $this->selectedMembers->push($person);
            } else {
                $this->skippedMembers[] = (string) ($person->wirechat_name ?? '');
            }
        }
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
        if ($this->getErrorBag()->hasAny(['name', 'description', 'photo', 'password', 'allowedCountries'])) {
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
            'rulesEnabled' => $this->panel()->hasGroupRules(),
            'rulesMaxLength' => GroupRules::MAX_LENGTH,
            'ageEnabled' => app(AgeRestrictions::class)->enabled(),
            'ages' => AgeRestrictions::AGES,
            'passwordOffered' => $this->offersPassword(),
            'encryptionOffered' => $this->offersEncryption(),
            'encryptedLimit' => SecretChats::MAX_MEMBERS,
            'countrySummary' => $this->allowedCountries === []
                ? __('wirechat::countries.everyone')
                : Countries::names($this->allowedCountries),
            'photoIsUpload' => $this->photo instanceof TemporaryUploadedFile,
            'selectedMemberCount' => $this->memberCountWithOwner(),
            'ownAccountSearched' => $this->searchedOwnAccount($this->users),
            'userRows' => collect($this->users)->map(function (array $user) use ($selected): array {
                $needsContact = (bool) ($user['needs_contact'] ?? false);
                $outsideLimits = (bool) ($user['outside_limits'] ?? false);

                return [
                    'user' => $user,
                    'isSelected' => $selected->has($user['type'].'|'.$user['id']),
                    'needsContact' => $needsContact,
                    'outsideLimits' => $outsideLimits,
                    'limitLabel' => (string) ($user['limit_label'] ?? ''),
                    'blocked' => $needsContact || $outsideLimits,
                ];
            })->values()->all(),
        ];
    }
}
