<?php

namespace App\Http\Controllers\Auth;

use App\Moderation\Restriction;
use App\Moderation\RestrictionType;
use Illuminate\Foundation\Auth\EmailVerificationRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class VerificationController extends AuthController
{
    public function notice(Request $request): View|RedirectResponse
    {
        if ($request->user()->hasVerifiedEmail()) {
            return redirect()->intended($this->chats());
        }

        $case = Restriction::available() ? $request->user()->liveRestrictions->firstWhere('type', RestrictionType::Email->value) : null;

        return view('app::auth.verify-email', [
            'email' => $request->user()->email,
            'reason' => $case?->explanation(),
            'comment' => $case?->comment,
        ]);
    }

    /** The request checks that the link belongs to the signed-in user. */
    public function verify(EmailVerificationRequest $request): RedirectResponse
    {
        $request->fulfill();

        // Keeps the rest of the session, such as a pending group invite.
        return redirect()->intended($this->chats());
    }

    public function send(Request $request): RedirectResponse
    {
        $user = $request->user();

        if ($user->hasVerifiedEmail()) {
            return redirect()->intended($this->chats());
        }

        $this->throttle('auth-verify:'.$user->getKey(), 3);

        // A mail server that is down leaves the page without the "sent" notice.
        $sent = rescue(function () use ($user) {
            $user->sendEmailVerificationNotification();

            return true;
        }, false);

        return redirect()->route('verification.notice')
            ->with($sent ? ['status' => __('app::auth.verify.sent')] : []);
    }
}
