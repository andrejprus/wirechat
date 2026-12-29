<?php

namespace App\Http\Middleware;

use App\Admin\TwoFactor;
use App\Admin\TwoFactorPolicy;
use App\Models\User;
use App\Services\Admin\Settings;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Symfony\Component\HttpFoundation\Response;

/** Maintenance mode, the sign-in settings and the closing of idle sessions. */
class EnforceSiteSettings
{
    public function __construct(private readonly Settings $settings) {}

    public function handle(Request $request, Closure $next): Response
    {
        $user = Auth::guard('web')->user();
        $staff = $user instanceof User && $user->isStaff();

        // Staff keep working, and everybody can still sign in and out.
        if (! $staff && $this->settings->get('interface.maintenance', false) && ! $request->is('login', 'logout', 'locale*')) {
            $text = trim((string) $this->settings->get('interface.maintenance_text', ''));

            return response()->view('app::maintenance', ['text' => $text !== '' ? $text : __('account::settings.maintenance')], 503);
        }

        if ($request->is('login') && $request->isMethod('POST')) {
            $limit = (int) $this->settings->get('login.attempts_per_minute', 0);

            if ($limit > 0) {
                abort_unless(RateLimiter::attempt('login-limit:'.$request->ip(), $limit, static fn () => true), 429);
            }

            if (! $this->settings->get('login.remember', true)) {
                $request->request->remove('remember');
            }
        }

        $idle = (int) $this->settings->get('security.idle_minutes', 0);

        // Only staff: they are the ones the setting protects.
        if ($idle > 0 && $staff && $request->hasSession()) {
            $seen = (int) $request->session()->get('seen_at', 0);

            // A session begun by the remember cookie carries a time long past (AuthServiceProvider).
            if ($seen > 0 && now()->timestamp - $seen > $idle * 60) {
                Auth::guard('web')->logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();

                return redirect()->route('login');
            }

            // A tab left open reports presence by itself: that is nobody at work.
            if ($seen === 0 || ! $request->is('wirechat/presence/*')) {
                $request->session()->put('seen_at', now()->timestamp);
            }
        }

        if ($user instanceof User && ($challenge = $this->secondFactor($request, $user)) !== null) {
            return $challenge;
        }

        return $next($request);
    }

    /** Off by default, and then costs nothing: an account with it on enters a code once per session. */
    private function secondFactor(Request $request, User $user): ?Response
    {
        $policy = TwoFactorPolicy::current($this->settings);

        if ($policy === TwoFactorPolicy::Off || ! $request->hasSession() || $request->is('two-factor', 'logout', 'locale*')
            || $request->session()->get('two_factor_passed') === $user->getKey()) {
            return null;
        }

        if (app(TwoFactor::class)->enabled($user)) {
            return redirect()->guest(route('two-factor'));
        }

        // Staff set it up before they reach the administration.
        if ($policy === TwoFactorPolicy::Staff && $user->isStaff() && $request->is('admin', 'admin/*')) {
            return redirect()->guest(route('two-factor'));
        }

        return null;
    }
}
