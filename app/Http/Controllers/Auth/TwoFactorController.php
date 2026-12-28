<?php

namespace App\Http\Controllers\Auth;

use App\Admin\TwoFactor;
use App\Auth\SignInLocks;
use App\Moderation\SecurityNotice;
use App\Services\Admin\Settings;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class TwoFactorController extends AuthController
{
    private const int FAILURES_A_DAY = 20;

    public function __construct(private readonly TwoFactor $twoFactor, private readonly Settings $settings) {}

    public function show(Request $request): View
    {
        abort_if($this->settings->get('security.two_factor', 'off') === 'off', 404);
        $user = $request->user();
        $enabled = $this->twoFactor->enabled($user);
        $passed = $request->session()->get('two_factor_passed') === $user->getKey();
        $secret = $enabled ? null : $this->twoFactor->begin($user);

        return view('app::auth.two-factor', [
            'mode' => ! $enabled ? 'setup' : ($passed ? 'on' : 'challenge'),
            'secret' => $secret === null ? null : trim(chunk_split($secret, 4, ' ')),
            'address' => $secret === null ? null : $this->twoFactor->address($user, $secret),
            'codes' => $request->session()->get('recovery_codes'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        abort_if($this->settings->get('security.two_factor', 'off') === 'off', 404);
        $user = $request->user();
        $code = (string) $request->validate(['code' => ['required', 'string', 'max:20']])['code'];
        $this->throttle('two-factor:'.$user->getKey(), 6);

        if (! $this->twoFactor->enabled($user)) {
            $codes = $this->twoFactor->confirm($user, $code);
            $this->refuseUnless($codes !== null);
            $request->session()->put('two_factor_passed', $user->getKey());

            return redirect()->route('two-factor')->with('recovery_codes', $codes);
        }

        // The limit a minute still allows thousands of guesses a day.
        $failures = TwoFactor::failuresKey($user);

        if (RateLimiter::tooManyAttempts($failures, self::FAILURES_A_DAY)) {
            throw ValidationException::withMessages([
                'throttle' => __('app::auth.errors.throttle', ['seconds' => RateLimiter::availableIn($failures)]),
            ]);
        }

        if (! $this->twoFactor->accepts($user, $code)) {
            // Told once, when the last attempt of the day is used up.
            if (RateLimiter::hit($failures, 86400) === self::FAILURES_A_DAY) {
                SecurityNotice::send($user, $user->email, 'two_factor_attempts');
            }

            $this->refuseUnless(false);
        }

        $request->session()->put('two_factor_passed', $user->getKey());

        return redirect()->intended($this->chats());
    }

    /** Turning it off asks for the password, and needs a session that passed the code. */
    public function destroy(Request $request, SignInLocks $locks): RedirectResponse
    {
        $user = $request->user();
        abort_unless($request->session()->get('two_factor_passed') === $user->getKey(), 403);
        $password = (string) $request->validate(['password' => ['required', 'string']])['password'];
        $attempt = $locks->confirmation($user, $request);

        if ($attempt->wait > 0) {
            $this->refuseLocked($attempt->wait);
        }

        if (! Hash::check($password, $user->password)) {
            if (($wait = $locks->failed($attempt)) > 0) {
                $this->refuseLocked($wait);
            }

            throw ValidationException::withMessages(['password' => __('account::settings.two_factor.wrong_password')]);
        }

        $locks->succeeded($attempt);
        $this->twoFactor->disable($user);

        return redirect()->route('two-factor');
    }

    private function refuseUnless(bool $accepted): void
    {
        if (! $accepted) {
            throw ValidationException::withMessages(['code' => __('account::settings.two_factor.wrong_code')]);
        }
    }
}
