<?php

namespace App\Http\Controllers\Auth;

use App\Admin\SessionRegistry;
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

use function Illuminate\Support\defer;

class TwoFactorController extends AuthController
{
    private const int FAILURES_A_DAY = 20;

    public function __construct(private readonly TwoFactor $twoFactor, private readonly Settings $settings) {}

    public function show(Request $request): View|RedirectResponse
    {
        abort_if($this->settings->get('security.two_factor', 'off') === 'off', 404);
        $user = $request->user();
        $enabled = $this->twoFactor->enabled($user);
        $passed = $request->session()->get('two_factor_passed') === $user->getKey();

        // A second step is only set up by the owner of a proven address.
        if (! $enabled && ! $user->hasVerifiedEmail()) {
            return redirect()->route('verification.notice');
        }

        // And the secret is shown only to who has just given the password here.
        $confirmed = $request->session()->get('two_factor_setup') === $user->getKey();
        $secret = $enabled || ! $confirmed ? null : $this->twoFactor->begin($user);

        return view('app::auth.two-factor', [
            'mode' => match (true) {
                $enabled => $passed ? 'on' : 'challenge',
                $confirmed => 'setup',
                default => 'password',
            },
            'secret' => $secret === null ? null : trim(chunk_split($secret, 4, ' ')),
            'address' => $secret === null ? null : $this->twoFactor->address($user, $secret),
            'codes' => $request->session()->get('recovery_codes'),
        ]);
    }

    public function store(Request $request, SignInLocks $locks, SessionRegistry $sessions): RedirectResponse
    {
        abort_if($this->settings->get('security.two_factor', 'off') === 'off', 404);
        $user = $request->user();
        $enabled = $this->twoFactor->enabled($user);
        abort_unless($enabled || $user->hasVerifiedEmail(), 403);

        if (! $enabled && $request->session()->get('two_factor_setup') !== $user->getKey()) {
            $this->confirmPassword($request, $locks);
            // A secret that waited before may have been seen by somebody else.
            $this->twoFactor->discardPending($user);
            $request->session()->put('two_factor_setup', $user->getKey());

            return redirect()->route('two-factor');
        }

        $code = (string) $request->validate(['code' => ['required', 'string', 'max:20']])['code'];
        $this->throttle('two-factor:'.$user->getKey(), 6);

        if (! $enabled) {
            $codes = $this->twoFactor->confirm($user, $code);
            $this->refuseUnless($codes !== null);
            $request->session()->forget('two_factor_setup');
            $this->admit($request, $sessions);
            defer(static fn () => SecurityNotice::send($user, $user->email, 'two_factor_enabled'))->always();

            return redirect()->route('two-factor')->with('recovery_codes', $codes);
        }

        // The limit a minute still allows thousands of guesses a day.
        $failures = TwoFactor::failuresKey($user);

        if (RateLimiter::tooManyAttempts($failures, self::FAILURES_A_DAY)) {
            $this->refuseLocked(RateLimiter::availableIn($failures));
        }

        if (! $this->twoFactor->accepts($user, $code)) {
            // Told once, when the last attempt of the day is used up.
            if (RateLimiter::hit($failures, 86400) === self::FAILURES_A_DAY) {
                SecurityNotice::send($user, $user->email, 'two_factor_attempts');
            }

            $this->refuseUnless(false);
        }

        $this->admit($request, $sessions);

        return redirect()->intended($this->chats());
    }

    /** Turning it off asks for the password, and needs a session that passed the code. */
    public function destroy(Request $request, SignInLocks $locks): RedirectResponse
    {
        $user = $request->user();
        abort_unless($request->session()->get('two_factor_passed') === $user->getKey(), 403);
        $this->confirmPassword($request, $locks);
        $this->twoFactor->disable($user);
        defer(static fn () => SecurityNotice::send($user, $user->email, 'two_factor_disabled'))->always();

        return redirect()->route('two-factor');
    }

    /** The password given again, counted and locked like a sign-in. */
    private function confirmPassword(Request $request, SignInLocks $locks): void
    {
        $user = $request->user();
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
    }

    /** A new session id, so that whoever knew the old one is not let in with it. */
    private function admit(Request $request, SessionRegistry $sessions): void
    {
        $previous = $request->session()->getId();
        $request->session()->regenerate(true);
        $sessions->moved($previous);
        $request->session()->put('two_factor_passed', $request->user()->getKey());
    }

    private function refuseUnless(bool $accepted): void
    {
        if (! $accepted) {
            throw ValidationException::withMessages(['code' => __('account::settings.two_factor.wrong_code')]);
        }
    }
}
