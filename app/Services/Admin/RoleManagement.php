<?php

namespace App\Services\Admin;

use App\Admin\Role;
use App\Admin\RoleAssignment;
use App\Models\User;
use App\Moderation\Journal;
use App\Moderation\ViewerZone;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * The rules of roles and who holds them: nobody hands out what they do not hold,
 * and one full administrator without an end always stays.
 */
class RoleManagement
{
    public function __construct(private readonly Journal $journal) {}

    /** @param array<int, string> $abilities */
    public function mayGrant(User $administrator, array $abilities): bool
    {
        return $administrator->isAdministrator() || array_diff($abilities, $administrator->staffAbilities()) === [];
    }

    /** Whether the end date of this assignment is for the viewer to change. */
    public function mayChangeEnd(User $administrator, RoleAssignment $held): bool
    {
        return $held->user_id !== (int) $administrator->getKey() && $held->role !== null && $this->mayGrant($administrator, $held->role->abilities);
    }

    /** Without an administrator in the environment file, one assignment without an end must stay. */
    public function lastFullAdministrator(int $role, int $user): bool
    {
        return ! User::query()->whereIn(DB::raw('lower(email)'), array_map(mb_strtolower(...), (array) config('admin.emails')))->exists()
            && RoleAssignment::query()->where('role_id', $role)->where('user_id', '!=', $user)->scopes(['permanent'])->doesntExist();
    }

    /** Another role already goes by this name, as the viewer reads it or as it is stored. */
    public function nameTaken(string $name, Role $own): bool
    {
        $wanted = mb_strtolower($name);

        return Role::query()->get()->contains(static fn (Role $other): bool => (int) $other->id !== (int) $own->id
            && (mb_strtolower($other->label()) === $wanted || mb_strtolower($other->name) === $wanted));
    }

    /** The day an assignment ends for the viewer, "" without an end. */
    public function endDay(User $administrator, RoleAssignment $held): string
    {
        return (string) $held->expires_at?->copy()->setTimezone(ViewerZone::of($administrator))->toDateString();
    }

    /**
     * Only the end changes: another person or role is a revoke and an assignment.
     *
     * @param  string  $until  the last day in the viewer's zone, "" without an end
     * @param  string  $field  the field a refusal is reported on
     *
     * @throws ValidationException when the last full administrator would get an end
     */
    public function changeEnd(User $administrator, RoleAssignment $held, string $until, string $field): void
    {
        abort_unless($this->mayChangeEnd($administrator, $held), 403);
        $role = $held->role;
        abort_if($role === null, 404);

        // Saved as it was shown: the stored moment stays, even where it was set in another time zone.
        if ($until === $this->endDay($administrator, $held)) {
            return;
        }

        if ($until !== '' && $role->key === 'administrator' && $this->lastFullAdministrator($held->role_id, $held->user_id)) {
            throw ValidationException::withMessages([$field => __('account::roles.last_administrator')]);
        }

        DB::transaction(function () use ($administrator, $held, $role, $until): void {
            $before = ['role' => $role->name, 'until' => $this->endDay($administrator, $held) ?: null];
            $held->forceFill(['expires_at' => $until === '' ? null : Carbon::parse($until, ViewerZone::of($administrator))->endOfDay()->utc()])->save();
            $this->journal->record($administrator, 'role_assigned', User::query()->find($held->user_id), $before, ['role' => $role->name, 'until' => $until ?: null]);
        });
    }
}
