<?php

namespace Wirechat\Wirechat\Livewire\Chat\Group\Links;

use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Wirechat\Wirechat\Livewire\Concerns\CreatesGroupInvites;
use Wirechat\Wirechat\Livewire\Concerns\HasPanel;
use Wirechat\Wirechat\Livewire\Concerns\ModalComponent;
use Wirechat\Wirechat\Livewire\Concerns\ReauthorizesDialog;
use Wirechat\Wirechat\Models\Conversation;
use Wirechat\Wirechat\Models\Invite;
use Wirechat\Wirechat\Models\Participant;
use Wirechat\Wirechat\Support\Access;
use Wirechat\Wirechat\Support\Enums\ToastType;

#[On('refreshGroupInvites')]
class Links extends ModalComponent
{
    use CreatesGroupInvites;
    use HasPanel;
    use ReauthorizesDialog;

    #[Locked]
    public Conversation $conversation;

    #[Locked]
    public $group;

    protected ?Participant $authParticipant = null;

    #[Locked]
    public Invite $invite;

    #[\Override]
    public static function modalAttributes(): array
    {
        return [
            'closeOnEscape' => true,
            'closeOnEscapeIsForceful' => false,
            'destroyOnClose' => true,
        ];
    }

    public function mount(): void
    {
        $this->initializePanel($this->panel);

        abort_unless($this->panel()->hasGroupInvitations(), 404);

        abort_unless(auth()->check(), 401);
        abort_unless(auth()->user()->belongsToConversation($this->conversation), 403, 'You do not have permission to access this resource');
        abort_if($this->conversation->isPrivate(), 403, 'This feature is only available for groups');

        $this->conversation = $this->conversation->load('group.cover');
        $this->group = $this->conversation->group;
        $this->authParticipant = $this->conversation->participant(auth()->user());

        abort_unless($this->canUseInviteLinks(), 403, 'You do not have permission to use group invite links');

        $this->invite = $this->resolvePrimaryInvite();
    }

    protected function resolvePrimaryInvite(): Invite
    {
        $invite = $this->group->inviteLinks()
            ->active()
            ->where('panel_id', $this->panel()->getId())
            ->primary()
            ->latest('id')
            ->first();

        return $invite ?? $this->createInvite(primary: true);
    }

    protected function createInvite(bool $primary = false, array $attributes = []): Invite
    {
        $auth = auth()->user();

        return $this->createInviteWithUniqueToken($this->group->inviteLinks(), array_merge([
            'panel_id' => $this->panel()->getId(),
            'created_by_id' => $auth?->getKey(),
            'created_by_type' => $auth?->getMorphClass(),
            'is_primary' => $primary,
        ], $attributes));
    }

    public function resetLink(): void
    {
        abort_unless(Access::group(auth()->user(), 'manageInvites', $this->conversation->group), 403, 'You do not have permission to reset group invite links');

        $this->invite->revoke();
        $this->invite = $this->createInvite(primary: true);

        $this->dispatch('wirechat-toast', type: ToastType::Success->value, message: __('wirechat::chat.group.invite_link.messages.reset_success'));
    }

    public function render()
    {
        $this->group = $this->group->fresh();

        $authParticipant = $this->conversation->participant(auth()->user());
        $canManageInvites = Access::group(auth()->user(), 'manageInvites', $this->group, $authParticipant);
        $primaryInvite = $this->invite->fresh(['createdBy']);
        $requiresApproval = $this->group->requiresInviteApproval();

        return view('wirechat::livewire.chat.group.links.links', [
            'primaryInvite' => $primaryInvite,
            'primaryInviteUrl' => $this->panel()->inviteRouteIfRegistered($primaryInvite->token),
            'canManageInvites' => $canManageInvites,
            'canResetLink' => $canManageInvites,
            'canManageJoinRequests' => $requiresApproval && Access::group(auth()->user(), 'manageJoinRequests', $this->group, $authParticipant),
            'canEditGroupAccess' => (bool) $authParticipant?->isOwner(),
            'pendingJoinRequestsCount' => $requiresApproval ? $this->group->pendingJoinRequests()->count() : 0,
            'requiresAdminApproval' => $requiresApproval,
        ]);
    }

    protected function canUseInviteLinks(): bool
    {
        return Access::group(auth()->user(), 'inviteViaLink', $this->group, $this->authParticipant);
    }

    #[\Override]
    protected function authorizeDialog(): void
    {
        abort_unless(Access::group(auth()->user(), 'inviteViaLink', $this->conversation->group), 403, 'You do not have permission to use group invite links');
    }
}
