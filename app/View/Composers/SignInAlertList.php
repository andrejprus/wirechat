<?php

declare(strict_types=1);

namespace App\View\Composers;

use App\Auth\SignInAlerts;
use App\Auth\TrustedDevices;
use App\Models\User;
use App\Moderation\ViewerZone;
use Illuminate\Support\Carbon;
use Illuminate\View\View;
use Wirechat\Wirechat\Facades\Wirechat;
use Wirechat\Wirechat\Services\DateFormats;

/** app::sign-in-alerts: the sign-ins from new devices the viewer has not answered for. */
class SignInAlertList
{
    public function __construct(private readonly SignInAlerts $alerts, private readonly TrustedDevices $devices) {}

    public function compose(View $view): void
    {
        $user = auth()->user();
        $data = ['signInAlerts' => [], 'moreAlerts' => 0, 'mayConfirm' => false, 'passwordDue' => false, 'alertPanel' => null];

        if ($user instanceof User && $user->hasVerifiedEmail() && $this->alerts->available()) {
            $current = $this->devices->current(request(), $user);
            $hidden = (array) session(SignInAlerts::HIDDEN, []);
            $pending = array_values(array_filter($this->alerts->pending($user, $current),
                static fn (array $alert): bool => ! in_array($alert['id'], $hidden, true)));
            $zone = $pending === [] ? null : ViewerZone::of($user);
            $passwordDue = $this->alerts->passwordDue($user);

            $data = [
                'signInAlerts' => array_map(static fn (array $alert): array => [
                    ...$alert,
                    'label' => $alert['label'] ?? __('account::devices.unknown'),
                    'time' => app(DateFormats::class)->for($user)->dateTime(Carbon::parse($alert['at'], config('app.timezone'))->setTimezone($zone), 'LL LT'),
                ], array_slice($pending, 0, 1)),
                // One card at a time, so that the chats stay in reach on a phone.
                'moreAlerts' => max(0, count($pending) + (int) $passwordDue - 1),
                'mayConfirm' => $pending !== [] && $this->alerts->mayConfirm($user, $current),
                'passwordDue' => $passwordDue && $pending === [],
                'alertPanel' => Wirechat::getDefaultPanel()->getId(),
            ];
        }

        $view->with($data);
    }
}
