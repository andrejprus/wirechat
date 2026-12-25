<?php

namespace Wirechat\Wirechat\Livewire\Chat\Group;

use Livewire\Attributes\Locked;
// use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;
use Wirechat\Wirechat\Enums\GroupPermission;
use Wirechat\Wirechat\Facades\Wirechat;
use Wirechat\Wirechat\Livewire\Concerns\HasPanel;
use Wirechat\Wirechat\Livewire\Concerns\ModalComponent;
use Wirechat\Wirechat\Models\Conversation;
use Wirechat\Wirechat\Models\Participant;
use Wirechat\Wirechat\Support\Access;

class Permissions extends ModalComponent
{
    use HasPanel;
    use WithFileUploads;

    #[Locked]
    public Conversation $conversation;

    public $group;

    // #[Locked]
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

    public function updating($field, $value)
    {
        $user = auth()->user();
        abort_unless($user !== null, 401);
        abort_unless(GroupPermission::tryFrom((string) $field) !== null && is_bool($value), 422);

        $this->conversation->getConnection()->transaction(function () use ($user, $field, $value) {
            abort_unless($this->conversation->isGroup(), 403, 'This feature is only available for groups');
            abort_unless($user->belongsToConversation($this->conversation), 403, 'You do not have permission to access this resource');

            $participant = $this->conversation->participants()
                ->whereParticipantable($user)
                ->lockForUpdate()
                ->first();

            $this->group = Wirechat::groupModelClass()::query()->where('conversation_id', $this->conversation->getKey())->firstOrFail();

            abort_unless($participant instanceof Participant && Access::group($user, 'managePermissions', $this->group, $participant), 403, 'You do not have permission to edit group permissions');

            $this->group->setAttribute($field, $value)->save();
        });

        $this->dispatch('refreshGroupInvites');
    }

    public function mount()
    {
        abort_unless(auth()->check(), 401);
        abort_unless(auth()->user()->belongsToConversation($this->conversation), 403, 'You do not have permission to access this resource');

        abort_if($this->conversation->isPrivate(), 403, 'This feature is only available for groups');

        $this->group = $this->conversation->group;

        abort_unless(Access::group(auth()->user(), 'managePermissions', $this->group), 403, 'You do not have permission to edit group permissions');

        $this->setDefaultValues();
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

        // Pass data to the view
        return view('wirechat::livewire.chat.group.permissions', ['maxGroupMembers' => $this->panel()->getMaxGroupMembers()]);
    }
}
