<?php

namespace Wirechat\Wirechat\Livewire\Chats\Settings;

use Wirechat\Wirechat\Livewire\Concerns\HasPanel;
use Wirechat\Wirechat\Livewire\Concerns\ModalComponent;
use Wirechat\Wirechat\Livewire\Concerns\ReauthorizesDialog;
use Wirechat\Wirechat\Livewire\Concerns\Widget;
use Wirechat\Wirechat\Panel;

abstract class SettingsPage extends ModalComponent
{
    use HasPanel;
    use ReauthorizesDialog;
    use Widget;

    public function mount(): void
    {
        abort_unless(auth()->check(), 401);

        $this->initializePanel($this->panel);

        $this->authorizeDialog();
    }

    // Hosts may read account data immediately after calling parent::hydrate().
    public function hydrate()
    {
        $this->hydrateReauthorizesDialog();
    }

    protected function authorizeDialog(): void
    {
        self::authorizeDialogAccess($this->panel(), []);
    }

    #[\Override]
    public static function authorizeDialogAccess(Panel $panel, array $arguments): void
    {
        abort_unless($panel->hasSettings(), 404);
    }

    #[\Override]
    public static function modalAttributes(): array
    {
        return [
            'settingsWindow' => true,
            'closeOnEscape' => true,
            'closeOnEscapeIsForceful' => false,
            'destroyOnClose' => true,
            'closeOnClickAway' => true,
        ];
    }
}
