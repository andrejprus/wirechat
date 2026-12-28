<?php

declare(strict_types=1);

namespace App\Livewire\Account;

use App\Models\User;
use App\Services\Account\Discovery;
use Illuminate\View\View;
use Livewire\Component;
use Wirechat\Wirechat\Livewire\Concerns\SendsToasts;

/** "Don't let others find me by my ..." on the privacy settings. */
class DiscoverySwitches extends Component
{
    use SendsToasts;

    public function toggle(mixed $setting): void
    {
        abort_unless(is_string($setting) && in_array($setting, Discovery::SETTINGS, true) && Discovery::available(), 422);

        $discovery = app(Discovery::class);
        $discovery->set($this->account(), $setting, ! $discovery->settings($this->account())[$setting]);
        $this->notifyDone(__('wirechat::toasts.saved'));
    }

    public function render(): View
    {
        return view('app::discovery-switches', [
            'switches' => Discovery::available() ? app(Discovery::class)->settings($this->account()) : [],
        ]);
    }

    private function account(): User
    {
        $account = auth()->user();
        abort_unless($account instanceof User, 401);

        return $account;
    }
}
