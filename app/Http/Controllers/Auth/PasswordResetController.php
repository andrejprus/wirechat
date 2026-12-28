<?php

namespace App\Http\Controllers\Auth;

use App\Http\Requests\Auth\ForgotPasswordRequest;
use App\Http\Requests\Auth\ResetPasswordRequest;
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
        return view('app::auth.forgot-password');
    }

    public function email(ForgotPasswordRequest $request): RedirectResponse
    {
        $data = $request->validated();

        // Sent after the response and always answered alike, so neither the
        // text nor the timing tells whether the address has an account.
        defer(function () use ($data) {
            try {
                Password::sendResetLink($data);
            } catch (Throwable $e) {
                report($e);
            }
        });

        return back()->with('status', __('app::auth.forgot.sent'));
    }

    public function edit(Request $request, string $token): View
    {
        return view('app::auth.reset-password', [
            'token' => $token,
            'email' => $request->string('email')->toString(),
        ]);
    }

    public function update(ResetPasswordRequest $request): RedirectResponse
    {
        $data = $request->validated();

        // The broker checks the expiry and deletes the token after use.
        $status = Password::reset($data, function ($user, #[\SensitiveParameter] string $password) {
            $user->forceFill([
                'password' => $password,
                'remember_token' => Str::random(60),
            ])->save();

            event(new PasswordReset($user));
        });

        if ($status !== Password::PASSWORD_RESET) {
            // One message for an unknown address and a bad token.
            throw ValidationException::withMessages(['email' => __('app::auth.errors.reset')]);
        }

        return redirect()->route('login')->with('status', __('app::auth.reset.done'));
    }
}
