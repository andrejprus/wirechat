<?php

namespace App\Livewire\Account;

use Illuminate\View\View;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Wirechat\Wirechat\Livewire\Concerns\HasPanel;
use Wirechat\Wirechat\Queries\PresenceAudience;
use Wirechat\Wirechat\Services\Statuses;

/** The signed-in account in the top corner of the chat window: its photo and menu. */
class Menu extends Component
{
    use HasPanel;

    #[Locked]
    public bool $widget = false;

    public function isWidget(): bool
    {
        return $this->widget;
    }

    public function render(): View
    {
        $user = auth()->user();
        $hasStatuses = $user !== null && $this->panel()->hasStatuses();

        return view('app::account-menu', [
            'hasStatuses' => $hasStatuses,
            'ownStatus' => $hasStatuses ? app(Statuses::class)->forPeople($user, [$user])[PresenceAudience::key($user)] ?? null : null,
        ]);
    }
}
