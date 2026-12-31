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
use Wirechat\Wirechat\Ui\UiErrors;
use Wirechat\Wirechat\Ui\UiRequest;

/** Maintenance mode, the sign-in settings and the closing of idle sessions. */
class EnforceSiteSettings
{
    /** What a chat page calls by itself: after a change it was told of, when one shows, or on a timer. */
    private const array UNATTENDED_CALLS = [
        '$refresh', 'resyncConversation', 'refreshComponent', 'refreshLoadedChats', 'syncLiveState',
        'acknowledgeVisibleTail', 'checkChatLock', 'canSendAgain', 'claimNotifications',
    ];

    /** Events that only ask a component to read again; after somebody's own action, that one has counted. */
    private const array UNATTENDED_EVENTS = ['refresh', 'refresh-chats', 'refresh-requests', 'refreshGroupInvites'];

    /** What a script notes by itself and sends along with its next call. */
    private const array UNATTENDED_UPDATES = ['readingHistory'];

    public function __construct(private readonly Settings $settings) {}

    public function handle(Request $request, Closure $next): Response
    {
        $user = Auth::guard('web')->user();
        $staff = $user instanceof User && $user->isStaff();

        // Staff keep working, and everybody can still sign in and out.
        if (! $staff && $this->settings->get('interface.maintenance', false) && ! $request->is('login', 'logout', 'locale*')) {
            if (UiRequest::matches($request)) {
                return UiErrors::response(503, 'maintenance');
            }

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

                if (UiRequest::matches($request)) {
                    return UiErrors::response(401, 'signed_out');
                }

                // A script reads the status: a redirect would hand it the sign-in page as an answer.
                return $request->expectsJson()
                    ? response()->json(['message' => 'Unauthenticated.'], 401)
                    : redirect()->route('login');
            }

            if ($seen === 0 || ! $this->unattended($request)) {
                $request->session()->put('seen_at', now()->timestamp);
            }
        }

        if ($user instanceof User && ($challenge = $this->secondFactor($request, $user)) !== null) {
            return $challenge;
        }

        return $next($request);
    }

    /** What an open page or the phone app asks with nobody there: it is no use of the session. */
    private function unattended(Request $request): bool
    {
        // A tab left open reports presence, asks for changes and for what to sound for; the app's background
        // service reads its feed; a socket, there or here, signs on again by itself. Typing is somebody at
        // work, and has its own path.
        if ($request->is('wirechat/presence/*/beat', 'wirechat/changes/*', 'wirechat/alerts/*', 'wirechat/device/*', 'broadcasting/auth')) {
            return true;
        }

        // A picture or a clip that a page shows, also of a message that has just arrived, and what its
        // script reads of a file (the waveform of a voice message, a fresh link). The browser says
        // which; a file somebody opens or downloads is a page of its own.
        $destination = $request->headers->get('Sec-Fetch-Dest');

        if (in_array($destination, ['image', 'video', 'audio'], true)
            || ($destination === 'empty' && $request->routeIs('wirechat.attachment*'))) {
            return true;
        }

        // A Vue screen asks by itself for what changed, whether an open chat has closed meanwhile,
        // what another page left for it to open, and which reminders to announce.
        if ($request->routeIs('wirechat.ui.*.chats.sync', 'wirechat.ui.*.chats.check', 'wirechat.ui.*.chats.read', 'wirechat.ui.*.handoffs', 'account.ui.occasion-cards.claim')) {
            return true;
        }

        // A secret chat asks for news every few seconds, and says when its reader did something.
        if ($request->routeIs('wirechat.secret.*.state')) {
            return ! $request->boolean('active');
        }

        // A Vue screen says so for a read that it makes both by itself and for its user. The other
        // requests that it only makes by itself have routes of their own, to be named above.
        if (UiRequest::matches($request) && $request->query('background') === '1') {
            return true;
        }

        return $request->hasHeader('X-Livewire') && $this->onlyRefreshes($request->input('components'));
    }

    /** A Livewire update for which nobody typed or pressed anything. */
    private function onlyRefreshes(mixed $components): bool
    {
        $found = false;

        foreach (is_array($components) ? $components : [null] as $component) {
            if (! is_array($component) || ! is_array($component['updates'] ?? null) || ! is_array($component['calls'] ?? null)
                || array_diff(array_keys($component['updates']), self::UNATTENDED_UPDATES) !== []) {
                return false;
            }

            foreach ($component['calls'] as $call) {
                $method = $call['method'] ?? null;
                $event = $method === '__dispatch' ? ($call['params'][0] ?? null) : null;

                if (($call['metadata']['type'] ?? null) === 'poll' || in_array($method, self::UNATTENDED_CALLS, true)
                    || (is_string($event) && (str_starts_with($event, 'echo') || in_array($event, self::UNATTENDED_EVENTS, true)))) {
                    $found = true;
                } elseif ($method !== '$commit') {
                    // A bare $commit only goes along for the components inside a refreshed one.
                    return false;
                }
            }
        }

        return $found;
    }

    /** Off by default, and then costs nothing: an account with it on enters a code once per session. */
    private function secondFactor(Request $request, User $user): ?Response
    {
        $policy = TwoFactorPolicy::current($this->settings);

        if ($policy === TwoFactorPolicy::Off || ! $request->hasSession() || $request->is('two-factor', 'logout', 'locale*')
            || $request->session()->get('two_factor_passed') === $user->getKey()) {
            return null;
        }

        if (app(TwoFactor::class)->enabled($user)
            // Staff set it up before they reach the administration.
            || ($policy === TwoFactorPolicy::Staff && $user->isStaff() && $request->is('admin', 'admin/*'))) {
            // A script is told where to go, and its address is not one to come back to.
            return UiRequest::matches($request)
                ? UiErrors::response(403, 'two_factor', route('two-factor'))
                : redirect()->guest(route('two-factor'));
        }

        return null;
    }
}
