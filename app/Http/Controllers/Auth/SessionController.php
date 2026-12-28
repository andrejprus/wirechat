<?php

namespace App\Http\Controllers\Auth;

use App\Auth\SignInLocks;
use App\Http\Requests\Auth\LoginRequest;
use App\Models\User;
use App\Services\Admin\Settings;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Wirechat\Wirechat\Facades\Wirechat;

class SessionController extends AuthController
{
    public function create(): View
    {
        return view('app::auth.login');
    }

    public function store(LoginRequest $request, SignInLocks $locks, Settings $settings): RedirectResponse
    {
        $credentials = $request->validated();
        // The setting decides, wherever in the request the box was ticked.
        $remember = $settings->get('login.remember', true) && $request->boolean('remember');

        $this->throttle('auth-login-ip:'.$request->ip(), 30);
        // Counted before the password is looked at, so parallel guesses cannot slip past.
        $attempt = $locks->signIn($request, $credentials['email']);

        if ($attempt->wait > 0) {
            $this->refuseLocked($attempt->wait);
        }

        $blocked = null;
        // Asked only once the password is right, so it tells a stranger nothing.
        $allowed = function (Authenticatable $user) use (&$blocked): bool {
            $blocked = $user instanceof User && $user->isBlocked() ? $user : null;

            return $blocked === null;
        };

        if (! Auth::attemptWhen($credentials, $allowed, $remember)) {
            if ($blocked) {
                $locks->succeeded($attempt);
                $request->session()->regenerate();
                RestrictionController::remember($request, $blocked);

                return redirect()->route('account.restriction');
            }

            if (($wait = $locks->failed($attempt)) > 0) {
                $this->refuseLocked($wait);
            }

            throw ValidationException::withMessages(['email' => __('app::auth.errors.failed')]);
        }

        $locks->succeeded($attempt);
        $request->session()->regenerate();

        // Keeps the rest of the session, such as a pending group invite.
        return redirect()->intended($this->chats());
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        // All panels in this application share the invalidated web session.
        return redirect()->route('login')
            ->with('signedOutPanels', array_keys(Wirechat::panels() ?? []));
    }
}
