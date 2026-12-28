<?php

namespace Wirechat\Wirechat\Livewire\Chat\Group;

use Livewire\Attributes\Locked;
use Wirechat\Wirechat\Livewire\Concerns\HasPanel;
use Wirechat\Wirechat\Livewire\Concerns\ModalComponent;
use Wirechat\Wirechat\Livewire\Concerns\ReauthorizesDialog;
use Wirechat\Wirechat\Livewire\Concerns\RefusesLockedChat;
use Wirechat\Wirechat\Livewire\Concerns\ValidatesGroupPassword;
use Wirechat\Wirechat\Models\Conversation;
use Wirechat\Wirechat\Panel;
use Wirechat\Wirechat\Support\Access;
use Wirechat\Wirechat\Support\Enums\ToastType;
use Wirechat\Wirechat\Support\WriteTransaction;
use Wirechat\Wirechat\View\Composers\ComponentViewData;

/** Set, change or remove the password of an existing group. */
class Password extends ModalComponent
{
    use HasPanel;
    use ReauthorizesDialog;
    use RefusesLockedChat;
    use ValidatesGroupPassword;

    #[Locked]
    public Conversation $conversation;

    public $password = '';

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

        $this->dispatch('wirechat-toast', type: ToastType::Success->value, message: __("wirechat::group_password.{$message}"));
        $this->dispatch('refreshGroupInfo')->to(Info::class);
        $this->closeChatDrawer();
    }

    #[\Override]
    protected function authorizeDialog(): void
    {
        abort_unless($this->conversation->isGroup(), 403, __('wirechat::errors.groups_only'));
        self::authorizeDialogAccess($this->panel(), ['conversation' => $this->conversation]);
    }

    /** Owners and admins only, as for the invite links the password guards. */
    #[\Override]
    public static function authorizeDialogAccess(Panel $panel, array $arguments): void
    {
        abort_unless($panel->hasGroupInvitations() && $panel->hasGroupPasswords(), 404);
        abort_unless(Access::group(auth()->user(), 'manageInvites', $arguments['conversation']->group), 403, __('wirechat::errors.cannot_edit_permissions'));
        self::refuseLockedChat($arguments['conversation']);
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
