<?php

namespace App\Livewire\Account;

use App\Models\User;
use App\Moderation\AccountRequest;
use App\Moderation\ViewerZone;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Livewire\Component;
use Wirechat\Wirechat\Livewire\Concerns\HasPanel;

/** The current account's deletion requests, inside Security and privacy. */
class AccountDeletion extends Component
{
    use HasPanel;

    public function requestDeletion(): void
    {
        $user = $this->account();
        $key = 'account-deletion:'.$user->getKey();
        if (! RateLimiter::attempt($key, 6, static fn () => AccountRequest::requestDeletion($user))) {
            throw ValidationException::withMessages([
                'deletion' => __('app::auth.errors.throttle', ['seconds' => RateLimiter::availableIn($key)]),
            ]);
        }
    }

    public function render(): View
    {
        $user = $this->account();
        // An open request stays visible even if earlier decisions fill the history.
        $requests = AccountRequest::query()->where('user_id', $user->getKey())
            ->orderByRaw("status = 'new' desc")->latest('id')->limit(10)->get();
        $date = $requests->isEmpty() ? null : ViewerZone::dates(ViewerZone::of($user), 'LL');

        return view('app::settings.account-deletion', [
            'pending' => $requests->first()?->status === 'new',
            'requests' => $requests->map(static fn (AccountRequest $entry): array => [
                'id' => $entry->id,
                'status' => $entry->status,
                'sent' => $date($entry->created_at),
                'due' => $entry->status === 'new' ? $date($entry->due_at) : null,
            ]),
        ]);
    }

    private function account(): User
    {
        $user = Auth::guard('web')->user();
        abort_unless($user instanceof User && $user === auth()->user() && $user->hasVerifiedEmail(), 403);
        abort_unless($this->panel()?->hasSettings() && AccountRequest::available(), 404);

        return $user;
    }
}
