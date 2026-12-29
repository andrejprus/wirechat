<?php

namespace Wirechat\Wirechat\Livewire\Chat\Group;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;
use Wirechat\Wirechat\Livewire\Concerns\HasPanel;
use Wirechat\Wirechat\Livewire\Concerns\ModalComponent;
use Wirechat\Wirechat\Livewire\Concerns\OpensGroupSettingsDialog;
use Wirechat\Wirechat\Livewire\Concerns\PicksCountries;
use Wirechat\Wirechat\Livewire\Concerns\ReauthorizesDialog;
use Wirechat\Wirechat\Livewire\Concerns\RefusesLockedChat;
use Wirechat\Wirechat\Livewire\Concerns\SendsToasts;
use Wirechat\Wirechat\Models\Conversation;
use Wirechat\Wirechat\Panel;
use Wirechat\Wirechat\Services\CountryRestrictions;
use Wirechat\Wirechat\Support\WriteTransaction;
use Wirechat\Wirechat\View\Composers\ComponentViewData;

/** The countries an existing group is limited to. */
class Countries extends ModalComponent
{
    use HasPanel;
    use OpensGroupSettingsDialog;
    use PicksCountries;
    use ReauthorizesDialog;
    use RefusesLockedChat;
    use SendsToasts;

    #[Locked]
    public Conversation $conversation;

    public function mount(): void
    {
        $this->openSettingsDialog();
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

        $this->announceSettingChange(__('wirechat::countries.saved'));
    }

    private function isOwner(Authenticatable $user): bool
    {
        return (bool) $this->conversation->participant($user)?->isOwner();
    }

    #[\Override]
    public static function authorizeDialogAccess(Panel $panel, array $arguments): void
    {
        abort_unless(app(CountryRestrictions::class)->enabled(), 404);
        self::requireGroupAbility($arguments['conversation'], 'manageCountries', __('wirechat::errors.cannot_edit_permissions'));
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
