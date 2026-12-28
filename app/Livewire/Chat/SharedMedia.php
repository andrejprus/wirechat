<?php

namespace Wirechat\Wirechat\Livewire\Chat;

use Livewire\Attributes\Locked;
use Wirechat\Wirechat\Livewire\Attributes\FlatInput;
use Wirechat\Wirechat\Livewire\Concerns\HasPanel;
use Wirechat\Wirechat\Livewire\Concerns\ModalComponent;
use Wirechat\Wirechat\Livewire\Concerns\ReauthorizesDialog;
use Wirechat\Wirechat\Livewire\Concerns\Widget;
use Wirechat\Wirechat\Models\Conversation;
use Wirechat\Wirechat\Panel;
use Wirechat\Wirechat\Services\ChatLocks;
use Wirechat\Wirechat\Support\Access;
use Wirechat\Wirechat\Support\SharedMedia as Kinds;

/**
 * Everything shared in a chat, one tab per kind. The lists come from the search
 * endpoint of the panel, which checks access on every page.
 */
class SharedMedia extends ModalComponent
{
    use HasPanel;
    use ReauthorizesDialog;
    use Widget;

    #[Locked]
    public Conversation $conversation;

    /** The tab to open first. Only chooses what is shown. */
    #[FlatInput]
    public ?string $tab = null;

    /** Back discards the window: it is opened again on the tab asked for then, with fresh lists. */
    #[\Override]
    public static function modalAttributes(): array
    {
        return ['settingsWindow' => true, 'destroyOnClose' => true] + parent::modalAttributes();
    }

    #[\Override]
    public static function authorizeDialogAccess(Panel $panel, array $arguments): void
    {
        abort_unless($panel->hasMessageSearch(), 404);
    }

    public function placeholder()
    {
        return <<<'HTML'
        <div>
            <x-wirechat::skeleton shape="panel" :count="6" />
        </div>
        HTML;
    }

    public function mount()
    {
        $this->initializePanel($this->panel);

        abort_if(empty($this->conversation), 404);
        abort_unless(auth()->check(), 401);
        $this->authorizeDialog();

        if (! in_array($this->tab, Kinds::KINDS, true)) {
            $this->tab = Kinds::KINDS[0];
        }
    }

    public function render()
    {
        return view('wirechat::livewire.chat.shared-media');
    }

    #[\Override]
    protected function authorizeDialog(): void
    {
        abort_unless($this->panel()->hasMessageSearch(), 404);
        abort_unless(Access::conversation(auth()->user(), 'viewChat', $this->conversation), 403, __('wirechat::errors.resource_forbidden'));
        abort_if(app(ChatLocks::class)->isClosed($this->conversation->getKey(), auth()->user()), 403, __('wirechat::chat_lock.is_locked'));
    }
}
