<?php

namespace Workbench\App\Http\Controllers\Auth;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class SessionController extends AuthController
{
    public function create(): View
    {
        return view('demo::auth.login');
    }

    public function store(Request $request): RedirectResponse
    {
        $this->normalizeEmail($request);

        $credentials = $this->validateForm($request, [
            'email' => ['required', 'string', 'email', 'max:255'],
            'password' => ['required', 'string'],
        ]);

        $key = 'demo-login:'.$credentials['email'].'|'.$request->ip();

        $this->throttle('demo-login-ip:'.$request->ip(), 30);
        $this->throttle($key, 5);

        if (! Auth::attempt($credentials, $request->boolean('remember'))) {
            throw ValidationException::withMessages(['email' => __('demo::auth.errors.failed')]);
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

        return redirect()->route('login');
    }
}
