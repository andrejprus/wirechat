<?php

namespace App\Http\Controllers\Auth;

use App\Http\Middleware\SetLocale;
use App\Models\User;
use App\Moderation\Appeal;
use App\Moderation\RecipientLocale;
use App\Moderation\Restriction;
use App\Moderation\RestrictionType;
use App\Moderation\ViewerZone;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;
use Wirechat\Wirechat\Services\DateFormats;
use Wirechat\Wirechat\Support\MediaOptimizer;

/** A blocked person can read and appeal restrictions using a short-lived session marker. */
class RestrictionController
{
    public const string KEY = 'restricted_account';

    private const int MINUTES = 30;

    public static function remember(Request $request, User $user): void
    {
        $request->session()->put(self::KEY, ['id' => $user->getKey(), 'until' => now()->addMinutes(self::MINUTES)->getTimestamp()]);
    }

    public function show(Request $request): View|RedirectResponse
    {
        $user = $this->person($request);
        $cases = $user ? $this->cases($user) : collect();

        if ($user === null || $cases->isEmpty()) {
            $request->session()->forget(self::KEY);

            return $request->user() ? redirect('/') : redirect()->route('login');
        }

        // Without a choice made on this device, the language of the account.
        if (! $request->session()->has(SetLocale::KEY) && ! $request->cookie(SetLocale::KEY)) {
            app()->setLocale(RecipientLocale::of($user));
        }

        $zone = ViewerZone::of($user);
        $formats = app(DateFormats::class)->for($user);
        $date = static fn (?Carbon $at): ?string => $at === null ? null : $formats->dateTime($at->copy()->setTimezone($zone), 'LLL z');

        return view('app::auth.blocked', [
            'blocked' => $user->isBlocked(),
            'resetPassword' => $cases->contains(static fn (Restriction $case): bool => $case->type === RestrictionType::Password->value),
            'cases' => $cases->map(static fn (Restriction $case): array => [
                'number' => $case->id,
                'type' => $case->type,
                'isWarning' => $case->type === RestrictionType::Warning->value,
                'reason' => $case->explanation(),
                'code' => $case->reason_code,
                'comment' => $case->comment,
                'actionsText' => implode(', ', array_map(static fn (string $action): string => __('account::restrictions.actions.'.$action), $case->forbidden())),
                'starts' => $date($case->starts_at),
                'ends' => $date($case->ends_at),
                'remaining' => $case->ends_at?->locale(app()->getLocale())->diffForHumans(syntax: Carbon::DIFF_ABSOLUTE, parts: 2),
                'appealable' => $case->mayBeAppealed(),
                'appeal' => ($appeal = $case->appeals->first())?->status,
                'answer' => $appeal?->answer,
                'unread' => $case->acknowledged_at === null,
            ])->all(),
        ]);
    }

    public function appeal(Request $request, int $case): RedirectResponse
    {
        $user = $this->person($request);
        $restriction = $user ? $this->cases($user)->firstWhere('id', $case) : null;
        abort_unless($restriction?->mayBeAppealed() === true, 403);

        $data = $request->validate([
            'body' => ['required', 'string', 'max:3000'],
            'file' => ['nullable', 'file', 'max:5120', 'mimes:jpg,jpeg,png,webp,pdf,txt'],
        ]);
        $file = $request->file('file');
        Appeal::query()->create([
            'restriction_id' => $restriction->id,
            'body' => trim($data['body']),
            'file_path' => ($path = $file ? MediaOptimizer::store($file, 'moderation/appeals', 'local') : null) ?: null,
            'file_name' => $file ? mb_substr(MediaOptimizer::storedName($file, (string) $path), -120) : null,
        ]);

        return redirect()->route('account.restriction');
    }

    public function acknowledge(Request $request): RedirectResponse
    {
        $user = $this->person($request);
        abort_if($user === null, 403);

        Restriction::query()->whereKey($this->cases($user)->modelKeys())->scopes(['unacknowledged'])->update(['acknowledged_at' => now()]);

        return redirect('/');
    }

    /** The signed-in account, else the blocked one the session remembers. */
    private function person(Request $request): ?User
    {
        if (($user = $request->user()) instanceof User) {
            return $user;
        }

        $marker = $request->session()->get(self::KEY);

        return is_array($marker) && ($marker['until'] ?? 0) > now()->getTimestamp() ? User::query()->find($marker['id'] ?? null) : null;
    }

    /** @return Collection<int, Restriction> */
    private function cases(User $user): Collection
    {
        return $user->liveRestrictions()->with('appeals')->get()->reject(static fn (Restriction $case): bool => $case->type === RestrictionType::Email->value)->values();
    }
}
