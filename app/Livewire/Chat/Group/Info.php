<?php

namespace Wirechat\Wirechat\Livewire\Chat\Group;

use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\WithFileUploads;
use PDOException;
use Wirechat\Wirechat\Jobs\DeleteConversationJob;
use Wirechat\Wirechat\Livewire\Attributes\FlatInput;
use Wirechat\Wirechat\Livewire\Chat\Chat;
use Wirechat\Wirechat\Livewire\Chats\Chats;
use Wirechat\Wirechat\Livewire\Concerns\ChecksUploadedPhoto;
use Wirechat\Wirechat\Livewire\Concerns\HasPanel;
use Wirechat\Wirechat\Livewire\Concerns\ModalComponent;
use Wirechat\Wirechat\Livewire\Concerns\ReauthorizesDialog;
use Wirechat\Wirechat\Livewire\Concerns\ReceivesLiveUpdates;
use Wirechat\Wirechat\Livewire\Concerns\SendsToasts;
use Wirechat\Wirechat\Livewire\Concerns\Widget;
use Wirechat\Wirechat\Models\Conversation;
use Wirechat\Wirechat\Models\Participant;
use Wirechat\Wirechat\Services\AgeRestrictions;
use Wirechat\Wirechat\Services\ChatLocks;
use Wirechat\Wirechat\Services\CountryRestrictions;
use Wirechat\Wirechat\Services\SecretChats;
use Wirechat\Wirechat\Support\Access;
use Wirechat\Wirechat\Support\Countries;
use Wirechat\Wirechat\Support\LiveUpdates;
use Wirechat\Wirechat\View\Composers\ComponentViewData;

#[On('refresh')]
#[On('refreshGroupInfo')]
class Info extends ModalComponent
{
    use ChecksUploadedPhoto;
    use HasPanel;
    use ReauthorizesDialog;
    use ReceivesLiveUpdates;
    use SendsToasts;
    use Widget;
    use WithFileUploads;

    #[Locked]
    public Conversation $conversation;

    #[Locked]
    public $group;

    #[FlatInput]
    public $description;

    #[FlatInput]
    public $groupName;

    public $photo;

    #[Locked]
    public $cover_url;

    #[Locked]
    public $totalParticipants;

    #[Locked]
    public int $pendingJoinRequestsCount = 0;

    /**
     * Name and description as last read or saved: a field that differs was typed
     * into and is not replaced by a live update.
     *
     * @var array{name?: ?string, description?: ?string}
     */
    #[Locked]
    public array $storedDetails = [];

    /** Set by mount(), which has just counted the members. */
    protected bool $participantsCounted = false;

    /** The user's participant, as render() found it. */
    protected ?Participant $viewer = null;

    #[On('participantsCountUpdated')]
    public function participantsCountUpdated(int $newCount)
    {

        return $this->totalParticipants = $newCount;

    }

    private function setDefaultValues(): void
    {
        $this->description = $this->group?->description;
        $this->groupName = $this->group?->name;
        $this->cover_url = $this->conversation->group?->coverImageUrl('large', $this->panel());
        $this->storedDetails = ['name' => $this->groupName, 'description' => $this->description];
    }

    protected function liveScopes(): array
    {
        // Only for those who see the count, so that a request is not news to every member.
        $requests = $this->reviewsJoinRequests($this->conversation->group, $this->viewer) ? ['join-requests'] : [];

        return ['conversation' => ['info', 'members', 'permissions', ...$requests]];
    }

    protected function holdsLiveUpdatesWhileTyping(): bool
    {
        return true;
    }

    protected function liveTypedProperties(): array
    {
        return ['groupName'];
    }

    /** The members and pending requests are counted again by render(). */
    protected function applyLiveState(array $scopes): void
    {
        $this->conversation->unsetRelation('group');
        $group = $this->conversation->group;

        foreach (['groupName' => 'name', 'description' => 'description'] as $property => $column) {
            if ($this->{$property} === ($this->storedDetails[$column] ?? null)) {
                $this->{$property} = $group?->{$column};
            }

            $this->storedDetails[$column] = $group?->{$column};
        }

        $this->cover_url = $group?->coverImageUrl('large', $this->panel());
    }

    public function messages(): array
    {
        return [
            'groupName.required' => __('wirechat::validation.required', ['attribute' => __('wirechat::chat.group.info.inputs.name.label')]),
            'groupName.max' => __('wirechat::validation.max.string', ['attribute' => __('wirechat::chat.group.info.inputs.name.label')]),
            'description.max' => __('wirechat::validation.max.string', ['attribute' => __('wirechat::chat.group.info.inputs.description.label')]),
            'photo.max' => __('wirechat::validation.max.file', ['attribute' => __('wirechat::chat.group.info.inputs.photo.label')]),
            'photo.image' => __('wirechat::validation.image', ['attribute' => __('wirechat::chat.group.info.inputs.photo.label')]),
            'photo.mimes' => __('wirechat::validation.mimes', ['attribute' => __('wirechat::chat.group.info.inputs.photo.label')]),
        ];
    }

    public static function closeModalOnEscapeIsForceful(): bool
    {
        return false;
    }

    public function updatedDescription($value)
    {

        abort_unless($this->conversation->isGroup(), 405);
        $this->authorizeEditGroupInfo();

        // The browser may send an array, which the view cannot print.
        if (is_array($value)) {
            $this->description = $this->storedDetails['description'] ?? null;

            return;
        }

        $this->validate(
            ['description' => 'nullable|string|max:500']
        );

        try {
            $this->conversation->group?->updateOrCreate(['conversation_id' => $this->conversation->id], ['description' => $value]);
        } catch (PDOException $exception) {
            $this->toastBusy($exception);
            $this->description = $this->storedDetails['description'] ?? null;

            return;
        }

        $this->storedDetails['description'] = $value;
        $this->notifyDone(__('wirechat::toasts.group_saved'));
    }

    public function saveDescription(?string $value = null): void
    {
        if ($value !== null) {
            $this->description = $value;
        }

        $this->updatedDescription($this->description);
    }

    /* Update Group name when for submittted */
    public function updateGroupName()
    {

        abort_unless($this->conversation->isGroup(), 405);
        $this->authorizeEditGroupInfo();

        if (is_array($this->groupName)) {
            $this->groupName = null;
        }

        $this->validate(
            ['groupName' => 'required|string|max:120']
        );

        $this->conversation->group?->updateOrCreate(['conversation_id' => $this->conversation->id], ['name' => $this->groupName]);
        $this->storedDetails['name'] = $this->groupName;

        $this->refreshViewsOfTheGroup();
        $this->notifyDone(__('wirechat::toasts.group_saved'));
    }

    /**
     * Group Photo  Configuration
     */
    public function deletePhoto()
    {

        abort_unless($this->conversation->isGroup(), 405);
        $this->authorizeEditGroupInfo();
        $this->conversation->group?->cover()->first()?->delete();

        $this->reset('photo');
        $this->resetValidation('photo');
        $this->cover_url = null;

        $this->refreshViewsOfTheGroup();
        $this->notifyDone(__('wirechat::toasts.photo_removed'));
    }

    /**
     * Group Photo  Configuration
     */
    public function updatedPhoto($photo)
    {

        abort_unless($this->conversation->isGroup(), 405);
        $this->authorizeEditGroupInfo();

        // validate
        $this->validate([
            'photo' => 'image|max:12024|nullable|mimes:png,jpg,jpeg,webp',
        ]);

        if (! $photo) {
            return;
        }

        // Keep the existing cover until both the upload and its attachment are saved.
        $group = $this->conversation->group;
        $previous = $group->cover()->get();
        $cover = $group->storeCoverPhoto($photo);
        $previous->each->delete();
        $group->unsetRelation('cover');

        $this->cover_url = $cover->thumbnailUrl('large', $this->panel()) ?? $cover->url;
        $this->reset('photo');

        $this->refreshViewsOfTheGroup();
        $this->notifyDone(__('wirechat::toasts.photo_saved'));
    }

    /** The chat and the chat list show the name and photo; this dialog renders anyway. */
    private function refreshViewsOfTheGroup(): void
    {
        $this->dispatch('refresh')->to(Chats::class);
        $this->dispatch('refresh')->to(Chat::class);
    }

    private function authorizeEditGroupInfo(): void
    {
        abort_unless(
            Access::group(auth()->user(), 'editGroupInfo', $this->conversation->group),
            403,
            __('wirechat::chat.group.info.messages.edit_not_allowed')
        );
    }

    /**
     * Delete  private or self chat  */
    public function deleteGroup()
    {
        abort_unless(auth()->check(), 401);
        abort_unless($this->panel()->hasDeleteChatAction(), 403);

        abort_unless(auth()->user()->belongsToConversation($this->conversation), 403, __('wirechat::errors.cannot_delete_group'));

        abort_if($this->conversation->isPrivate(), 403, __('wirechat::errors.cannot_delete_private'));

        abort_unless(Access::group(auth()->user(), 'deleteGroup', $this->conversation->group), 403, __('wirechat::errors.cannot_delete_group'));

        // Ensure all participants are removed before deleting the group
        $hasOtherMembers = $this->conversation->participants()
            ->withoutParticipantable(auth()->user())
            ->exceptOwners()
            ->exists();

        abort_if($hasOtherMembers, 403, __('wirechat::errors.remove_members_first'));

        // handle widget termination
        $this->handleComponentTermination(
            redirectRoute: $this->panel()->chatsUrl(),
            events: [
                ['close-chat',  ['conversation' => $this->conversation->id]],
                Chats::class => ['chat-deleted',  [$this->conversation->id]],
            ]
        );

        // Soft Delete conversation
        $this->conversation->deleteFor(auth()->user());

        // Other tabs must not keep a working composer until the job has run.
        $owner = $this->conversation->participant(auth()->user());
        app(LiveUpdates::class)->conversation($this->conversation, $this->conversation->id, 'deleted');
        app(LiveUpdates::class)->participant($this->conversation, $owner->participantable_type, $owner->participantable_id, $this->conversation->id, 'membership');

        // Dispatch job to delete conversation in backgroud
        // This is done to not hold up page for user incase of long running prcoess and to also give time for widget to settle avoiding 404 livewire hydrate errors
        DeleteConversationJob::dispatch($this->conversation, $this->panel);

        $this->notifyDone(__('wirechat::toasts.group_deleted'));
    }

    public function exitConversation()
    {
        abort_unless(auth()->check(), 401);

        $auth = auth()->user();

        // make sure owner if group cannot be removed from chat
        abort_if($auth->isOwnerOf($this->conversation), 403, __('wirechat::errors.owner_cannot_exit'));

        // delete conversation
        $auth->exitConversation($this->conversation);

        $this->handleComponentTermination(
            redirectRoute: $this->panel()->chatsUrl(),
            events: [
                'close-chat',
                Chats::class => ['chat-exited',  [$this->conversation->id]],
            ]
        );
        $this->notifyDone(__('wirechat::toasts.group_left'));
    }

    public function placeholder()
    {
        return <<<'HTML'
        <div>
            <x-wirechat::skeleton shape="info" :count="3" />
        </div>
        HTML;
    }

    public function mount()
    {
        $this->initializePanel($this->panel);

        abort_if(empty($this->conversation), 404);

        abort_unless(auth()->check(), 401);
        abort_unless($this->conversation->isGroup(), 403, __('wirechat::chat.group.info.messages.invalid_conversation_type_error'));
        abort_unless(Access::conversation(auth()->user(), 'viewChat', $this->conversation), 403);
        abort_if(app(ChatLocks::class)->isClosed($this->conversation->getKey(), auth()->user()), 403, __('wirechat::chat_lock.is_locked'));

        $this->conversation = $this->conversation->load('group.conversation', 'group.cover')->loadCount('participants');

        $this->totalParticipants = $this->conversation->participants_count;
        $this->participantsCounted = true;
        $this->group = $this->conversation->group;
        $this->setDefaultValues();
    }

    public function render()
    {

        // Members may join or leave in other requests, so the database decides.
        if (! $this->participantsCounted) {
            $this->totalParticipants = $this->conversation->participants()->count();
        }

        // A public property wins over view data, so the view's $group is refreshed here:
        // after the group is deleted it must be null, not the model the request came with.
        $this->group = $this->conversation->group;
        // Every access check of this render asks whether the place was removed: read that once.
        $participant = $this->viewer = $this->conversation->participant(auth()->user())?->load('actions');
        $this->pendingJoinRequestsCount = $this->group?->requiresInviteApproval() && $this->reviewsJoinRequests($this->group, $participant)
            ? $this->group->pendingJoinRequests()->count()
            : 0;

        return view('wirechat::livewire.chat.group.info', [
            'receiver' => $this->conversation->getReceiver(),
            'participant' => $participant,
        ]);
    }

    /** @see ComponentViewData */
    protected function wirechatViewData(array $data): array
    {
        $participant = $data['participant'] ?? $this->conversation->participant(auth()->user());
        $group = $this->conversation->group;
        $hasInvitations = $this->panel()->hasGroupInvitations();

        $canDeleteGroup = $this->panel()->hasDeleteChatAction() && Access::group(auth()->user(), 'deleteGroup', $group, $participant);

        $countriesEnabled = app(CountryRestrictions::class)->enabled();
        $countries = $countriesEnabled ? ($group?->allowedCountries() ?? []) : [];

        $agesEnabled = app(AgeRestrictions::class)->enabled();

        return [
            'minimumAge' => $agesEnabled ? $group?->minimumAge() : null,
            'canManageAgeLimit' => $agesEnabled && Access::group(auth()->user(), 'manageAgeLimit', $group, $participant),
            'countryNames' => Countries::names($countries),
            'rulesEnabled' => $this->panel()->hasGroupRules(),
            'hasRules' => filled($group?->rules),
            'canManageRules' => $this->panel()->hasGroupRules() && Access::group(auth()->user(), 'manageRules', $group, $participant),
            'canManagePassword' => $hasInvitations && $this->panel()->hasGroupPasswords() && ! app(SecretChats::class)->isGroup($this->conversation->getKey())
                && Access::group(auth()->user(), 'manageInvites', $group, $participant),
            'hasPassword' => (bool) $group?->hasPassword(),
            'canManageCountries' => $countriesEnabled && Access::group(auth()->user(), 'manageCountries', $group, $participant),
            'canSearch' => $this->panel()->hasMessageSearch(),
            'dangerActions' => $this->dangerActions(! $participant?->isOwner(), $canDeleteGroup),
            'authIsAdminInGroup' => $participant?->isAdmin(),
            'authIsOwner' => $participant?->isOwner(),
            'isGroup' => $this->conversation->isGroup(),
            'canEditGroupInfo' => Access::group(auth()->user(), 'editGroupInfo', $group, $participant),
            'canAddMembers' => Access::group(auth()->user(), 'addMembers', $group, $participant),
            'canManagePermissions' => Access::group(auth()->user(), 'managePermissions', $group, $participant),
            'canDeleteGroup' => $canDeleteGroup,
            'canTransferOwnership' => Access::group(auth()->user(), 'transferOwnership', $group, $participant),
            'canManageJoinRequests' => $hasInvitations && $group?->requiresInviteApproval()
                && Access::group(auth()->user(), 'manageJoinRequests', $group, $participant),
            // Nobody enters an encrypted group by a link.
            'canUseInviteLinks' => $hasInvitations && ! app(SecretChats::class)->isGroup($this->conversation->getKey())
                && Access::group(auth()->user(), 'inviteViaLink', $group, $participant),
        ];
    }

    /** @return list<array{action: string, label: string, confirm: string, helper: ?string, icon: mixed, iconAttributes: mixed}> */
    protected function dangerActions(bool $canExit, bool $canDelete): array
    {
        $item = static fn (string $action, string $key, ?string $icon, ?string $helper = null): array => [
            'action' => $action,
            'label' => __("wirechat::chat.group.info.actions.{$key}.label"),
            'confirm' => __("wirechat::chat.group.info.actions.{$key}.confirmation_message"),
            'helper' => $helper,
            'icon' => $icon,
            'iconAttributes' => [],
        ];

        return [
            ...($canExit ? [$item('exitConversation', 'exit_group', 'wirechat::icons.logout')] : []),
            ...($canDelete ? [$item('deleteGroup', 'delete_group', null, __('wirechat::chat.group.info.actions.delete_group.helper_text'))] : []),
        ];
    }

    #[\Override]
    protected function authorizeDialog(): void
    {
        abort_unless($this->conversation->isGroup(), 403, __('wirechat::errors.groups_only'));
        abort_unless(Access::conversation(auth()->user(), 'viewChat', $this->conversation), 403, __('wirechat::errors.resource_forbidden'));
        abort_if(app(ChatLocks::class)->isClosed($this->conversation->getKey(), auth()->user()), 403, __('wirechat::chat_lock.is_locked'));
    }
}
