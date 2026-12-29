<?php

namespace Wirechat\Wirechat\Livewire\Chat\Group;

use Livewire\Attributes\Locked;
use Wirechat\Wirechat\Livewire\Concerns\HasPanel;
use Wirechat\Wirechat\Livewire\Concerns\ModalComponent;
use Wirechat\Wirechat\Livewire\Concerns\OpensGroupSettingsDialog;
use Wirechat\Wirechat\Livewire\Concerns\ReauthorizesDialog;
use Wirechat\Wirechat\Livewire\Concerns\RefusesLockedChat;
use Wirechat\Wirechat\Livewire\Concerns\SendsToasts;
use Wirechat\Wirechat\Livewire\Concerns\ValidatesGroupPassword;
use Wirechat\Wirechat\Models\Conversation;
use Wirechat\Wirechat\Panel;
use Wirechat\Wirechat\Support\WriteTransaction;
use Wirechat\Wirechat\View\Composers\ComponentViewData;

/** Set, change or remove the password of an existing group. */
class Password extends ModalComponent
{
    use HasPanel;
    use OpensGroupSettingsDialog;
    use ReauthorizesDialog;
    use RefusesLockedChat;
    use SendsToasts;
    use ValidatesGroupPassword;

    #[Locked]
    public Conversation $conversation;

    public $password = '';

    public function mount(): void
    {
        $this->openSettingsDialog();
    }

    public function save(): void
    {
        $password = $this->password;
        $this->password = '';
        $this->resetValidation('password');

        if (($problem = $this->groupPasswordProblem($password)) !== null) {
            $this->addError('password', $problem);

            return;
        }

        $this->store($password, 'saved');
    }

    public function remove(): void
    {
        $this->password = '';
        $this->store(null, 'removed');
    }

    private function store(#[\SensitiveParameter] ?string $password, string $message): void
    {
        WriteTransaction::run($this->conversation, function () use ($password): void {
            $this->conversation->unsetRelation('group');
            $this->authorizeDialog();
            $this->conversation->group->setPassword($password);
        });

        $this->announceSettingChange(__("wirechat::group_password.{$message}"));
    }

    /** Owners and admins only, as for the invite links the password guards. */
    #[\Override]
    public static function authorizeDialogAccess(Panel $panel, array $arguments): void
    {
        abort_unless($panel->hasGroupInvitations() && $panel->hasGroupPasswords(), 404);
        self::requireGroupAbility($arguments['conversation'], 'manageInvites', __('wirechat::errors.cannot_edit_permissions'));
    }

    public function render()
    {
        return view('wirechat::livewire.chat.group.password');
    }

    /** @see ComponentViewData */
    protected function wirechatViewData(array $data): array
    {
        return ['hasPassword' => (bool) $this->conversation->group?->hasPassword()];
    }
}
