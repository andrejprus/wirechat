<?php

declare(strict_types=1);

namespace App\Livewire\Account;

use App\Auth\SignInAlertsChanged;
use Illuminate\View\View;
use Livewire\Component;
use Wirechat\Wirechat\Facades\Wirechat;
use Wirechat\Wirechat\Livewire\Concerns\ReceivesLiveUpdates;
use Wirechat\Wirechat\Panel;

/**
 * The alerts about new sign-ins on an open page. Not bound to a panel by HasPanel: the layout
 * also shows it where there is nobody to alert, and that must not end the page.
 * What is shown is decided again on every render, by the composer of the view.
 */
class SignInAlertCards extends Component
{
    use ReceivesLiveUpdates {
        liveUpdatesConfig as participantUpdatesConfig;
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
}
