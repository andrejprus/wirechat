<?php

namespace Wirechat\Wirechat\Livewire\Chat\Group\Links;

use Carbon\CarbonInterface;
use Livewire\Attributes\Locked;
use Wirechat\Wirechat\Livewire\Chat\Group\ChecksInviteContext;
use Wirechat\Wirechat\Livewire\Concerns\HasPanel;
use Wirechat\Wirechat\Livewire\Concerns\ModalComponent;
use Wirechat\Wirechat\Livewire\Concerns\ReauthorizesDialog;
use Wirechat\Wirechat\Livewire\Concerns\RefusesLockedChat;
use Wirechat\Wirechat\Models\Conversation;
use Wirechat\Wirechat\Models\Invite;
use Wirechat\Wirechat\Models\Participant;
use Wirechat\Wirechat\Panel;
use Wirechat\Wirechat\Services\DateFormats;
use Wirechat\Wirechat\Support\Access;
use Wirechat\Wirechat\Support\Enums\ToastType;
use Wirechat\Wirechat\Support\ViewerTime;

class Show extends ModalComponent
{
    use ChecksInviteContext;
    use HasPanel;
    use ReauthorizesDialog;
    use RefusesLockedChat;

    #[Locked]
    public Conversation $conversation;

    #[Locked]
    public Invite $invite;

    #[Locked]
    public $group;

    protected ?Participant $authParticipant = null;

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

        $this->conversation = $this->conversation->load('group');
        $this->authorizeDialog();
        $this->invite = $this->invite->loadMissing('createdBy');
    }

    public function revokeLink(): void
    {
        abort_unless(Access::group(auth()->user(), 'manageInvites', $this->conversation->group), 403, __('wirechat::errors.cannot_revoke_links'));
        abort_if($this->invite->is_primary, 403, __('wirechat::errors.primary_link_permanent'));

        $this->invite->revoke();

        $this->dispatch('refreshGroupInvites');
        $this->dispatch('wirechat-toast', type: ToastType::Success->value, message: __('wirechat::chat.group.invite_link.show.messages.revoked_success'));
        $this->closeWirechatModal();
    }

    public function render()
    {
        $user = auth()->user();

        return view('wirechat::livewire.chat.group.links.show', [
            'inviteUrl' => $this->invite->isActive() ? $this->panel()->inviteRouteIfRegistered($this->invite->token) : null,
            'createdAtLabel' => $this->invite->created_at === null ? null : app(DateFormats::class)->current()->dateTime(
                $this->invite->created_at->toImmutable()->setTimezone(ViewerTime::zone()),
                static fn (CarbonInterface $at): string => $at->translatedFormat(__('wirechat::chat.date_formats.date_time')),
            ),
            'canRevokeLink' => ! $this->invite->is_primary && ! $this->invite->revoked_at,
            'canSendLink' => Access::createChats($user) && Access::group($user, 'inviteViaLink', $this->group, $this->authParticipant),
        ]);
    }

    #[\Override]
    protected function authorizeDialog(): void
    {
        $this->group = $this->conversation->group;
        $this->authParticipant = $this->conversation->participant(auth()->user());
        self::authorizeLink($this->panel(), $this->conversation, $this->invite, $this->authParticipant);
    }

    #[\Override]
    public static function authorizeDialogAccess(Panel $panel, array $arguments): void
    {
        self::authorizeLink($panel, $arguments['conversation'], $arguments['invite'], null);
    }

    private static function authorizeLink(Panel $panel, Conversation $conversation, Invite $invite, ?Participant $participant): void
    {
        abort_unless($panel->hasGroupInvitations(), 404);
        abort_unless(Access::group(auth()->user(), 'manageInvites', $conversation->group, $participant), 403, __('wirechat::errors.cannot_access_links'));
        self::assertInviteContext($panel, $conversation, $conversation->group, $invite);
        self::refuseLockedChat($conversation);
    }
}
