<?php

namespace App\Services\Admin;

use App\Admin\SessionRegistry;
use App\Models\User;
use App\Moderation\Journal;

/** Signing an account out on an administrator's word, and writing that down. */
class AccountSessions
{
    public function __construct(private readonly SessionRegistry $sessions, private readonly Journal $journal) {}

    /** One session by its id, or all of them. The caller decides whose may be ended. */
    public function end(User $administrator, User $user, ?int $id = null): void
    {
        $this->sessions->end($user, $id);
        $this->journal->record($administrator, 'sessions_ended', $user, null, ['all' => $id === null]);
    }
}
