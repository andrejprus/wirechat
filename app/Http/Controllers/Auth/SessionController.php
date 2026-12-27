<?php

namespace App\Http\Controllers\Auth;

use App\Http\Requests\Auth\LoginRequest;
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

        $this->throttle('auth-login-ip:'.$request->ip(), 30);
        $this->throttle($key, 5);

        if (! Auth::attempt($credentials, $request->boolean('remember'))) {
            throw ValidationException::withMessages(['email' => __('app::auth.errors.failed')]);
        }

        RateLimiter::clear($key);
        $request->session()->regenerate();

        // Keeps the rest of the session, such as a pending group invite.
        return redirect()->intended('/test');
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
