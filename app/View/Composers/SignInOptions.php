<?php

declare(strict_types=1);

namespace App\View\Composers;

use App\Services\Admin\Settings;
use Illuminate\View\View;

/** What the sign-in and sign-up forms offer under the current settings. */
class SignInOptions
{
    public function __construct(private readonly Settings $settings) {}

    public function compose(View $view): void
    {
        $view->with([
            'canRemember' => (bool) $this->settings->get('login.remember', true),
            'registrationClosed' => $this->settings->get('registration.mode', 'open') === 'closed',
        ]);
    }
}
