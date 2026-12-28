<?php

namespace App\Livewire\Account;

use App\Models\User;
use App\Moderation\AccountRequest;
use App\Moderation\AccountRequestStatus;
use App\Moderation\ViewerZone;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Livewire\Component;
use Wirechat\Wirechat\Livewire\Concerns\HasPanel;
use Wirechat\Wirechat\Livewire\Concerns\SendsToasts;

/** The current account's deletion requests, inside Security and privacy. */
class AccountDeletion extends Component
{
    use HasPanel;
    use SendsToasts;

    public function requestDeletion(): void
    {
        $user = $this->account();
        $key = 'account-deletion:'.$user->getKey();
        if (! RateLimiter::attempt($key, 6, static fn () => AccountRequest::requestDeletion($user))) {
            throw ValidationException::withMessages([
                'deletion' => __('app::auth.errors.throttle', ['seconds' => RateLimiter::availableIn($key)]),
            ]);
        }
        $this->notifyDone(__('wirechat::toasts.deletion_requested'));
    }

    public function render(): View
    {
        $requests = $this->history($this->account());

        return view('app::settings.account-deletion', [
            'pending' => ($requests[0]['status'] ?? null) === AccountRequestStatus::New->value,
            'requests' => $requests,
        ]);
    }

    /** @return list<array{id: int, status: string, sent: ?string, due: ?string}> */
    private function history(User $user): array
    {
        // Keep the open request visible even if earlier decisions fill the history.
        $requests = AccountRequest::query()->where('user_id', $user->getKey())
            ->scopes(['pendingFirst'])->latest('id')->limit(10)->get(['id', 'status', 'created_at', 'due_at']);
        if ($requests->isEmpty()) {
            return [];
        }

        $date = ViewerZone::chosenDates($user, ViewerZone::of($user));

        return $requests->map(static fn (AccountRequest $entry): array => [
            'id' => $entry->id,
            'status' => $entry->status,
            'sent' => $date($entry->created_at),
            'due' => $entry->status === AccountRequestStatus::New->value ? $date($entry->due_at) : null,
        ])->all();
    }

    private function account(): User
    {
        $user = Auth::guard('web')->user();
        abort_unless($user instanceof User && $user === auth()->user() && $user->hasVerifiedEmail(), 403);
        abort_unless($this->panel()?->hasSettings() && AccountRequest::available(), 404);

        return $user;
    }
}
