<?php

namespace App\Livewire\Admin;

use App\Auth\SignInLocks;
use App\Livewire\Admin\Concerns\AuthorizesAdministrator;
use App\Models\User;
use App\Moderation\Journal;
use App\Moderation\ViewerZone;
use Illuminate\Support\Carbon;
use Illuminate\View\View;
use Livewire\Component;
use Wirechat\Wirechat\Livewire\Concerns\SendsToasts;

/** The sign-in locks in force, and lifting one. */
class SignInLockList extends Component
{
    use AuthorizesAdministrator;
    use SendsToasts;

    protected function ability(): string
    {
        return 'users.view';
    }

    /** Only an ADMIN_EMAILS administrator lifts the lock of another staff member. */
    public function lift(mixed $id, SignInLocks $locks, Journal $journal): void
    {
        $administrator = $this->administrator('users.edit');
        $lock = $locks->find($this->recordId($id));

        if ($lock === null) {
            return;
        }

        $user = $lock->user_id === null ? null : User::query()->find($lock->user_id);
        abort_if($user !== null && $user->isStaff() && ! $user->is($administrator) && ! $administrator->isAdministrator(), 403);

        $locks->lift((int) $lock->id);
        $journal->record($administrator, 'sign_in_lock_lifted', $user, ['scope' => $lock->scope]);
        $this->notifyDone(__('account::usercard.done'));
    }

    public function render(SignInLocks $locks): View
    {
        $administrator = $this->administrator();
        $date = ViewerZone::dates(ViewerZone::of($administrator), 'LL LTS');

        return view('app::admin.sign-in-locks', [
            'canLift' => $administrator->canAdminister('users.edit'),
            'locks' => array_map(static fn (array $lock): array => [
                ...$lock,
                'title' => $lock['email'] ?? '—',
                'until' => $date(Carbon::parse($lock['until'])),
            ], $locks->current()),
        ]);
    }
}
