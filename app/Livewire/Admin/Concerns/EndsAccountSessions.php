<?php

namespace App\Livewire\Admin\Concerns;

use App\Admin\SessionRegistry;
use App\Models\User;
use App\Moderation\Journal;
use Illuminate\Support\Facades\Gate;

/** Signs several accounts out at once, from a list. */
trait EndsAccountSessions
{
    /**
     * One's own sessions stay, and only an ADMIN_EMAILS administrator ends
     * those of other staff members.
     *
     * @param  iterable<mixed>  $ids
     */
    private function endSessionsOfAccounts(iterable $ids): void
    {
        $administrator = $this->administrator('users.edit');

        foreach (User::query()->whereKey(collect($ids)->filter()->unique()->all())->get() as $user) {
            if ($user->is($administrator) || Gate::forUser($administrator)->denies('edit', $user)) {
                continue;
            }

            app(SessionRegistry::class)->end($user);
            app(Journal::class)->record($administrator, 'sessions_ended', $user, null, ['all' => true]);
        }
    }
}
