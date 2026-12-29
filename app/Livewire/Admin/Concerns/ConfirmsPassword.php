<?php

namespace App\Livewire\Admin\Concerns;

use App\Auth\SignInLocks;
use App\Models\User;
use App\Moderation\Journal;
use App\View\Composers\LockNotice;
use Illuminate\Validation\ValidationException;

/** A dangerous action is confirmed with the administrator's own password. */
trait ConfirmsPassword
{
    /** A refused confirmation is written to the journal under the name of the action. */
    private function confirmPassword(User $administrator, #[\SensitiveParameter] string $password, string $field, string $action): void
    {
        $wait = app(SignInLocks::class)->confirm($administrator, request(), $password);

        if ($wait === null) {
            return;
        }

        app(Journal::class)->record($administrator, $action, result: 'refused');

        throw ValidationException::withMessages([$field => $wait > 0
            ? __('app::auth.errors.locked', ['time' => LockNotice::clock($wait)])
            : __('account::restrictions.wrong_password')]);
    }
}
