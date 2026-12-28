<?php

declare(strict_types=1);

namespace App\Livewire\Account;

use App\Models\User;
use App\Services\Account\Occasions;
use Illuminate\View\View;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Wirechat\Wirechat\Livewire\Concerns\SendsToasts;

/** The switches of the reminders, on the two settings screens they belong to. */
class OccasionSwitches extends Component
{
    use SendsToasts;

    /** Which screen: "privacy" or "notifications". */
    #[Locked]
    public string $screen = 'privacy';

    public function toggle(mixed $setting): void
    {
        abort_unless(is_string($setting) && in_array($setting, $this->offered(), true), 422);

        $occasions = app(Occasions::class);
        $occasions->set($this->account(), $setting, ! $occasions->settings($this->account())[$setting]);
        $this->dispatch('wc-occasions-changed');
        $this->notifyDone(__('wirechat::toasts.saved'));
    }

    public function render(): View
    {
        $stored = Occasions::available() ? app(Occasions::class)->settings($this->account()) : [];

        return view('app::occasion-switches', ['switches' => array_intersect_key($stored, array_flip($this->offered()))]);
    }

    /** @return list<string> */
    private function offered(): array
    {
        return $this->screen === 'privacy' ? ['show_birthday'] : ['birthday_reminders', 'anniversary_reminders'];
    }

    private function account(): User
    {
        $account = auth()->user();
        abort_unless($account instanceof User, 401);

        return $account;
    }
}
