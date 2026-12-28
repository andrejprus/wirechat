<?php

declare(strict_types=1);

namespace App\Auth;

use App\Models\User;

/** One password attempt as SignInLocks counted it. */
final readonly class LockAttempt
{
    /**
     * @param  int  $wait  Seconds until another attempt is allowed; 0 when this one may go ahead.
     * @param  list<string>  $keys  The counters a right password clears.
     * @param  array<string, int>  $locked  Scope => seconds, of the locks a wrong password leaves behind.
     * @param  ?string  $ceiling  The limiter of the account that a right password clears.
     */
    public function __construct(
        public int $wait = 0,
        public array $keys = [],
        public array $locked = [],
        public ?User $user = null,
        public ?string $ceiling = null,
    ) {}
}
