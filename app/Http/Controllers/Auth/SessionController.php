<?php

namespace App\Http\Controllers\Auth;

use App\Http\Requests\Auth\LoginRequest;
use App\Models\User;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Wirechat\Wirechat\Facades\Wirechat;

class SessionController extends AuthController
{
    public function create(): View
    {
        return view('app::auth.login');
    }

    public function store(LoginRequest $request): RedirectResponse
    {
        $credentials = $request->validated();

        $key = 'auth-login:'.$credentials['email'].'|'.$request->ip();

        // Caps guesses at one account from many addresses. One address cannot
        // reach it (5 a minute) and so cannot lock the owner out. The same for
        // unknown addresses, so it does not tell which accounts exist.
        $account = 'auth-login-account:'.$credentials['email'];

        $this->throttle('auth-login-ip:'.$request->ip(), 30);
        $this->throttle($key, 5);
        $this->throttle($account, 30, 300);

        $blocked = null;
        // Asked only once the password is right, so it tells a stranger nothing.
        $allowed = function (Authenticatable $user) use (&$blocked): bool {
            $blocked = $user instanceof User && $user->isBlocked() ? $user : null;

            return $blocked === null;
        };

        if (! Auth::attemptWhen($credentials, $allowed, $request->boolean('remember'))) {
            if ($blocked) {
                $request->session()->regenerate();
                RestrictionController::remember($request, $blocked);

                return redirect()->route('account.restriction');
            }

            throw ValidationException::withMessages(['email' => __('app::auth.errors.failed')]);
        }

        RateLimiter::clear($key);
        RateLimiter::clear($account);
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
