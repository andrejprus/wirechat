<?php

namespace Wirechat\Wirechat\Livewire\Concerns;

use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Attributes\Locked;

/** Asks for the password of a group before the viewer joins it. Expects $group. */
trait ChecksGroupPassword
{
    public $password = '';

    #[Locked]
    public bool $requiresPassword = false;

    /** A live update must not send back what is typed and not yet submitted. */
    public function dehydrateChecksGroupPassword(): void
    {
        if ($this->requestIsSingleCall('syncLiveState', ['password'])) {
            $this->password = '';
        }
    }

    /** The typed password, taken out of the component so that no response carries it back. */
    protected function pullPassword(): string
    {
        $password = is_string($this->password) ? $this->password : '';
        $this->password = '';
        $this->resetValidation('password');

        return $password;
    }

    /**
     * The stored hash the password matched, an empty string when the group has
     * none, or null when the viewer stays out.
     */
    protected function verifyGroupPassword(#[\SensitiveParameter] string $password): ?string
    {
        $hash = $this->storedGroupPassword();

        if ($hash === '') {
            return '';
        }

        if ($password === '') {
            $this->addError('password', __('wirechat::group_password.required'));

            return null;
        }

        $user = auth()->user();
        $key = "wirechat:group_password:{$user->getMorphClass()}:{$user->getKey()}:{$this->group->getKey()}";
        $limit = (int) config('wirechat.rate_limits.group_password', 5);

        // Counted before the check, so that parallel requests cannot all pass the limit.
        if ($limit > 0 && RateLimiter::hit($key, 600) > $limit) {
            $this->addError('password', __('wirechat::group_password.too_many', ['seconds' => RateLimiter::availableIn($key)]));

            return null;
        }

        if (! Hash::check($password, $hash)) {
            $this->addError('password', __('wirechat::group_password.wrong'));

            return null;
        }

        RateLimiter::clear($key);

        return $hash;
    }

    /** Call inside the write transaction: the password may have changed since it was checked. */
    protected function ensureGroupPasswordUnchanged(string $verified): void
    {
        abort_unless(hash_equals($this->storedGroupPassword(), $verified), 403, __('wirechat::group_password.wrong'));
    }

    private function storedGroupPassword(): string
    {
        return (string) $this->group->newQuery()->useWritePdo()->find($this->group->getKey())?->passwordHash();
    }
}
