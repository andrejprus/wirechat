<?php

namespace Wirechat\Wirechat\Livewire\Concerns;

use Wirechat\Wirechat\Livewire\Chat\Group\Info;

/**
 * A settings window of one group, opened from its info drawer. The dialog keeps the
 * group in `$conversation` and says in authorizeDialogAccess() who may use it.
 */
trait OpensGroupSettingsDialog
{
    /** It takes the whole window, as the settings do. */
    #[\Override]
    public static function modalAttributes(): array
    {
        return ['settingsWindow' => true] + parent::modalAttributes();
    }

    protected function authorizeDialog(): void
    {
        abort_unless($this->conversation->isGroup(), 403, __('wirechat::errors.groups_only'));
        self::authorizeDialogAccess($this->panel(), ['conversation' => $this->conversation]);
    }

    private function openSettingsDialog(): void
    {
        abort_unless(auth()->check(), 401);
        $this->initializePanel($this->panel);
        $this->authorizeDialog();
    }

    /** Says that the change is written and has the info drawer show it. */
    private function announceSettingChange(string $message, bool $close = true): void
    {
        $this->notifyDone($message);
        $this->dispatch('refreshGroupInfo')->to(Info::class);

        if ($close) {
            $this->closeChatDrawer();
        }
    }
}
