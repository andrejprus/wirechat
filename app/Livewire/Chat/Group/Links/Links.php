<?php

namespace Wirechat\Wirechat\Livewire\Chat\Group\Links;

use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Wirechat\Wirechat\Livewire\Chat\Group\ChecksInviteContext;
use Wirechat\Wirechat\Livewire\Concerns\CreatesGroupInvites;
use Wirechat\Wirechat\Livewire\Concerns\HasPanel;
use Wirechat\Wirechat\Livewire\Concerns\ModalComponent;
use Wirechat\Wirechat\Livewire\Concerns\RateLimitsActions;
use Wirechat\Wirechat\Livewire\Concerns\ReauthorizesDialog;
use Wirechat\Wirechat\Livewire\Concerns\ReceivesLiveUpdates;
use Wirechat\Wirechat\Livewire\Concerns\RefusesLockedChat;
use Wirechat\Wirechat\Models\Conversation;
use Wirechat\Wirechat\Models\Invite;
use Wirechat\Wirechat\Models\Participant;
use Wirechat\Wirechat\Panel;
use Wirechat\Wirechat\Support\Access;
use Wirechat\Wirechat\Support\Enums\ToastType;

#[On('refreshGroupInvites')]
class Links extends ModalComponent
{
    use ChecksInviteContext;
    use CreatesGroupInvites;
    use HasPanel;
    use RateLimitsActions;
    use ReauthorizesDialog;
    use ReceivesLiveUpdates;
    use RefusesLockedChat;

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
        abort_unless(auth()->user()->belongsToConversation($this->conversation), 403, __('wirechat::errors.resource_forbidden'));
        abort_if($this->conversation->isPrivate(), 403, __('wirechat::errors.groups_only'));

        $this->conversation = $this->conversation->load('group.cover');
        $this->group = $this->conversation->group;
        $this->authParticipant = $this->conversation->participant(auth()->user());

        abort_unless($this->canUseInviteLinks(), 403, __('wirechat::errors.cannot_use_links'));
        self::refuseLockedChat($this->conversation);

        $this->invite = $this->resolvePrimaryInvite();
    }

    protected function resolvePrimaryInvite(): Invite
    {
        return $this->findOrCreatePrimaryInvite($this->conversation, $this->group, $this->panel()->getId(), fn () => $this->createInvite(primary: true));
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
        abort_unless(Access::group(auth()->user(), 'manageInvites', $this->conversation->group), 403, __('wirechat::errors.cannot_reset_links'));

        // A reset makes a link too.
        if (! $this->withinRateLimit('invite_links')) {
            return;
        }

        $this->invite = $this->replacePrimaryInvite($this->conversation, $this->group, $this->panel()->getId(), fn () => $this->createInvite(primary: true));

        $this->dispatch('wirechat-toast', type: ToastType::Success->value, message: __('wirechat::chat.group.invite_link.messages.reset_success'));
    }

    public function render()
    {
        // Every access check below asks whether this place was removed: read that once.
        $authParticipant = $this->authParticipant?->loadMissing('actions');
        $canManageInvites = Access::group(auth()->user(), 'manageInvites', $this->group, $authParticipant);
        // A refresh may follow another user's reset, even without broadcasts.
        // Never create a link as a side effect of rendering.
        $primaryInvite = $this->wirechatPanelHydrated
            ? $this->primaryInvites($this->group, $this->panel()->getId())->with('createdBy')->first()
            : $this->invite->fresh(['createdBy']);
        // Published views still receive the model when its URL has expired.
        $this->invite = $primaryInvite ?? $this->invite;
        $this->checkInviteContext($this->invite);
        $this->invite->loadMissing('createdBy');
        $requiresApproval = $this->group->requiresInviteApproval();
        $canManageJoinRequests = $requiresApproval && Access::group(auth()->user(), 'manageJoinRequests', $this->group, $authParticipant);

        return view('wirechat::livewire.chat.group.links.links', [
            'primaryInvite' => $this->invite,
            'primaryInviteUrl' => $primaryInvite?->isActive() ? $this->panel()->inviteRouteIfRegistered($primaryInvite->token) : null,
            'canManageInvites' => $canManageInvites,
            'canSendLink' => Access::createChats(auth()->user()),
            'canResetLink' => $canManageInvites,
            'canManageJoinRequests' => $canManageJoinRequests,
            'canEditGroupAccess' => Access::group(auth()->user(), 'managePermissions', $this->group, $authParticipant),
            'pendingJoinRequestsCount' => $canManageJoinRequests ? $this->group->pendingJoinRequests()->count() : 0,
            'requiresAdminApproval' => $requiresApproval,
            'hasPassword' => $this->group->hasPassword(),
        ]);
    }

    protected function canUseInviteLinks(): bool
    {
        return Access::group(auth()->user(), 'inviteViaLink', $this->group, $this->authParticipant);
    }

    #[\Override]
    public static function authorizeDialogAccess(Panel $panel, array $arguments): void
    {
        abort_unless($panel->hasGroupInvitations(), 404);
        abort_unless(Access::group(auth()->user(), 'inviteViaLink', $arguments['conversation']->group), 403, __('wirechat::errors.cannot_use_links'));
        self::refuseLockedChat($arguments['conversation']);
    }

    #[\Override]
    protected function authorizeDialog(): void
    {
        abort_unless($this->panel()->hasGroupInvitations(), 404);
        $this->group = $this->conversation->group;
        $this->authParticipant = $this->conversation->participant(auth()->user());
        abort_unless($this->canUseInviteLinks(), 403, __('wirechat::errors.cannot_use_links'));
        self::refuseLockedChat($this->conversation);
    }

    protected function liveScopes(): array
    {
        $requests = $this->reviewsJoinRequests($this->group, $this->authParticipant) ? ['join-requests'] : [];

        return ['conversation' => ['invites', 'permissions', 'members', ...$requests]];
    }

    protected function liveThrottleFactor(): int
    {
        return 2;
    }

    protected function applyLiveState(array $scopes): void
    {
        // The list of further links refuses a viewer who may no longer manage them.
        if (in_array('invites', $scopes, true) && Access::group(auth()->user(), 'manageInvites', $this->group, $this->authParticipant)) {
            $this->dispatch('refreshGroupInvites')->to(ListLinks::class);
        }
    }
}
