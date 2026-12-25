<?php

namespace Workbench\App\Http\Controllers\Auth;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Workbench\App\Models\User;

class RegisterController extends AuthController
{
    public function create(): View
    {
        return view('demo::auth.register');
    }

    public function store(Request $request): RedirectResponse
    {
        $this->throttle('demo-register:'.$request->ip(), 5);
        $this->normalizeEmail($request);

        $data = $this->validateForm($request, [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:'.User::class],
            'password' => ['required', 'string', 'min:8', 'max:72', 'confirmed'],
        ]);

        // The demo has no email verification; the chat panel requires the mark.
        $user = new User($data);
        $user->forceFill(['email_verified_at' => now()])->save();

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->intended('/test');
    }
}
