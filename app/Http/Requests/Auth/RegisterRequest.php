<?php

namespace App\Http\Requests\Auth;

use App\Admin\PasswordRules;
use App\Auth\AccountName;
use App\Models\User;
use App\Services\Admin\Settings;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use Wirechat\Wirechat\Facades\Wirechat;
use Wirechat\Wirechat\Models\Group;

class RegisterRequest extends AuthRequest
{
    /** How often a day one address may be told that an account exists already. */
    private const int TAKEN_PER_DAY = 10;

    /**
     * Throttles before validation, so invalid posts count too.
     */
    #[\Override]
    protected function prepareForValidation(): void
    {
        $this->throttle('auth-register:'.$this->ip(), 5);
        // Slow trying adds up over a day.
        $this->throttle('auth-register-day:'.$this->ip(), 50, 86400);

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

        $refusal = match (true) {
            $mode === 'closed' || ($mode === 'invite' && ! $this->invited()) => 'closed',
            // Kept for the placeholders of removed accounts.
            $domain === 'deleted.invalid' || ($domain !== '' && in_array($domain, $blocked, true)) => 'domain',
            $domain !== '' && $allowed !== [] && ! in_array($domain, $allowed, true) => 'domain',
            $limit > 0 && RateLimiter::tooManyAttempts('registered:'.$this->ip(), $limit) => 'limit',
            RateLimiter::tooManyAttempts('register-taken:'.$this->ip(), self::TAKEN_PER_DAY) => 'limit',
            default => null,
        };

        if ($refusal !== null) {
            throw ValidationException::withMessages(['email' => __('account::settings.registration_refused.'.$refusal)]);
        }
    }

    #[\Override]
    protected function failedValidation(Validator $validator): void
    {
        if (isset($validator->failed()['email']['Unique'])) {
            RateLimiter::hit('register-taken:'.$this->ip(), 86400);
        }

        parent::failedValidation($validator);
    }

    /** An invitation that was accepted on its page waits in the session until sign-up. */
    private function invited(): bool
    {
        $token = $this->session()->get('wirechat_pending_invite_token');
        $panel = $this->session()->get('wirechat_pending_invite_panel');

        if (! is_string($token) || ! is_string($panel) || ! Wirechat::getPanel($panel)?->hasGroupInvitations()) {
            return false;
        }

        $invite = Wirechat::inviteModelClass()::query()->forPanel($panel)->where('token', $token)->with('inviteable')->first();

        return $invite !== null && $invite->isActive() && $invite->inviteable instanceof Group;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255', new AccountName],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:'.User::class],
            'password' => PasswordRules::rules(),
        ];
    }
}
