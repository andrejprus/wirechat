<?php

namespace Wirechat\Wirechat\Livewire\Chat\Group\Links;

use Carbon\CarbonInterface;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Locked;
use Wirechat\Wirechat\Actions\Invites\UpdateGroupInvite;
use Wirechat\Wirechat\Enums\InviteExpiryPreset;
use Wirechat\Wirechat\Enums\InviteUsagePreset;
use Wirechat\Wirechat\Livewire\Attributes\FlatInput;
use Wirechat\Wirechat\Livewire\Chat\Group\ChecksInviteContext;
use Wirechat\Wirechat\Livewire\Concerns\HasPanel;
use Wirechat\Wirechat\Livewire\Concerns\ModalComponent;
use Wirechat\Wirechat\Livewire\Concerns\OpensAsDialog;
use Wirechat\Wirechat\Livewire\Concerns\RateLimitsActions;
use Wirechat\Wirechat\Livewire\Concerns\ReauthorizesDialog;
use Wirechat\Wirechat\Livewire\Concerns\RefusesLockedChat;
use Wirechat\Wirechat\Livewire\Concerns\SendsToasts;
use Wirechat\Wirechat\Models\Conversation;
use Wirechat\Wirechat\Models\Invite;
use Wirechat\Wirechat\Models\Participant;
use Wirechat\Wirechat\Panel;
use Wirechat\Wirechat\Services\DateFormats;
use Wirechat\Wirechat\Support\Access;
use Wirechat\Wirechat\Support\ViewerTime;

class Show extends ModalComponent
{
    use ChecksInviteContext;
    use HasPanel;
    use OpensAsDialog;
    use RateLimitsActions;
    use ReauthorizesDialog;
    use RefusesLockedChat;
    use SendsToasts;

    #[Locked]
    public Conversation $conversation;

    #[Locked]
    public Invite $invite;

    #[Locked]
    public $group;

    protected ?Participant $authParticipant = null;

    #[Locked]
    public bool $editing = false;

    #[FlatInput]
    public string $name = '';

    /** An InviteExpiryPreset counted from now, or empty to keep the present end. */
    #[FlatInput]
    public string $expiryPreset = '';

    /** An InviteUsagePreset, or empty to keep the present limit. */
    #[FlatInput]
    public string $usagePreset = '';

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

    public function editLink(): void
    {
        $this->authorizeEditing();

        $this->editing = true;
        $this->name = (string) $this->invite->name;
        $this->reset('expiryPreset', 'usagePreset');
        $this->resetValidation();
    }

    public function cancelEdit(): void
    {
        $this->editing = false;
        $this->reset('name', 'expiryPreset', 'usagePreset');
        $this->resetValidation();
    }

    public function saveLink(): void
    {
        abort_unless($this->editing, 409);
        $this->authorizeEditing();

        $this->validate([
            'name' => ['nullable', 'string', 'max:120'],
            'expiryPreset' => ['nullable', Rule::enum(InviteExpiryPreset::class)],
            'usagePreset' => ['nullable', Rule::enum(InviteUsagePreset::class)],
        ]);

        if (! $this->withinRateLimit('invite_links')) {
            return;
        }

        $changes = ['name' => filled($this->name) ? trim($this->name) : null];

        if ($expiry = InviteExpiryPreset::tryFrom($this->expiryPreset)) {
            $changes['expires_at'] = $expiry->expiresAt();
        }

        if ($usage = InviteUsagePreset::tryFrom($this->usagePreset)) {
            $changes['limit'] = $usage->limit();
        }

        $this->invite = app(UpdateGroupInvite::class)->handle($this->invite, $changes, 'usagePreset')->loadMissing('createdBy');

        $this->cancelEdit();
        $this->dispatch('refreshGroupInvites');
        $this->notifyDone(__('wirechat::chat.group.invite_link.show.messages.updated_success'));
    }

    public function revokeLink(): void
    {
        abort_unless(Access::group(auth()->user(), 'manageInvites', $this->conversation->group), 403, __('wirechat::errors.cannot_revoke_links'));
        abort_if($this->invite->is_primary, 403, __('wirechat::errors.primary_link_permanent'));

        $this->invite->revoke();

        $this->dispatch('refreshGroupInvites');
        $this->notifyDone(__('wirechat::chat.group.invite_link.show.messages.revoked_success'));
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
            'canEditLink' => UpdateGroupInvite::allows($this->invite),
            'expiryChoices' => $this->editing ? $this->expiryChoices() : [],
            'usageChoices' => $this->editing ? $this->usageChoices() : [],
            'canSendLink' => Access::createChats($user) && Access::group($user, 'inviteViaLink', $this->group, $this->authParticipant),
        ]);
    }

    private function authorizeEditing(): void
    {
        abort_unless(Access::group(auth()->user(), 'manageInvites', $this->conversation->group), 403, __('wirechat::errors.cannot_access_links'));
        $this->checkInviteContext($this->invite);
        self::refuseLockedChat($this->conversation);
        abort_unless(UpdateGroupInvite::allows($this->invite), 403, __('wirechat::errors.resource_forbidden'));
    }

    /** @return array<string, string> */
    private function expiryChoices(): array
    {
        $choices = ['' => __('wirechat::chat.group.invite_link.show.labels.keep_current', [
            'value' => $this->invite->expires_at?->diffForHumans() ?: __('wirechat::chat.group.invite_link.show.labels.never'),
        ])];

        foreach (InviteExpiryPreset::cases() as $preset) {
            $choices[$preset->value] = __('wirechat::chat.group.invite_link.create.options.expiry.'.$preset->value);
        }

        return $choices;
    }

    /** @return array<int|string, string> */
    private function usageChoices(): array
    {
        $choices = ['' => __('wirechat::chat.group.invite_link.show.labels.keep_current', [
            'value' => $this->invite->limit ?: __('wirechat::chat.group.invite_link.show.labels.unlimited'),
        ])];

        foreach (InviteUsagePreset::cases() as $preset) {
            $choices[$preset->value] = $preset === InviteUsagePreset::UNLIMITED
                ? __('wirechat::chat.group.invite_link.create.options.usage.unlimited')
                : $preset->value;
        }

        return $choices;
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
