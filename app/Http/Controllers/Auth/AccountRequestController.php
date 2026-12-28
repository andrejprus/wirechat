<?php

namespace App\Http\Controllers\Auth;

use App\Models\User;
use App\Moderation\AccountRequest;
use App\Moderation\Removal;
use App\Moderation\ViewerZone;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** What a person may ask for about their own data. */
class AccountRequestController
{
    public function show(Request $request): View
    {
        abort_unless(Removal::available(), 404);
        $user = $request->user();
        abort_unless($user instanceof User, 403);
        $zone = ViewerZone::of($user);
        $requests = AccountRequest::query()->where('user_id', $user->getKey())->latest('id')->limit(10)->get();

        return view('app::auth.requests', [
            'pending' => $requests->contains(static fn (AccountRequest $entry): bool => $entry->type === 'deletion' && $entry->status === 'new'),
            'requests' => $requests->map(static fn (AccountRequest $entry): array => [
                'type' => $entry->type,
                'status' => $entry->status,
                'sent' => $entry->created_at->copy()->setTimezone($zone)->isoFormat('LL'),
                'due' => $entry->status === 'new' ? $entry->due_at->copy()->setTimezone($zone)->isoFormat('LL') : null,
            ])->all(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        abort_unless(Removal::available(), 404);
        $user = $request->user();
        abort_unless($user instanceof User, 403);
        $type = $request->validate(['type' => ['required', Rule::in(['deletion'])]])['type'];

        AccountRequest::query()->firstOrCreate(
            ['user_id' => $user->getKey(), 'type' => $type, 'status' => 'new'],
            ['due_at' => now()->addDays(AccountRequest::DAYS)],
        );

        return redirect()->route('account.requests');
    }
}
