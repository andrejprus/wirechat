<?php

namespace Wirechat\Wirechat\Livewire\Chat\Group;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;
use Wirechat\Wirechat\Livewire\Concerns\HasPanel;
use Wirechat\Wirechat\Livewire\Concerns\ModalComponent;
use Wirechat\Wirechat\Livewire\Concerns\PicksCountries;
use Wirechat\Wirechat\Livewire\Concerns\ReauthorizesDialog;
use Wirechat\Wirechat\Livewire\Concerns\RefusesLockedChat;
use Wirechat\Wirechat\Models\Conversation;
use Wirechat\Wirechat\Panel;
use Wirechat\Wirechat\Services\CountryRestrictions;
use Wirechat\Wirechat\Support\Access;
use Wirechat\Wirechat\Support\Enums\ToastType;
use Wirechat\Wirechat\Support\WriteTransaction;
use Wirechat\Wirechat\View\Composers\ComponentViewData;

/** The countries an existing group is limited to. */
class Countries extends ModalComponent
{
    use HasPanel;
    use PicksCountries;
    use ReauthorizesDialog;
    use RefusesLockedChat;

    #[Locked]
    public Conversation $conversation;

    /** It takes the whole window, as the settings do. */
    #[\Override]
    public static function modalAttributes(): array
    {
        return ['settingsWindow' => true] + parent::modalAttributes();
    }

    public function mount(): void
    {
        abort_unless(auth()->check(), 401);
        $this->initializePanel($this->panel);
        $this->authorizeDialog();
        $this->allowedCountries = $this->conversation->group->allowedCountries();
    }

    public function save(): void
    {
        $user = auth()->user();
        abort_unless($user instanceof Model, 401);
        $this->resetValidation('allowedCountries');

        WriteTransaction::run($this->conversation, function () use ($user): void {
            $this->conversation->unsetRelation('group');
            $this->authorizeDialog();

            // Only the owner has to be in their own list. Refusing an admin's list
            // for leaving the owner out would tell them where the owner is.
            if ($this->isOwner($user)) {
                $problem = app(CountryRestrictions::class)->problemForAuthor($this->allowedCountries, $user);

                if ($problem !== null) {
                    throw ValidationException::withMessages(['allowedCountries' => $problem]);
                }
            }

            $this->conversation->group->restrictToCountries($this->allowedCountries);
        });

        $this->dispatch('wirechat-toast', type: ToastType::Success->value, message: __('wirechat::countries.saved'));
        $this->dispatch('refreshGroupInfo')->to(Info::class);
        $this->closeChatDrawer();
    }

    private function isOwner(Authenticatable $user): bool
    {
        return (bool) $this->conversation->participant($user)?->isOwner();
    }

    #[\Override]
    protected function authorizeDialog(): void
    {
        abort_unless($this->conversation->isGroup(), 403, __('wirechat::errors.groups_only'));
        self::authorizeDialogAccess($this->panel(), ['conversation' => $this->conversation]);
    }

    #[\Override]
    public static function authorizeDialogAccess(Panel $panel, array $arguments): void
    {
        abort_unless(app(CountryRestrictions::class)->enabled(), 404);
        abort_unless(Access::group(auth()->user(), 'manageCountries', $arguments['conversation']->group), 403, __('wirechat::errors.cannot_edit_permissions'));
        self::refuseLockedChat($arguments['conversation']);
    }

    public function render()
    {
        return view('wirechat::livewire.chat.group.countries');
    }

    /** @see ComponentViewData */
    protected function wirechatViewData(array $data): array
    {
        return $this->countryPickerData();
    }
}
