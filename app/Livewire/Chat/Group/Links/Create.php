<?php

namespace Wirechat\Wirechat\Livewire\Chat\Group\Links;

use Illuminate\Support\Arr;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Locked;
use Wirechat\Wirechat\Enums\InviteExpiryPreset;
use Wirechat\Wirechat\Enums\InviteUsagePreset;
use Wirechat\Wirechat\Livewire\Attributes\FlatInput;
use Wirechat\Wirechat\Livewire\Concerns\CreatesGroupInvites;
use Wirechat\Wirechat\Livewire\Concerns\HasPanel;
use Wirechat\Wirechat\Livewire\Concerns\ModalComponent;
use Wirechat\Wirechat\Livewire\Concerns\RateLimitsActions;
use Wirechat\Wirechat\Livewire\Concerns\ReauthorizesDialog;
use Wirechat\Wirechat\Livewire\Concerns\RefusesLockedChat;
use Wirechat\Wirechat\Models\Conversation;
use Wirechat\Wirechat\Models\Participant;
use Wirechat\Wirechat\Panel;
use Wirechat\Wirechat\Support\Access;
use Wirechat\Wirechat\Support\Enums\ToastType;
use Wirechat\Wirechat\View\Composers\ComponentViewData;

class Create extends ModalComponent
{
    use CreatesGroupInvites;
    use HasPanel;
    use RateLimitsActions;
    use ReauthorizesDialog;
    use RefusesLockedChat;

    #[Locked]
    public Conversation $conversation;

    #[Locked]
    public $group;

    protected ?Participant $authParticipant = null;

    #[FlatInput]
    public string $name = '';

    #[FlatInput]
    public string $expiryPreset = 'never';

    #[FlatInput]
    public string $usagePreset = 'unlimited';

    #[\Override]
    public static function modalAttributes(): array
    {
        return [
            'closeOnEscape' => true,
            'closeOnEscapeIsForceful' => false,
            'destroyOnClose' => true,
            'closeOnClickAway' => false,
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
        $this->group = $this->conversation->group;
        $this->authParticipant = $this->conversation->participant(auth()->user());

        abort_unless(Access::group(auth()->user(), 'manageInvites', $this->group, $this->authParticipant), 403, __('wirechat::errors.cannot_create_links'));
        self::refuseLockedChat($this->conversation);
    }

    public function createLink(): void
    {
        abort_unless(Access::group(auth()->user(), 'manageInvites', $this->conversation->group), 403, __('wirechat::errors.cannot_create_links'));

        $this->validate([
            'name' => ['nullable', 'string', 'max:120'],
            'expiryPreset' => ['required', Rule::in(array_column(InviteExpiryPreset::cases(), 'value'))],
            'usagePreset' => ['required', Rule::in(array_column(InviteUsagePreset::cases(), 'value'))],
        ]);

        if (! $this->withinRateLimit('invite_links')) {
            return;
        }

        $auth = auth()->user();

        $this->createInviteWithUniqueToken($this->group->inviteLinks(), [
            'panel_id' => $this->panel()->getId(),
            'created_by_id' => $auth?->getKey(),
            'created_by_type' => $auth?->getMorphClass(),
            'name' => filled($this->name) ? trim($this->name) : null,
            'limit' => $this->resolveLimit(),
            'expires_at' => $this->resolveExpiry(),
            'is_primary' => false,
        ]);

        $this->dispatch('refreshGroupInvites');
        $this->dispatch('wirechat-toast', type: ToastType::Success->value, message: __('wirechat::chat.group.invite_link.create.messages.created_success'));
        $this->closeWirechatModal();
    }

    protected function resolveLimit(): ?int
    {
        return InviteUsagePreset::tryFrom($this->usagePreset)?->limit();
    }

    protected function resolveExpiry(): ?Carbon
    {
        return InviteExpiryPreset::tryFrom($this->expiryPreset)?->expiresAt();
    }

    public function render()
    {
        return view('wirechat::livewire.chat.group.links.create');
    }

    /** @see ComponentViewData */
    protected function wirechatViewData(array $data): array
    {
        $expiry = Arr::pluck(
            InviteExpiryPreset::cases(),
            fn (InviteExpiryPreset $preset) => __('wirechat::chat.group.invite_link.create.options.expiry.'.$preset->value),
            'value',
        );

        $usage = Arr::pluck(
            InviteUsagePreset::cases(),
            fn (InviteUsagePreset $preset) => $preset === InviteUsagePreset::UNLIMITED
                ? __('wirechat::chat.group.invite_link.create.options.usage.unlimited')
                : $preset->value,
            'value',
        );

        $usageKeys = array_map('strval', array_keys($usage));

        return [
            'neverExpiryKey' => InviteExpiryPreset::NEVER->value,
            'unlimitedUsageKey' => InviteUsagePreset::UNLIMITED->value,
            'expirySliderOptions' => $expiry,
            'expirySliderKeys' => array_keys($expiry),
            'expirySliderIndex' => array_search($this->expiryPreset, array_keys($expiry), true),
            'usageSliderOptions' => $usage,
            'usageSliderKeys' => $usageKeys,
            'usageSliderIndex' => array_search($this->usagePreset, $usageKeys, true),
        ];
    }

    #[\Override]
    protected function authorizeDialog(): void
    {
        self::authorizeDialogAccess($this->panel(), ['conversation' => $this->conversation]);
        abort_unless($this->group?->is($this->conversation->group), 404);
    }

    #[\Override]
    public static function authorizeDialogAccess(Panel $panel, array $arguments): void
    {
        abort_unless($panel->hasGroupInvitations(), 404);
        abort_unless(Access::group(auth()->user(), 'manageInvites', $arguments['conversation']->group), 403, __('wirechat::errors.cannot_create_links'));
        self::refuseLockedChat($arguments['conversation']);
    }
}
