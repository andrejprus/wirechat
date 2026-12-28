<?php

namespace App\Http\Controllers\Auth;

use App\Http\Middleware\SetLocale;
use App\Models\User;
use App\Moderation\RecipientLocale;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

/**
 * Tells a restricted person why. Reached only after the password was right: the
 * session then remembers for a short while whose case to show.
 */
class BlockedController
{
    public const string KEY = 'restricted_account';

    private const int MINUTES = 15;

    public static function remember(Request $request, User $user): void
    {
        $request->session()->put(self::KEY, ['id' => $user->getKey(), 'until' => now()->addMinutes(self::MINUTES)->getTimestamp()]);
    }

    public function __invoke(Request $request): View|RedirectResponse
    {
        $marker = $request->session()->get(self::KEY);
        $user = is_array($marker) && ($marker['until'] ?? 0) > now()->getTimestamp() ? User::query()->find($marker['id'] ?? null) : null;
        $restriction = $user?->blockingRestriction();

        if ($user === null || $restriction === null) {
            $request->session()->forget(self::KEY);

            return redirect()->route('login');
        }

        // Without a choice made on this device, the language of the account.
        if (! $request->session()->has(SetLocale::KEY) && ! $request->cookie(SetLocale::KEY)) {
            app()->setLocale(RecipientLocale::of($user));
        }

        $zone = rescue(static fn (): ?string => $user->profile()->toBase()->value('timezone'), null, false) ?: config('app.timezone');
        $date = static fn (?Carbon $at): ?string => $at?->copy()->setTimezone($zone)->locale(app()->getLocale())->isoFormat('LLL z');

        return view('app::auth.blocked', [
            'number' => $restriction->getKey(),
            'type' => $restriction->type,
            'reason' => $restriction->reason(),
            'comment' => $restriction->comment,
            'starts' => $date($restriction->starts_at),
            'ends' => $date($restriction->ends_at),
            'remaining' => $restriction->ends_at?->locale(app()->getLocale())->diffForHumans(syntax: Carbon::DIFF_ABSOLUTE, parts: 2),
        ]);
    }
}
