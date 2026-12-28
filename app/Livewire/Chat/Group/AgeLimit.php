<?php

namespace Wirechat\Wirechat\Livewire\Chat\Group;

use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;
use Wirechat\Wirechat\Livewire\Concerns\HasPanel;
use Wirechat\Wirechat\Livewire\Concerns\ModalComponent;
use Wirechat\Wirechat\Livewire\Concerns\ReauthorizesDialog;
use Wirechat\Wirechat\Livewire\Concerns\RefusesLockedChat;
use Wirechat\Wirechat\Models\Conversation;
use Wirechat\Wirechat\Panel;
use Wirechat\Wirechat\Services\AgeRestrictions;
use Wirechat\Wirechat\Support\Access;
use Wirechat\Wirechat\Support\Enums\ToastType;
use Wirechat\Wirechat\Support\WriteTransaction;
use Wirechat\Wirechat\View\Composers\ComponentViewData;

/** The minimum age of an existing group. */
class AgeLimit extends ModalComponent
{
    use HasPanel;
    use ReauthorizesDialog;
    use RefusesLockedChat;

    #[Locked]
    public Conversation $conversation;

    /** The value of the age select; empty means no limit. */
    public $minimumAge = '';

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
        $this->minimumAge = (string) $this->conversation->group->minimumAge();
    }

    public function save(): void
    {
        $user = auth()->user();
        abort_unless($user !== null, 401);
        $this->resetValidation('minimumAge');

        $age = $this->minimumAge === '' || $this->minimumAge === null ? null : $this->minimumAge;
        abort_unless($age === null || (is_numeric($age) && in_array((int) $age, AgeRestrictions::AGES, true)), 422);
        $age = $age === null ? null : (int) $age;

        WriteTransaction::run($this->conversation, function () use ($user, $age): void {
            $this->conversation->unsetRelation('group');
            $this->authorizeDialog();

            if (($problem = app(AgeRestrictions::class)->problemForAuthor($age, $user)) !== null) {
                throw ValidationException::withMessages(['minimumAge' => $problem]);
            }

            $this->conversation->group->restrictToAge($age);
        });

        $this->dispatch('wirechat-toast', type: ToastType::Success->value, message: __('wirechat::age.saved'));
        $this->dispatch('refreshGroupInfo')->to(Info::class);
        $this->closeChatDrawer();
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
        abort_unless(app(AgeRestrictions::class)->enabled(), 404);
        abort_unless(Access::group(auth()->user(), 'manageAgeLimit', $arguments['conversation']->group), 403, __('wirechat::errors.cannot_edit_permissions'));
        self::refuseLockedChat($arguments['conversation']);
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
