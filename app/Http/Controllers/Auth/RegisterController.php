<?php

namespace App\Http\Controllers\Auth;

use App\Http\Requests\Auth\RegisterRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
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

        $user = User::create($data);

        Auth::login($user);
        $request->session()->regenerate();

        // The account exists either way; the next page can send the link again.
        $sent = rescue(function () use ($user) {
            $user->sendEmailVerificationNotification();

            return true;
        }, false);

        // The intended address, such as a group invite, is kept until the address is verified.
        return redirect()->route('verification.notice')
            ->with($sent ? ['status' => __('app::auth.verify.sent')] : []);
    }
}
