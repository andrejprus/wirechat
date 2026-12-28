<?php

namespace App\Http\Controllers\Auth;

use App\Http\Requests\Auth\RegisterRequest;
use App\Models\User;
use App\Moderation\RegistrationBan;
use App\Services\Admin\Settings;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class RegisterController extends AuthController
{
    public function create(): View
    {
        return view('app::auth.register');
    }

    public function store(RegisterRequest $request): RedirectResponse
    {
        $data = $request->validated();

        if (RegistrationBan::refuses($data['email'], $request->ip())) {
            throw ValidationException::withMessages(['email' => __('account::restrictions.registration_refused')]);
        }

        $user = User::create($data);
        RateLimiter::hit('registered:'.$request->ip(), 86400);

        // A listed administrator's address is always proven by its letter.
        if (! app(Settings::class)->get('registration.verify_email', true) && ! $user->isAdministrator()) {
            $user->markEmailAsVerified();
        }

        Auth::login($user);
        $request->session()->regenerate();

        // The account exists either way; the next page can send the link again.
        $sent = ! $user->hasVerifiedEmail() && rescue(function () use ($user) {
            $user->sendEmailVerificationNotification();

            return true;
        }, false);

        // The intended address, such as a group invite, is kept until the address is verified.
        return redirect()->route('verification.notice')
            ->with($sent ? ['status' => __('app::auth.verify.sent')] : []);
    }
}
