<?php

declare(strict_types=1);

namespace App\Livewire\Account;

use App\Auth\SignInAlerts;
use App\Auth\SignInAlertsChanged;
use App\Auth\TrustedDevices;
use App\Models\User;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\View\View;
use Livewire\Component;
use Wirechat\Wirechat\Facades\Wirechat;
use Wirechat\Wirechat\Livewire\Concerns\ReceivesLiveUpdates;
use Wirechat\Wirechat\Livewire\Concerns\SendsToasts;
use Wirechat\Wirechat\Panel;
use Wirechat\Wirechat\Support\BrowserId;
use Wirechat\Wirechat\Support\Enums\ToastType;

/**
 * The alerts about new sign-ins on an open page, and the owner's answers to them. Not bound
 * to a panel by HasPanel: the layout also shows it where there is nobody to alert, and that
 * must not end the page.
 * What is shown is decided again on every render, by the composer of the view.
 */
class SignInAlertCards extends Component
{
    use ReceivesLiveUpdates {
        liveUpdatesConfig as participantUpdatesConfig;
    }
    use SendsToasts;

    public function confirm(mixed $alert): void
    {
        if (($user = $this->answeringAccount()) === null) {
            return;
        }

        app(SignInAlerts::class)->confirm($user, $this->alertId($alert), app(TrustedDevices::class)->current(request(), $user));
        $this->notifyDone(__('wirechat::toasts.saved'));
    }

    public function reject(mixed $alert): void
    {
        if (($user = $this->answeringAccount()) === null) {
            return;
        }

        app(SignInAlerts::class)->reject($user, $this->alertId($alert), app(TrustedDevices::class)->current(request(), $user));
        $this->notifyDone(__('wirechat::toasts.saved'));
    }

    /**
     * Puts one alert aside in this session only. It stays unanswered, so the other
     * devices of the account still see it.
     */
    public function hide(mixed $alert): void
    {
        if ($this->answeringAccount() !== null) {
            session()->push(SignInAlerts::HIDDEN, $this->alertId($alert));
        }
    }

    /** Closes the reminder to change the password. */
    public function close(): void
    {
        if (($user = $this->answeringAccount()) !== null) {
            app(SignInAlerts::class)->closeRejected($user);
        }
    }

    protected function panel(): Panel
    {
        return Wirechat::getDefaultPanel() ?? abort(404);
    }

    /** @return array{participant: list<string>} */
    protected function liveScopes(): array
    {
        return ['participant' => ['sign-ins']];
    }

    /**
     * @return array{channels: list<array{name: string, event: string}>, scopes: list<string>, conversation: ?string, throttle: int, holdWhileTyping: bool, reconnect: bool}|null
     */
    protected function liveUpdatesConfig(): ?array
    {
        $config = $this->participantUpdatesConfig();

        if ($config !== null) {
            $config['channels'] = array_map(
                static fn (array $channel): array => ['name' => $channel['name'], 'event' => '.'.SignInAlertsChanged::class],
                $config['channels'],
            );
        }

        return $config;
    }

    public function render(): View
    {
        return view('app::sign-in-alerts-live');
    }

    /**
     * The account an answer is taken from, or null after 30 answers in a minute. A Livewire
     * update repeats neither the address check nor the rate limit of a route, so each action
     * asks here first.
     */
    private function answeringAccount(): ?User
    {
        $user = auth()->user();
        abort_unless($user instanceof User, $user === null ? 401 : 404);
        abort_unless($user->hasVerifiedEmail(), 403);

        if (! RateLimiter::attempt('sign-in-alerts:'.$user->getKey(), 30, static fn (): bool => true)) {
            $this->dispatch('wirechat-toast', type: ToastType::Warning->value, message: __('wirechat::chat.messages.rate_limit'));

            return null;
        }

        abort_unless(app(SignInAlerts::class)->available(), 404);

        return $user;
    }

    private function alertId(mixed $alert): int
    {
        return BrowserId::parse($alert) ?? abort(404);
    }
}
