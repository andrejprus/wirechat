<?php

namespace Wirechat\Wirechat\Livewire\Chat\Group;

use Livewire\Attributes\Locked;
use Livewire\WithFileUploads;
use PDOException;
use Wirechat\Wirechat\Enums\GroupPermission;
use Wirechat\Wirechat\Facades\Wirechat;
use Wirechat\Wirechat\Livewire\Concerns\HasPanel;
use Wirechat\Wirechat\Livewire\Concerns\ModalComponent;
use Wirechat\Wirechat\Livewire\Concerns\ReauthorizesDialog;
use Wirechat\Wirechat\Livewire\Concerns\ReceivesLiveUpdates;
use Wirechat\Wirechat\Livewire\Concerns\RefusesLockedChat;
use Wirechat\Wirechat\Livewire\Concerns\SendsToasts;
use Wirechat\Wirechat\Models\Conversation;
use Wirechat\Wirechat\Models\Participant;
use Wirechat\Wirechat\Panel;
use Wirechat\Wirechat\Support\Access;
use Wirechat\Wirechat\Support\WriteTransaction;

class Permissions extends ModalComponent
{
    use HasPanel;
    use ReauthorizesDialog;
    use ReceivesLiveUpdates;
    use RefusesLockedChat;
    use SendsToasts;
    use WithFileUploads;

    #[Locked]
    public Conversation $conversation;

    #[Locked]
    public $group;

    protected ?Participant $authParticipant = null;

    public $users;

    public $search;

    public $selectedMembers;

    /* Permissions */
    public bool $allow_members_to_send_messages = false;

    public bool $allow_members_to_add_others = false;

    public bool $allow_members_to_invite_others_via_link = false;

    public bool $allow_members_to_edit_group_info = false;

    public bool $admins_must_approve_new_members = false;

    public static function closeModalOnEscape(): bool
    {

        return true;
    }

    public static function closeModalOnEscapeIsForceful(): bool
    {
        return false;
    }

    #[\Override]
    public static function modalAttributes(): array
    {
        return [
            'closeOnEscape' => true,
        ];
    }

    protected bool $saveFailed = false;

    public function updating($field, $value)
    {
        $user = auth()->user();
        abort_unless($user !== null, 401);
        abort_unless(GroupPermission::tryFrom((string) $field) !== null && is_bool($value), 422);

        try {
            WriteTransaction::run($this->conversation, function () use ($user, $field, $value) {
                abort_unless($this->conversation->isGroup(), 403, __('wirechat::errors.groups_only'));
                abort_unless($user->belongsToConversation($this->conversation), 403, __('wirechat::errors.resource_forbidden'));

                $participant = $this->conversation->participants()
                    ->whereParticipantable($user)
                    ->first();

                $this->group = Wirechat::groupModelClass()::query()->where('conversation_id', $this->conversation->getKey())->firstOrFail();

                abort_unless($participant instanceof Participant && Access::group($user, 'managePermissions', $this->group, $participant), 403, __('wirechat::errors.cannot_edit_permissions'));

                $this->group->setAttribute($field, $value)->save();
            });
        } catch (PDOException $exception) {
            // Livewire still assigns the new value, so render() reads the stored one back.
            $this->toastBusy($exception);
            $this->saveFailed = true;

            return;
        }

        $this->dispatch('refreshGroupInvites');
        $this->notifyDone(__('wirechat::toasts.permissions_saved'));
    }

    public function mount()
    {
        abort_unless(auth()->check(), 401);
        $this->initializePanel($this->panel);
        $this->authorizeDialog();
        $this->setDefaultValues();
    }

    #[\Override]
    protected function authorizeDialog(): void
    {
        abort_unless($this->conversation->isGroup(), 403, __('wirechat::errors.groups_only'));
        $this->group = $this->conversation->group;
        self::authorizeDialogAccess($this->panel(), ['conversation' => $this->conversation]);
    }

    #[\Override]
    public static function authorizeDialogAccess(Panel $panel, array $arguments): void
    {
        abort_unless(Access::group(auth()->user(), 'managePermissions', $arguments['conversation']->group), 403, __('wirechat::errors.cannot_edit_permissions'));
        self::refuseLockedChat($arguments['conversation']);
    }

    private function setDefaultValues(): void
    {

        $this->allow_members_to_send_messages = $this->group->allow_members_to_send_messages;
        $this->allow_members_to_add_others = $this->group->allow_members_to_add_others;
        $this->allow_members_to_invite_others_via_link = $this->group->allow_members_to_invite_others_via_link;
        $this->allow_members_to_edit_group_info = $this->group->allow_members_to_edit_group_info;
        $this->admins_must_approve_new_members = (bool) $this->group->admins_must_approve_new_members;

    }

    public function render()
    {
        if ($this->saveFailed) {
            $this->conversation->unsetRelation('group');
            $this->group = $this->conversation->group;
            $this->setDefaultValues();
        }

        // Pass data to the view
        return view('wirechat::livewire.chat.group.permissions', ['maxGroupMembers' => $this->panel()->getMaxGroupMembers()]);
    }

    protected function liveScopes(): array
    {
        return ['conversation' => ['permissions', 'members']];
    }

    protected function applyLiveState(array $scopes): void
    {
        $this->setDefaultValues();
    }
}
