<?php

namespace App\Http\Controllers\Auth;

use App\Admin\TwoFactor;
use App\Http\Middleware\SetLocale;
use App\Models\User;
use App\Moderation\AccountRequest;
use App\Moderation\Appeal;
use App\Moderation\RecipientLocale;
use App\Moderation\Removal;
use App\Moderation\Restriction;
use App\Moderation\ViewerZone;
use App\Services\Account\BirthDate;
use App\Services\Admin\Settings;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Wirechat\Wirechat\Facades\Wirechat;
use Wirechat\Wirechat\Support\MediaOptimizer;

/**
 * What a restricted person sees and can do: read why, appeal, take a copy of
 * their data. A blocked one gets here only after the password was right; the
 * session then remembers for a short while whose case to show.
 */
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
        $date = static fn (?Carbon $at): ?string => $at?->copy()->setTimezone($zone)->locale(app()->getLocale())->isoFormat('LLL z');

        return view('app::auth.blocked', [
            'blocked' => $user->isBlocked(),
            'cases' => $cases->map(static fn (Restriction $case): array => [
                'number' => $case->id,
                'type' => $case->type,
                'reason' => $case->explanation(),
                'code' => $case->reason_code,
                'comment' => $case->comment,
                'actions' => $case->forbidden(),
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
            'file' => ['nullable', 'file', 'max:5120', 'mimes:jpg,jpeg,png,webp,gif,pdf,txt'],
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

    /** The account's own data: what it is, its cases and what it wrote. */
    public function export(Request $request, Settings $settings, TwoFactor $twoFactor): StreamedResponse
    {
        $user = $this->person($request);
        abort_if($user === null, 403);
        // A blocked account is known here by its password alone, which is not
        // enough for the messages of one that also asks for a code.
        abort_if($request->user() === null && $settings->get('security.two_factor', 'off') !== 'off'
            && $twoFactor->enabled($user), 403);

        // Every copy taken is on record beside the requests to delete.
        if (Removal::available()) {
            AccountRequest::query()->create(['user_id' => $user->getKey(), 'type' => 'export', 'status' => 'done', 'due_at' => now(), 'handled_at' => now()]);
        }

        return response()->streamDownload(static function () use ($user): void {
            $data = [
                'account' => ['id' => $user->getKey(), 'name' => $user->name, 'email' => $user->email, 'created_at' => $user->created_at?->toIso8601String()],
                'profile' => $user->profile === null ? null
                    : $user->profile->only($user->profile->getFillable()) + ['birth_date' => BirthDate::of($user)?->format('Y-m-d')],
                'restrictions' => Restriction::query()->where('subject_type', 'user')->where('subject_id', $user->getKey())->get()
                    ->map(static fn (Restriction $case): array => ['case' => $case->id, 'type' => $case->type, 'reason' => $case->explanation(), 'comment' => $case->comment, 'starts_at' => $case->starts_at->toIso8601String(), 'ends_at' => $case->ends_at?->toIso8601String()])->all(),
            ];
            echo '{"data":'.json_encode($data, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE).',"messages":[';
            $first = true;

            $messages = Wirechat::messageModelClass()::query()->withoutGlobalScopes()->scopes(['kept', 'notMembership'])
                ->whereHas('participant', static fn ($participant) => $participant->withoutGlobalScopes()
                    ->where('participantable_id', $user->getKey())->where('participantable_type', $user->getMorphClass()));

            foreach ($messages->lazyById(500) as $message) {
                echo ($first ? '' : ',').json_encode(['sent_at' => $message->created_at?->toIso8601String(), 'text' => $message->body], JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
                $first = false;
            }

            echo ']}';
        }, 'my-data.json', ['Content-Type' => 'application/json']);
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
        return $user->liveRestrictions()->with('appeals')->get()->reject(static fn (Restriction $case): bool => $case->type === 'email')->values();
    }
}
