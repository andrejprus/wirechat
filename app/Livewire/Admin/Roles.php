<?php

namespace App\Livewire\Admin;

use App\Admin\Abilities;
use App\Admin\Avatars;
use App\Admin\Refs;
use App\Admin\Role;
use App\Admin\RoleAssignment;
use App\Livewire\Admin\Concerns\AuthorizesAdministrator;
use App\Livewire\Admin\Concerns\ConfirmsPassword;
use App\Models\User;
use App\Moderation\Journal;
use App\Moderation\ViewerZone;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Wirechat\Wirechat\Livewire\Attributes\FlatInput;

/** Who may do what in the administration. */
class Roles extends Component
{
    use AuthorizesAdministrator, ConfirmsPassword;

    /** The role being edited; 0 is a new one. */
    #[Locked]
    public ?int $editingId = null;

    /** @var array<mixed> */
    #[FlatInput]
    public array $form = [];

    /** @var array<mixed> */
    #[FlatInput]
    public array $assign = [];

    /** @var array<mixed> the rights ticked for the edited role */
    #[FlatInput]
    public array $rights = [];

    #[FlatInput]
    public string $password = '';

    #[Locked]
    public bool $saved = false;

    public function dehydrate(): void
    {
        $this->password = '';
    }

    public function edit(mixed $id): void
    {
        $this->administrator();
        $id = $id === 0 ? 0 : $this->recordId($id);
        $role = $id === 0 ? null : Role::query()->findOrFail($id);
        $this->editingId = $id;
        $this->saved = false;
        $this->form = [
            'name' => (string) $role?->label(),
            'description' => (string) $role?->description,
        ];
        $this->rights = $role->abilities ?? [];
        $this->resetValidation();
    }

    public function saveRole(Journal $journal): void
    {
        $administrator = $this->administrator();
        abort_if($this->editingId === null, 409);
        $this->validate([
            'form.name' => ['required', 'string', 'max:60'],
            'form.description' => ['nullable', 'string', 'max:500'],
            'rights' => ['array'],
            'rights.*' => [Rule::in(Abilities::ALL)],
        ]);
        $this->confirmPassword($administrator, $this->password, 'password', 'role_saved');
        $role = $this->editingId === 0 ? new Role : Role::query()->findOrFail($this->editingId);
        $abilities = array_values(array_unique($this->rights));

        // The full role stays full, and nobody hands out what they do not hold.
        abort_if($role->key === 'administrator', 403);
        abort_unless($this->mayGrant($administrator, array_merge($abilities, $role->abilities ?? [])), 403);
        abort_if($role->exists && $this->holds($administrator, (int) $role->id), 403);

        DB::transaction(function () use ($journal, $administrator, $role, $abilities): void {
            $before = $role->exists ? ['abilities' => $role->abilities] : null;
            $role->fill([
                // A built-in role keeps its translated name.
                'name' => $role->key === null ? trim((string) $this->form['name']) : $role->name,
                'description' => trim((string) ($this->form['description'] ?? '')) ?: null,
                'abilities' => $abilities,
            ])->save();
            $journal->record($administrator, 'role_saved', $role, $before, ['abilities' => $abilities]);
        });

        $this->editingId = null;
        $this->saved = true;
    }

    public function removeRole(mixed $id, Journal $journal): void
    {
        $administrator = $this->administrator();
        $role = Role::query()->findOrFail($this->recordId($id));
        $this->confirmPassword($administrator, $this->password, 'password', 'role_removed');
        abort_if($role->key !== null || ! $this->mayGrant($administrator, $role->abilities), 403);

        DB::transaction(function () use ($journal, $administrator, $role): void {
            $holders = RoleAssignment::query()->where('role_id', $role->id)->pluck('user_id');
            RoleAssignment::query()->where('role_id', $role->id)->delete();
            $journal->record($administrator, 'role_removed', $role, ['abilities' => $role->abilities]);
            $role->delete();
            $holders->each(fn (int $user) => $this->markStaff($user));
        });

        $this->editingId = null;
    }

    public function assignRole(Journal $journal): void
    {
        $administrator = $this->administrator();
        $this->validate([
            'assign.email' => ['required', 'email', 'max:255'],
            'assign.role' => ['required', 'integer', 'exists:admin_roles,id'],
            'assign.expires' => ['nullable', 'date_format:Y-m-d', 'after:today'],
        ]);
        $this->confirmPassword($administrator, $this->password, 'password', 'role_assigned');
        $user = User::query()->whereRaw('lower(email) = ?', [mb_strtolower(trim((string) $this->assign['email']))])->first()
            ?? throw ValidationException::withMessages(['assign.email' => __('account::roles.no_account')]);
        $role = Role::query()->findOrFail((int) $this->assign['role']);
        abort_if($user->is($administrator), 403);
        abort_unless($this->mayGrant($administrator, $role->abilities), 403);
        $expires = trim((string) ($this->assign['expires'] ?? ''));

        if ($expires !== '' && $role->key === 'administrator' && $this->lastFullAdministrator((int) $role->id, (int) $user->getKey())) {
            throw ValidationException::withMessages(['assign.expires' => __('account::roles.last_administrator')]);
        }

        DB::transaction(function () use ($journal, $administrator, $user, $role, $expires): void {
            RoleAssignment::query()->updateOrCreate(['role_id' => $role->id, 'user_id' => $user->getKey()], [
                'assigned_by' => $administrator->getKey(),
                'expires_at' => $expires === '' ? null : Carbon::parse($expires, ViewerZone::of($administrator))->endOfDay()->utc(),
            ]);
            $this->markStaff((int) $user->getKey());
            $journal->record($administrator, 'role_assigned', $user, null, ['role' => $role->name, 'until' => $expires ?: null]);
        });

        $this->assign = [];
        $this->saved = true;
    }

    public function revoke(mixed $id, Journal $journal): void
    {
        $administrator = $this->administrator();
        $held = RoleAssignment::query()->with('role')->findOrFail($this->recordId($id));
        $this->confirmPassword($administrator, $this->password, 'password', 'role_revoked');
        $role = $held->role;
        abort_if($held->user_id === (int) $administrator->getKey() || ! $this->mayGrant($administrator, $role->abilities ?? []), 403);

        // Without an administrator in the environment file, the last full one stays.
        if ($role?->key === 'administrator' && $this->lastFullAdministrator($held->role_id, $held->user_id)) {
            throw ValidationException::withMessages(['password' => __('account::roles.last_administrator')]);
        }

        DB::transaction(function () use ($journal, $administrator, $held, $role): void {
            $user = User::query()->find($held->user_id);
            $held->delete();
            $this->markStaff($held->user_id);
            $journal->record($administrator, 'role_revoked', $user, ['role' => $role?->name]);
        });
    }

    protected function ability(): string
    {
        return 'roles.manage';
    }

    public function render(): View
    {
        $administrator = $this->administrator();
        $zone = ViewerZone::of($administrator);
        $date = static fn (?Carbon $at): ?string => $at?->copy()->setTimezone($zone)->isoFormat('LL');
        $roles = Role::query()->orderBy('id')->get();
        $held = RoleAssignment::query()->latest('id')->get();
        $accounts = Avatars::accounts($held->pluck('user_id')->merge($held->pluck('assigned_by')));

        $refs = Refs::for($this->administrator());
        $refs->prime('role', $roles->modelKeys());
        $refs->prime('user', $held->pluck('user_id')->merge($held->pluck('assigned_by')));

        return view('app::admin.roles', [
            'editingCustom' => $this->editingId === 0 || $roles->firstWhere('id', $this->editingId)?->key === null,
            'roles' => $roles->map(fn (Role $role): array => [
                'id' => $role->id, 'name' => $role->label(), 'description' => $role->description, 'builtIn' => $role->key !== null,
                'editable' => $role->key !== 'administrator',
                'abilities' => array_map(static fn (string $ability): string => __('account::roles.abilities.'.$ability), $role->abilities),
                'ref' => Refs::for($this->administrator())->one('role', $role->id),
                'members' => $held->where('role_id', $role->id)->map(fn (RoleAssignment $one): array => [
                    'ref' => Refs::for($this->administrator())->one('user', $one->user_id),
                    'assigner' => Refs::for($this->administrator())->one('user', $one->assigned_by),
                    'id' => $one->id,
                    'name' => $accounts->get($one->user_id)?->name,
                    'avatar' => Avatars::user($accounts->get($one->user_id)),
                    'by' => $accounts->get((int) $one->assigned_by)?->name,
                    'at' => $date($one->created_at),
                    'until' => $date($one->expires_at),
                    'expired' => $one->expires_at?->isPast() ?? false,
                ])->values()->all(),
            ])->all(),
            'abilities' => collect(Abilities::ALL)->mapWithKeys(static fn (string $ability): array => [$ability => __('account::roles.abilities.'.$ability)])->all(),
        ]);
    }

    /** Without an administrator in the environment file, one assignment without an end must stay. */
    private function lastFullAdministrator(int $role, int $user): bool
    {
        return ! User::query()->whereIn(DB::raw('lower(email)'), array_map(mb_strtolower(...), (array) config('admin.emails')))->exists()
            && RoleAssignment::query()->where('role_id', $role)->where('user_id', '!=', $user)->scopes(['permanent'])->doesntExist();
    }

    /** @param array<int, string> $abilities */
    private function mayGrant(User $administrator, array $abilities): bool
    {
        return $administrator->isAdministrator() || array_diff($abilities, $administrator->staffAbilities()) === [];
    }

    private function holds(User $administrator, int $role): bool
    {
        return ! $administrator->isAdministrator() && RoleAssignment::query()->where('role_id', $role)->where('user_id', $administrator->getKey())->exists();
    }

    /** The flag spares accounts without a role any look at the roles. */
    private function markStaff(int $user): void
    {
        User::query()->whereKey($user)->toBase()->update(['is_staff' => RoleAssignment::query()->where('user_id', $user)->exists()]);
    }
}
