<?php

namespace Wirechat\Wirechat\Livewire\Chat\Group;

use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;
use Wirechat\Wirechat\Livewire\Concerns\HasPanel;
use Wirechat\Wirechat\Livewire\Concerns\ModalComponent;
use Wirechat\Wirechat\Livewire\Concerns\OpensGroupSettingsDialog;
use Wirechat\Wirechat\Livewire\Concerns\ReauthorizesDialog;
use Wirechat\Wirechat\Livewire\Concerns\RefusesLockedChat;
use Wirechat\Wirechat\Livewire\Concerns\SendsToasts;
use Wirechat\Wirechat\Models\Conversation;
use Wirechat\Wirechat\Panel;
use Wirechat\Wirechat\Services\AgeRestrictions;
use Wirechat\Wirechat\Support\WriteTransaction;
use Wirechat\Wirechat\View\Composers\ComponentViewData;

/** The minimum age of an existing group. */
class AgeLimit extends ModalComponent
{
    use HasPanel;
    use OpensGroupSettingsDialog;
    use ReauthorizesDialog;
    use RefusesLockedChat;
    use SendsToasts;

    #[Locked]
    public Conversation $conversation;

    /** The value of the age select; empty means no limit. */
    public $minimumAge = '';

    public function mount(): void
    {
        $this->openSettingsDialog();
        $this->minimumAge = (string) $this->conversation->group->minimumAge();
    }

    public function save(): void
    {
        $user = auth()->user();
        abort_unless($user !== null, 401);
        $this->resetValidation('minimumAge');

        $age = app(AgeRestrictions::class)->choice($this->minimumAge);

        WriteTransaction::run($this->conversation, function () use ($user, $age): void {
            $this->conversation->unsetRelation('group');
            $this->authorizeDialog();

            if (($problem = app(AgeRestrictions::class)->problemForAuthor($age, $user)) !== null) {
                throw ValidationException::withMessages(['minimumAge' => $problem]);
            }

            $this->conversation->group->restrictToAge($age);
        });

        $this->announceSettingChange(__('wirechat::age.saved'));
    }

    #[\Override]
    public static function authorizeDialogAccess(Panel $panel, array $arguments): void
    {
        abort_unless(app(AgeRestrictions::class)->enabled(), 404);
        self::requireGroupAbility($arguments['conversation'], 'manageAgeLimit', __('wirechat::errors.cannot_edit_permissions'));
    }

    public function render()
    {
        return view('wirechat::livewire.chat.group.age-limit');
    }

    /** @see ComponentViewData */
    protected function wirechatViewData(array $data): array
    {
        return ['ages' => AgeRestrictions::AGES];
    }
}
