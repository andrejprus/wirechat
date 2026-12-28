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
use Wirechat\Wirechat\Services\GroupRules;
use Wirechat\Wirechat\Support\Access;
use Wirechat\Wirechat\Support\Enums\ToastType;
use Wirechat\Wirechat\Support\WriteTransaction;
use Wirechat\Wirechat\View\Composers\ComponentViewData;

/** A group's rules beside the chat: members read them, admins also write them. */
class Rules extends ModalComponent
{
    use HasPanel;
    use ReauthorizesDialog;
    use RefusesLockedChat;

    #[Locked]
    public Conversation $conversation;

    /** Not `$rules`, which Livewire reads as validation rules. */
    public mixed $text = '';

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

        if ($this->canManage()) {
            $this->text = (string) $this->conversation->group->rules;
        }
    }

    public function save(): void
    {
        $this->resetValidation('text');

        if (! is_string($this->text)) {
            $this->text = '';
        }

        $rules = app(GroupRules::class)->normalize($this->text);

        if (mb_strlen((string) $rules) > GroupRules::MAX_LENGTH) {
            throw ValidationException::withMessages(['text' => __('wirechat::validation.max.string', ['attribute' => __('wirechat::group_rules.title'), 'max' => GroupRules::MAX_LENGTH])]);
        }

        WriteTransaction::run($this->conversation, function () use ($rules): void {
            $this->conversation->unsetRelation('group');
            $this->authorizeDialog();
            abort_unless($this->canManage(), 403, __('wirechat::errors.cannot_edit_permissions'));
            $this->conversation->group->setRules($rules);
        });

        $this->text = (string) $rules;
        $this->dispatch('wirechat-toast', type: ToastType::Success->value, message: __('wirechat::group_rules.saved'));
        $this->dispatch('refreshGroupInfo')->to(Info::class);
    }

    private function canManage(): bool
    {
        return Access::group(auth()->user(), 'manageRules', $this->conversation->group);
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
        abort_unless($panel->hasGroupRules(), 404);
        abort_unless(app(GroupRules::class)->canRead(auth()->user(), $arguments['conversation']->group), 403);
        self::refuseLockedChat($arguments['conversation']);
    }

    public function render()
    {
        return view('wirechat::livewire.chat.group.rules');
    }

    /** @see ComponentViewData */
    protected function wirechatViewData(array $data): array
    {
        $group = $this->conversation->group;

        return [
            'canManage' => $this->canManage(),
            'segments' => app(GroupRules::class)->segments($group->rules),
            'pageUrl' => $this->panel()->groupRulesRouteIfRegistered($this->conversation->getKey()),
            'maxLength' => GroupRules::MAX_LENGTH,
        ];
    }
}
