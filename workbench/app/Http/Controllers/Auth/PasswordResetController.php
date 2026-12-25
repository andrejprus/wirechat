<?php

namespace Workbench\App\Http\Controllers\Auth;

use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Throwable;

use function Illuminate\Support\defer;

class PasswordResetController extends AuthController
{
    public function request(): View
    {
        return view('demo::auth.forgot-password');
    }

    public function email(Request $request): RedirectResponse
    {
        $this->throttle('demo-forgot:'.$request->ip(), 5);
        $this->normalizeEmail($request);

        $data = $this->validateForm($request, [
            'email' => ['required', 'string', 'email', 'max:255'],
        ]);

        // Sent after the response and always answered alike, so neither the
        // text nor the timing tells whether the address has an account.
        defer(function () use ($data) {
            try {
                Password::sendResetLink($data);
            } catch (Throwable $e) {
                report($e);
            }
        });

        return back()->with('status', __('demo::auth.forgot.sent'));
    }

    public function edit(Request $request, string $token): View
    {
        return view('demo::auth.reset-password', [
            'token' => $token,
            'email' => $request->string('email')->toString(),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $this->throttle('demo-reset:'.$request->ip(), 5);
        $this->normalizeEmail($request);

        $data = $this->validateForm($request, [
            'token' => ['required', 'string'],
            'email' => ['required', 'string', 'email', 'max:255'],
            'password' => ['required', 'string', 'min:8', 'max:72', 'confirmed'],
        ]);

        // The broker checks the expiry and deletes the token after use.
        $status = Password::reset($data, function ($user, string $password) {
            $user->forceFill([
                'password' => $password,
                'remember_token' => Str::random(60),
            ])->save();

            event(new PasswordReset($user));
        });

        if ($status !== Password::PASSWORD_RESET) {
            // One message for an unknown address and a bad token.
            throw ValidationException::withMessages(['email' => __('demo::auth.errors.reset')]);
        }

        return redirect()->route('login')->with('status', __('demo::auth.reset.done'));
    }
}
