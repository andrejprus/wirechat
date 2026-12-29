<?php

namespace App\Livewire\Admin;

use App\Admin\Avatars;
use App\Admin\Person;
use App\Auth\SignInLocks;
use App\Livewire\Admin\Concerns\AuthorizesAdministrator;
use App\Livewire\Admin\Concerns\NotifiesAdmin;
use App\Models\User;
use App\Moderation\Journal;
use App\Moderation\ViewerZone;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use Livewire\Component;

/** The sign-in locks in force, and lifting one. */
class SignInLockList extends Component
{
    use AuthorizesAdministrator;
    use NotifiesAdmin;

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
        abort_if($user !== null && Gate::forUser($administrator)->denies('edit', $user), 403);

        $locks->lift((int) $lock->id);
        $journal->record($administrator, 'sign_in_lock_lifted', $user, ['scope' => $lock->scope]);
        $this->notifyRecorded('sign_in_lock_lifted');
    }

    public function render(SignInLocks $locks): View
    {
        $administrator = $this->administrator();
        $date = ViewerZone::dates(ViewerZone::of($administrator), 'LL LTS');
        $current = $locks->current();
        $accounts = Avatars::accounts(array_column($current, 'user_id'));

        return view('app::admin.sign-in-locks', [
            'canLift' => $administrator->canAdminister('users.edit'),
            'locks' => array_map(static fn (array $lock): array => [
                ...$lock,
                // The name only: the address is said beside it with its label.
                'title' => $lock['user_id'] === null ? null : (Person::name($accounts->get($lock['user_id'])) ?? Person::unnamed($lock['user_id'])),
                'until' => $date(Carbon::parse($lock['until'])),
            ], $current),
        ]);
    }
}
