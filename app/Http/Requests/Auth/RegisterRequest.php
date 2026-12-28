<?php

namespace App\Http\Requests\Auth;

use App\Admin\PasswordRules;
use App\Models\User;
use App\Services\Admin\Settings;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;

class RegisterRequest extends AuthRequest
{
    /**
     * Throttles before validation, so invalid posts count too.
     */
    #[\Override]
    protected function prepareForValidation(): void
    {
        $this->throttle('auth-register:'.$this->ip(), 5);

        parent::prepareForValidation();

        $this->refuseBySettings();
    }

    /** Closed or invitation-only registration, address domains and the daily number per address. */
    private function refuseBySettings(): void
    {
        $settings = app(Settings::class);
        $domain = mb_strtolower(substr((string) strrchr((string) $this->input('email'), '@'), 1));
        $list = static fn (string $key): array => array_map(mb_strtolower(...), (array) $settings->get($key, []));
        $blocked = $list('registration.blocked_domains');
        $allowed = $list('registration.allowed_domains');
        $mode = $settings->get('registration.mode', 'open');
        $limit = (int) $settings->get('limits.registrations_per_ip_per_day', 0);

        // An invitation link that was opened waits in the session until sign-up.
        $invited = str_contains((string) $this->session()->get('url.intended'), '/invites/');

        $refusal = match (true) {
            $mode === 'closed' || ($mode === 'invite' && ! $invited) => 'closed',
            $domain !== '' && in_array($domain, $blocked, true) => 'domain',
            $domain !== '' && $allowed !== [] && ! in_array($domain, $allowed, true) => 'domain',
            $limit > 0 && RateLimiter::tooManyAttempts('registered:'.$this->ip(), $limit) => 'limit',
            default => null,
        };

        if ($refusal !== null) {
            throw ValidationException::withMessages(['email' => __('account::settings.registration_refused.'.$refusal)]);
        }
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:'.User::class],
            'password' => PasswordRules::rules(),
        ];
    }
}
